<?php

namespace App\Repository;

use App\Entity\Apprenant;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Apprenant>
 */
class ApprenantRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Apprenant::class);
    }

    /**
     * @return Apprenant[]
     */
    public function searchAndSort(?string $search, string $sort, string $direction): array
    {
        $allowedSorts = [
            'nom' => 'a.nom',
            'prenom' => 'a.prenom',
            'email' => 'a.email',
            'statut' => 'a.statut',
            'dateDebut' => 'a.dateDebut',
            'dateFin' => 'a.dateFin',
        ];

        $sortField = $allowedSorts[$sort] ?? 'a.nom';
        $sortDir = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';

        $apprenants = $this->createQueryBuilder('a')
            ->leftJoin('a.formation', 'f')
            ->addSelect('f')
            ->orderBy($sortField, $sortDir)
            ->getQuery()
            ->getResult();

        if ($search === null || $search === '') {
            return $apprenants;
        }

        $needle = mb_strtolower(trim($search));

        return array_values(array_filter($apprenants, static function (Apprenant $apprenant) use ($needle): bool {
            $haystack = mb_strtolower(implode(' ', [
                (string) $apprenant->getNom(),
                (string) $apprenant->getPrenom(),
                (string) $apprenant->getEmail(),
                (string) $apprenant->getStatut(),
                $apprenant->getDateDebut()?->format('Y-m-d') ?? '',
                $apprenant->getDateFin()?->format('Y-m-d') ?? '',
                $apprenant->getFormation()?->getTitre() ?? '',
            ]));

            return str_contains($haystack, $needle);
        }));
    }
}
