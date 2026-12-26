<?php

namespace App\Repository;

use App\Entity\ArtistProfile;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @extends ServiceEntityRepository<ArtistProfile>
 */
class ArtistProfileRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ArtistProfile::class);
    }

    /**
     * @return list<ArtistProfile>
     */
    public function search(string $query, int $limit = 20, int $offset = 0): array
    {
        $escaped = addcslashes(trim($query), '!%_');

        return $this->createQueryBuilder('profile')
            ->andWhere(
                'profile.artistName LIKE :term ESCAPE \'!\'
                OR profile.bio LIKE :term ESCAPE \'!\'
                OR profile.city LIKE :term ESCAPE \'!\'
                OR profile.country LIKE :term ESCAPE \'!\''
            )
            ->setParameter('term', '%' . $escaped . '%')
            ->orderBy('profile.artistName', 'ASC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();
    }

    public function countSearch(string $query): int
    {
        $escaped = addcslashes(trim($query), '!%_');

        return (int) $this->createQueryBuilder('profile')
            ->select('COUNT(profile.id)')
            ->andWhere(
                'profile.artistName LIKE :term ESCAPE \'!\'
                OR profile.bio LIKE :term ESCAPE \'!\'
                OR profile.city LIKE :term ESCAPE \'!\'
                OR profile.country LIKE :term ESCAPE \'!\''
            )
            ->setParameter('term', '%' . $escaped . '%')
            ->getQuery()
            ->getSingleScalarResult();
    }
}
