<?php

namespace App\Repository;

use App\Entity\Formation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Formation>
 */
class FormationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Formation::class);
    }

    /**
     * @return Formation[]
     */
    public function searchAndSort(?string $search, string $sort, string $direction): array
    {
        $allowedSorts = [
            'titre' => 'f.titre',
            'duree' => 'f.duree',
            'niveau' => 'f.niveau',
            'categorie' => 'f.categorie',
            'certification' => 'f.certification',
        ];

        $sortField = $allowedSorts[$sort] ?? 'f.titre';
        $sortDir = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';

        $formations = $this->createQueryBuilder('f')
            ->orderBy($sortField, $sortDir)
            ->getQuery()
            ->getResult();

        if ($search === null || $search === '') {
            return $formations;
        }

        $needle = mb_strtolower(trim($search));

        return array_values(array_filter($formations, static function (Formation $formation) use ($needle): bool {
            $haystack = mb_strtolower(implode(' ', [
                (string) $formation->getTitre(),
                (string) $formation->getDescription(),
                (string) $formation->getDuree(),
                $formation->getNiveau()?->value ?? '',
                $formation->getCategorie()?->value ?? '',
                $formation->isCertification() ? 'oui true' : 'non false',
            ]));

            return str_contains($haystack, $needle);
        }));
    }
}
