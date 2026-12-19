<?php

namespace App\Repository;

use App\Entity\Track;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Track>
 */
class TrackRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Track::class);
    }

    /**
     * @return list<Track>
     */
    public function findMostListenedByArtist(User $artist, int $limit = 5): array
    {
        return $this->createQueryBuilder('track')
            ->andWhere('track.artist = :artist')
            ->setParameter('artist', $artist)
            ->addOrderBy('track.listenCount', 'DESC')
            ->addOrderBy('track.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
