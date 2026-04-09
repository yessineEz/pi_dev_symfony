<?php

namespace App\Service;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Schema\Column;

class DatabaseCrudService
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function getTables(): array
    {
        $schemaManager = $this->connection->createSchemaManager();
        $tables = $schemaManager->listTableNames();
        sort($tables);

        return $tables;
    }

    public function assertTableExists(string $table): void
    {
        if (!in_array($table, $this->getTables(), true)) {
            throw new \InvalidArgumentException(sprintf('Unknown table: %s', $table));
        }
    }

    /** @return array<string, Column> */
    public function getColumns(string $table): array
    {
        $this->assertTableExists($table);
        $columns = $this->connection->createSchemaManager()->listTableColumns($table);

        return array_change_key_case($columns, CASE_LOWER);
    }


    public function getColumnsMeta(string $table): array
    {
        $columns = $this->getColumns($table);
        $meta = [];

        foreach ($columns as $key => $column) {
            $meta[] = [
                'key' => $key,
                'name' => $column->getName(),
                'type' => $this->resolveTypeName($column),
                'autoincrement' => $column->getAutoincrement(),
                'notnull' => $column->getNotnull(),
            ];
        }

        return $meta;
    }

    public function getPrimaryKeyColumn(string $table): ?string
    {
        $indexes = $this->connection->createSchemaManager()->listTableIndexes($table);
        foreach ($indexes as $index) {
            if ($index->isPrimary()) {
                $pk = $index->getColumns()[0] ?? null;

                return $pk ? strtolower($pk) : null;
            }
        }

        return null;
    }

    public function getRows(string $table, int $limit = 200): array
    {
        $this->assertTableExists($table);

        if (strtolower($table) === 'recrutement') {
            return $this->getRecruitmentApplicationsRows($limit);
        }
        if (strtolower($table) === 'reunion') {
            return $this->getReunionRows($limit);
        }

        $pk = $this->getPrimaryKeyColumn($table);
        $orderBy = $pk ? sprintf(' ORDER BY `%s` DESC', $pk) : '';

        $rows = $this->connection->fetchAllAssociative(sprintf('SELECT * FROM `%s`%s LIMIT %d', $table, $orderBy, $limit));

        return array_map(static fn (array $row): array => array_change_key_case($row, CASE_LOWER), $rows);
    }

    public function getRecruitmentApplicationsColumns(): array
    {
        return [
            ['key' => 'offre', 'name' => 'offre', 'type' => 'string', 'autoincrement' => false, 'notnull' => true],
            ['key' => 'nom', 'name' => 'nom', 'type' => 'string', 'autoincrement' => false, 'notnull' => true],
            ['key' => 'prenom', 'name' => 'prenom', 'type' => 'string', 'autoincrement' => false, 'notnull' => true],
            ['key' => 'cin', 'name' => 'cin', 'type' => 'integer', 'autoincrement' => false, 'notnull' => true],
            ['key' => 'telephone', 'name' => 'telephone', 'type' => 'integer', 'autoincrement' => false, 'notnull' => true],
            ['key' => 'adresse', 'name' => 'adresse', 'type' => 'string', 'autoincrement' => false, 'notnull' => true],
            ['key' => 'email', 'name' => 'email', 'type' => 'string', 'autoincrement' => false, 'notnull' => true],
            ['key' => 'cv', 'name' => 'cv', 'type' => 'string', 'autoincrement' => false, 'notnull' => true],
            ['key' => 'statut', 'name' => 'statut', 'type' => 'string', 'autoincrement' => false, 'notnull' => true],
            ['key' => 'ai_score', 'name' => 'ai_score', 'type' => 'integer', 'autoincrement' => false, 'notnull' => true],
        ];
    }

    public function calculateTopFitForRecruitment(): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT r.idRec AS idrec, r.idOffre AS idoffre, r.idCandidat AS idcandidat, o.nomOffre AS offre, o.competences,
                    c.nom, c.prenom, c.CV AS cv, c.ai_analyse
             FROM recrutement r
             INNER JOIN offre o ON o.idOffre = r.idOffre
             INNER JOIN candidat c ON c.idCandidat = r.idCandidat
             ORDER BY r.idRec DESC'
        );

        $bestByOffer = [];

        $this->connection->beginTransaction();
        try {
            foreach ($rows as $row) {
                $offerKeywords = $this->tokenizeKeywords((string) ($row['competences'] ?? ''));
                $candidateKeywords = $this->extractCandidateKeywords($row);
                $score = $this->computeMatchScore($offerKeywords, $candidateKeywords);

                $this->connection->update('candidat', ['ai_score' => $score], ['idCandidat' => (int) $row['idcandidat']]);

                $offerId = (int) $row['idoffre'];
                if (!isset($bestByOffer[$offerId]) || $score > $bestByOffer[$offerId]['score']) {
                    $bestByOffer[$offerId] = [
                        'offre' => (string) $row['offre'],
                        'candidat' => trim((string) $row['nom'].' '.(string) $row['prenom']),
                        'score' => $score,
                        'idRec' => (int) $row['idrec'],
                        'idCandidat' => (int) $row['idcandidat'],
                    ];
                }
            }
            $this->connection->commit();
        } catch (\Throwable $e) {
            $this->connection->rollBack();
            throw $e;
        }

        return array_values($bestByOffer);
    }

    public function getOffreOptions(): array
    {
        return $this->connection->fetchAllAssociative('SELECT idOffre, nomOffre FROM offre ORDER BY nomOffre ASC');
    }

    public function getCandidateOptions(): array
    {
        return $this->connection->fetchAllAssociative(
            "SELECT idCandidat, CONCAT(nom, ' ', prenom) AS fullName FROM candidat ORDER BY nom ASC, prenom ASC"
        );
    }

    public function getReunionDisplayColumns(): array
    {
        return [
            ['key' => 'idreunion', 'name' => 'idreunion', 'type' => 'integer', 'autoincrement' => true, 'notnull' => true],
            ['key' => 'idrh', 'name' => 'idrh', 'type' => 'integer', 'autoincrement' => false, 'notnull' => true],
            ['key' => 'candidat', 'name' => 'candidat', 'type' => 'string', 'autoincrement' => false, 'notnull' => true],
            ['key' => 'date', 'name' => 'date', 'type' => 'datetime', 'autoincrement' => false, 'notnull' => true],
            ['key' => 'link', 'name' => 'link', 'type' => 'string', 'autoincrement' => false, 'notnull' => true],
        ];
    }

    public function getRecruitmentApplicationFormColumns(): array
    {
        return [
            ['key' => 'idoffre', 'name' => 'idoffre', 'type' => 'integer', 'autoincrement' => false, 'notnull' => true],
            ['key' => 'nom', 'name' => 'nom', 'type' => 'string', 'autoincrement' => false, 'notnull' => true],
            ['key' => 'prenom', 'name' => 'prenom', 'type' => 'string', 'autoincrement' => false, 'notnull' => true],
            ['key' => 'cin', 'name' => 'cin', 'type' => 'integer', 'autoincrement' => false, 'notnull' => true],
            ['key' => 'tel', 'name' => 'tel', 'type' => 'integer', 'autoincrement' => false, 'notnull' => true],
            ['key' => 'email', 'name' => 'email', 'type' => 'string', 'autoincrement' => false, 'notnull' => true],
            ['key' => 'adresse', 'name' => 'adresse', 'type' => 'string', 'autoincrement' => false, 'notnull' => true],
            ['key' => 'cv', 'name' => 'cv', 'type' => 'string', 'autoincrement' => false, 'notnull' => true],
            ['key' => 'statut', 'name' => 'statut', 'type' => 'string', 'autoincrement' => false, 'notnull' => true],
        ];
    }

    public function getRecruitmentApplicationById(string $idRec): ?array
    {
        $row = $this->connection->fetchAssociative(
            'SELECT r.idRec AS idrec,
                    r.idOffre AS idoffre,
                    c.nom,
                    c.prenom,
                    c.CIN AS cin,
                    c.tel,
                    c.email,
                    c.adresse,
                    c.CV AS cv,
                    c.statut
             FROM recrutement r
             INNER JOIN candidat c ON c.idCandidat = r.idCandidat
             WHERE r.idRec = :id',
            ['id' => $idRec]
        );

        return $row ? array_change_key_case($row, CASE_LOWER) : null;
    }

    public function createRecruitmentApplication(array $data): void
    {
        $payload = $this->validateRecruitmentPayload($data);

        $this->connection->beginTransaction();
        try {
            $this->connection->insert('candidat', [
                'nom' => $payload['nom'],
                'prenom' => $payload['prenom'],
                'CIN' => $payload['cin'],
                'tel' => $payload['tel'],
                'email' => $payload['email'],
                'adresse' => $payload['adresse'],
                'CV' => $payload['cv'],
                'ai_analyse' => null,
                'statut' => $payload['statut'],
                'ai_score' => 0,
            ]);

            $idCandidat = (int) $this->connection->lastInsertId();

            $this->connection->insert('candidat_workflow', [
                'idCandidat' => $idCandidat,
                'phase' => $payload['statut'],
            ]);

            $this->connection->insert('recrutement', [
                'idOffre' => $payload['idoffre'],
                'idCandidat' => $idCandidat,
            ]);

            $this->connection->commit();
        } catch (\Throwable $e) {
            $this->connection->rollBack();
            throw $e;
        }
    }

    public function updateRecruitmentApplication(string $idRec, array $data): void
    {
        $payload = $this->validateRecruitmentPayload($data);

        $existing = $this->connection->fetchAssociative('SELECT idCandidat FROM recrutement WHERE idRec = :id', ['id' => $idRec]);
        if (!$existing) {
            throw new \RuntimeException('Application introuvable.');
        }

        $idCandidat = (int) $existing['idCandidat'];

        $this->connection->beginTransaction();
        try {
            $this->connection->update('candidat', [
                'nom' => $payload['nom'],
                'prenom' => $payload['prenom'],
                'CIN' => $payload['cin'],
                'tel' => $payload['tel'],
                'email' => $payload['email'],
                'adresse' => $payload['adresse'],
                'CV' => $payload['cv'],
                'statut' => $payload['statut'],
            ], ['idCandidat' => $idCandidat]);

            $this->connection->update('recrutement', [
                'idOffre' => $payload['idoffre'],
            ], ['idRec' => (int) $idRec]);

            $this->connection->update('candidat_workflow', [
                'phase' => $payload['statut'],
            ], ['idCandidat' => $idCandidat]);

            $this->connection->commit();
        } catch (\Throwable $e) {
            $this->connection->rollBack();
            throw $e;
        }
    }

    public function deleteRecruitmentApplication(string $idRec): void
    {
        $existing = $this->connection->fetchAssociative('SELECT idCandidat FROM recrutement WHERE idRec = :id', ['id' => $idRec]);
        if (!$existing) {
            return;
        }

        $idCandidat = (int) $existing['idCandidat'];

        $this->connection->beginTransaction();
        try {
            $this->connection->delete('recrutement', ['idRec' => (int) $idRec]);

            $remainingRecrutements = (int) $this->connection->fetchOne('SELECT COUNT(*) FROM recrutement WHERE idCandidat = :id', ['id' => $idCandidat]);
            $remainingReunions = (int) $this->connection->fetchOne('SELECT COUNT(*) FROM reunion WHERE idCandidat = :id', ['id' => $idCandidat]);

            if ($remainingRecrutements === 0 && $remainingReunions === 0) {
                $this->connection->delete('candidat_workflow', ['idCandidat' => $idCandidat]);
                $this->connection->delete('candidat', ['idCandidat' => $idCandidat]);
            }

            $this->connection->commit();
        } catch (\Throwable $e) {
            $this->connection->rollBack();
            throw $e;
        }
    }

    public function findRowById(string $table, string $id): ?array
    {
        $pk = $this->getPrimaryKeyColumn($table);
        if (!$pk) {
            return null;
        }

        $row = $this->connection->fetchAssociative(
            sprintf('SELECT * FROM `%s` WHERE `%s` = :id', $table, $pk),
            ['id' => $id]
        );

        return $row ? array_change_key_case($row, CASE_LOWER) : null;
    }

    public function insert(string $table, array $data): void
    {
        $this->validateTablePayload($table, $data);

        $columns = $this->getColumns($table);
        $payload = [];

        foreach ($columns as $key => $column) {
            if ($column->getAutoincrement()) {
                continue;
            }

            if (array_key_exists($key, $data)) {
                $payload[$column->getName()] = $this->normalize($data[$key], $column);
            }
        }

        if ($payload !== []) {
            $this->connection->insert($table, $payload);
        }
    }

    public function update(string $table, string $id, array $data): void
    {
        $this->validateTablePayload($table, $data);

        $columns = $this->getColumns($table);
        $pk = $this->getPrimaryKeyColumn($table);
        if (!$pk) {
            return;
        }

        $payload = [];
        foreach ($columns as $key => $column) {
            if ($key === $pk) {
                continue;
            }

            if (array_key_exists($key, $data)) {
                $payload[$column->getName()] = $this->normalize($data[$key], $column);
            }
        }

        if ($payload !== []) {
            $this->connection->update($table, $payload, [$pk => $id]);
        }
    }

    public function delete(string $table, string $id): void
    {
        $this->deleteWithDependencies($table, $id);
    }

    private function deleteWithDependencies(string $table, string $id, array &$visited = []): void
    {
        $marker = $table.'#'.$id;
        if (isset($visited[$marker])) {
            return;
        }
        $visited[$marker] = true;

        $pk = $this->getPrimaryKeyColumn($table);
        if (!$pk) {
            return;
        }

        foreach ($this->getReferencingForeignKeys($table) as $ref) {
            $childTable = $ref['childTable'];
            $childColumn = $ref['childColumn'];
            $childPk = $this->getPrimaryKeyColumn($childTable);

            if ($childPk) {
                $childRows = $this->connection->fetchFirstColumn(
                    sprintf('SELECT `%s` FROM `%s` WHERE `%s` = :id', $childPk, $childTable, $childColumn),
                    ['id' => $id]
                );

                foreach ($childRows as $childId) {
                    $this->deleteWithDependencies($childTable, (string) $childId, $visited);
                }
            } else {
                $this->connection->delete($childTable, [$childColumn => $id]);
            }
        }

        $this->connection->delete($table, [$pk => $id]);
    }

    private function getReferencingForeignKeys(string $table): array
    {
        $schemaManager = $this->connection->createSchemaManager();
        $refs = [];

        foreach ($schemaManager->listTableNames() as $candidate) {
            foreach ($schemaManager->listTableForeignKeys($candidate) as $fk) {
                if (strtolower($fk->getForeignTableName()) !== strtolower($table)) {
                    continue;
                }

                $localColumns = $fk->getLocalColumns();
                $foreignColumns = $fk->getForeignColumns();

                if (count($localColumns) !== 1 || count($foreignColumns) !== 1) {
                    continue;
                }

                $refs[] = [
                    'childTable' => strtolower($candidate),
                    'childColumn' => strtolower($localColumns[0]),
                    'parentColumn' => strtolower($foreignColumns[0]),
                ];
            }
        }

        return $refs;
    }

    private function normalize(mixed $value, Column $column): mixed
    {
        if ($value === '' && !$column->getNotnull()) {
            return null;
        }

        $type = $this->resolveTypeName($column);

        if (is_string($value)) {
            $value = trim($value);
        }

        if ($value === '' && in_array($type, ['integer', 'bigint', 'smallint', 'float', 'decimal'], true)) {
            return 0;
        }

        if ($type === 'datetime' || $type === 'datetimetz') {
            return is_string($value) ? str_replace('T', ' ', $value) : $value;
        }

        if ($type === 'date' && is_string($value)) {
            return substr($value, 0, 10);
        }

        return $value;
    }

    private function resolveTypeName(Column $column): string
    {
        $class = $column->getType()::class;
        $short = strtolower((string) preg_replace('/Type$/', '', basename(str_replace('\\', '/', $class))));

        return match ($short) {
            'datetimetype', 'datetime' => 'datetime',
            'datetimetztype', 'datetimetz' => 'datetimetz',
            'dateinterval', 'dateintervaltype' => 'dateinterval',
            default => $short,
        };
    }

    private function getRecruitmentApplicationsRows(int $limit): array
    {
        $sql = 'SELECT r.idRec AS idrec,
                       o.nomOffre AS offre,
                       c.nom,
                       c.prenom,
                       c.CIN AS cin,
                       c.tel AS telephone,
                       c.adresse,
                       c.email,
                       c.CV AS cv,
                       c.statut,
                       c.ai_score
                FROM recrutement r
                INNER JOIN offre o ON o.idOffre = r.idOffre
                INNER JOIN candidat c ON c.idCandidat = r.idCandidat
                ORDER BY r.idRec DESC
                LIMIT :limit';

        $rows = $this->connection->fetchAllAssociative($sql, ['limit' => $limit], ['limit' => ParameterType::INTEGER]);

        return array_map(static fn (array $row): array => array_change_key_case($row, CASE_LOWER), $rows);
    }

    private function getReunionRows(int $limit): array
    {
        $sql = 'SELECT r.idReunion AS idreunion,
                       r.idRH AS idrh,
                       CONCAT(c.nom, " ", c.prenom) AS candidat,
                       r.date,
                       r.link
                FROM reunion r
                LEFT JOIN candidat c ON c.idCandidat = r.idCandidat
                ORDER BY r.idReunion DESC
                LIMIT :limit';

        $rows = $this->connection->fetchAllAssociative($sql, ['limit' => $limit], ['limit' => ParameterType::INTEGER]);

        return array_map(static fn (array $row): array => array_change_key_case($row, CASE_LOWER), $rows);
    }

    private function tokenizeKeywords(string $text): array
    {
        $clean = $this->normalizeText($text);
        $parts = preg_split('/[^\p{L}\p{N}]+/u', $clean, -1, PREG_SPLIT_NO_EMPTY);
        if (!$parts) {
            return [];
        }

        $stopWords = ['de', 'du', 'des', 'la', 'le', 'les', 'et', 'ou', 'en', 'to', 'the', 'for', 'avec'];
        $filtered = array_filter($parts, static fn (string $p): bool => mb_strlen($p) > 2 && !in_array($p, $stopWords, true));

        return array_values(array_unique($filtered));
    }

    private function extractCandidateKeywords(array $row): array
    {
        $chunks = [];
        $chunks[] = (string) ($row['ai_analyse'] ?? '');

        $cvPath = (string) ($row['cv'] ?? '');
        $chunks[] = $this->extractCvText($cvPath);
        $chunks[] = pathinfo($cvPath, PATHINFO_FILENAME);

        return $this->tokenizeKeywords(implode(' ', $chunks));
    }

    private function extractCvText(string $cvPath): string
    {
        if ($cvPath === '') {
            return '';
        }

        $fullPath = $cvPath;
        if (!is_file($fullPath)) {
            $fullPath = dirname(__DIR__, 2).'/public/'.ltrim($cvPath, '/');
        }

        if (!is_file($fullPath) || !is_readable($fullPath)) {
            return '';
        }

        $ext = strtolower((string) pathinfo($fullPath, PATHINFO_EXTENSION));
        if (in_array($ext, ['txt', 'md', 'csv', 'json', 'xml'], true)) {
            return (string) file_get_contents($fullPath, false, null, 0, 150000);
        }

        if ($ext === 'docx') {
            return $this->extractDocxText($fullPath);
        }

        if ($ext === 'pdf') {
            return $this->extractPdfText($fullPath);
        }

        if ($ext === 'doc') {
            return $this->extractBinaryText($fullPath);
        }

        return '';
    }

    private function computeMatchScore(array $offerKeywords, array $candidateKeywords): int
    {
        if ($offerKeywords === [] || $candidateKeywords === []) {
            return 0;
        }

        $matchedWeight = 0.0;
        foreach ($offerKeywords as $offerKeyword) {
            $isMatched = false;

            foreach ($candidateKeywords as $candidateKeyword) {
                if ($offerKeyword === $candidateKeyword) {
                    $matchedWeight += 1;
                    $isMatched = true;
                    break;
                }

                if (str_contains($candidateKeyword, $offerKeyword) || str_contains($offerKeyword, $candidateKeyword)) {
                    $matchedWeight += 0.6;
                    $isMatched = true;
                    break;
                }
            }

            if (!$isMatched) {
                $matchedWeight += 0;
            }
        }

        $score = (int) round(($matchedWeight / count($offerKeywords)) * 100);

        return max(0, min(100, $score));
    }

    private function normalizeText(string $text): string
    {
        $text = mb_strtolower($text);

        if (function_exists('iconv')) {
            $normalized = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
            if ($normalized !== false) {
                $text = $normalized;
            }
        }

        return $text;
    }

    private function extractDocxText(string $path): string
    {
        if (!class_exists(\ZipArchive::class)) {
            return $this->extractBinaryText($path);
        }

        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            return '';
        }

        $content = (string) $zip->getFromName('word/document.xml');
        $zip->close();

        if ($content === '') {
            return '';
        }

        return (string) preg_replace('/\s+/', ' ', strip_tags($content));
    }

    private function extractPdfText(string $path): string
    {
        $command = trim((string) @shell_exec('command -v pdftotext'));
        if ($command !== '') {
            $out = @shell_exec($command.' '.escapeshellarg($path).' - 2>/dev/null');
            if (is_string($out) && trim($out) !== '') {
                return $out;
            }
        }

        return $this->extractBinaryText($path);
    }

    private function extractBinaryText(string $path): string
    {
        $content = (string) file_get_contents($path, false, null, 0, 200000);
        preg_match_all('/[A-Za-zÀ-ÖØ-öø-ÿ]{3,}/u', $content, $matches);

        return implode(' ', $matches[0] ?? []);
    }

    private function validateRecruitmentPayload(array $data): array
    {
        $cinRaw = trim((string) ($data['cin'] ?? ''));
        $telRaw = trim((string) ($data['tel'] ?? ''));
        $payload = [
            'idoffre' => (int) ($data['idoffre'] ?? 0),
            'nom' => trim((string) ($data['nom'] ?? '')),
            'prenom' => trim((string) ($data['prenom'] ?? '')),
            'cin' => (int) $cinRaw,
            'tel' => (int) $telRaw,
            'email' => trim((string) ($data['email'] ?? '')),
            'adresse' => trim((string) ($data['adresse'] ?? '')),
            'cv' => trim((string) ($data['cv'] ?? '')),
            'statut' => trim((string) ($data['statut'] ?? 'Nouveau')) ?: 'Nouveau',
        ];

        if ($payload['idoffre'] <= 0 || !$this->connection->fetchOne('SELECT 1 FROM offre WHERE idOffre = :id', ['id' => $payload['idoffre']])) {
            throw new \InvalidArgumentException('Offre invalide.');
        }
        if ($payload['nom'] === '' || $payload['prenom'] === '' || $payload['adresse'] === '' || $payload['cv'] === '') {
            throw new \InvalidArgumentException('Veuillez remplir tous les champs obligatoires.');
        }
        if (mb_strlen($payload['nom']) < 2 || mb_strlen($payload['prenom']) < 2) {
            throw new \InvalidArgumentException('Nom et prénom doivent contenir au moins 2 caractères.');
        }
        if (!preg_match('/^[\p{L}\-\s]+$/u', $payload['nom']) || !preg_match('/^[\p{L}\-\s]+$/u', $payload['prenom'])) {
            throw new \InvalidArgumentException('Nom et prénom doivent contenir uniquement des caractères alphabétiques.');
        }
        if (mb_strlen($payload['adresse']) < 5) {
            throw new \InvalidArgumentException('Adresse trop courte.');
        }
        if (!filter_var($payload['email'], FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Email invalide.');
        }
        if (!preg_match('/^\d{8}$/', $cinRaw)) {
            throw new \InvalidArgumentException('CIN invalide (8 chiffres requis).');
        }
        if (!preg_match('/^\d{8}$/', $telRaw)) {
            throw new \InvalidArgumentException('Téléphone invalide (8 chiffres requis).');
        }
        if ($payload['cin'] <= 0 || $payload['tel'] <= 0) {
            throw new \InvalidArgumentException('CIN et téléphone doivent être positifs.');
        }

        return $payload;
    }

    private function validateTablePayload(string $table, array $data): void
    {
        $table = strtolower($table);

        if ($table === 'offre') {
            $nomOffre = trim((string) ($data['nomoffre'] ?? ''));
            $type = trim((string) ($data['type'] ?? ''));
            $competences = trim((string) ($data['competences'] ?? ''));
            $salaireRaw = trim((string) ($data['salaire'] ?? ''));

            if ($nomOffre === '' || $type === '' || $competences === '' || $salaireRaw === '') {
                throw new \InvalidArgumentException('Tous les champs de l\'offre sont obligatoires.');
            }
            if (mb_strlen($nomOffre) < 3 || mb_strlen($competences) < 3) {
                throw new \InvalidArgumentException('Nom offre et compétences doivent contenir au moins 3 caractères.');
            }
            if (!preg_match('/^(?=.*[\p{L}])[\p{L}\d\-\s]+$/u', $nomOffre)) {
                throw new \InvalidArgumentException('Le nom de l\'offre doit contenir des lettres (les chiffres sont optionnels).');
            }
            if (!preg_match('/^(?=.*[\p{L}])[\p{L}\d,\.\-\s]+$/u', $competences)) {
                throw new \InvalidArgumentException('Les compétences doivent contenir des lettres (les chiffres sont optionnels).');
            }
            if (!in_array($type, ['JUNIOR', 'SENIOR'], true)) {
                throw new \InvalidArgumentException('Type d\'offre invalide.');
            }
            if (!filter_var($salaireRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
                throw new \InvalidArgumentException('Salaire invalide.');
            }
        }

        if ($table === 'reunion') {
            $idRhRaw = trim((string) ($data['idrh'] ?? ''));
            $idCandidatRaw = trim((string) ($data['idcandidat'] ?? ''));
            $date = trim((string) ($data['date'] ?? ''));
            $link = trim((string) ($data['link'] ?? ''));

            if ($idRhRaw === '' || $idCandidatRaw === '' || $date === '' || $link === '') {
                throw new \InvalidArgumentException('Tous les champs de la réunion sont obligatoires.');
            }
            if (!filter_var($idRhRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
                throw new \InvalidArgumentException('ID RH invalide.');
            }
            if (!filter_var($idCandidatRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
                throw new \InvalidArgumentException('ID candidat invalide.');
            }
            if (!$this->connection->fetchOne('SELECT 1 FROM candidat WHERE idCandidat = :id', ['id' => (int) $idCandidatRaw])) {
                throw new \InvalidArgumentException('Le candidat sélectionné est introuvable.');
            }
            if (\DateTime::createFromFormat('Y-m-d\TH:i', $date) === false) {
                throw new \InvalidArgumentException('Date de réunion invalide.');
            }
            if (!filter_var($link, FILTER_VALIDATE_URL)) {
                throw new \InvalidArgumentException('Lien de réunion invalide.');
            }
        }
    }
}
