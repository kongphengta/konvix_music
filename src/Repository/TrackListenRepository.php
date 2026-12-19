<?php

namespace App\Repository;

use App\Entity\TrackListen;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TrackListen>
 */
class TrackListenRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TrackListen::class);
    }

    public function countForArtist(User $artist): int
    {
        return (int) $this->createQueryBuilder('trackListen')
            ->select('COUNT(trackListen.id)')
            ->join('trackListen.track', 'track')
            ->andWhere('track.artist = :artist')
            ->setParameter('artist', $artist)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return list<TrackListen>
     */
    public function findRecentForListener(User $listener, int $limit = 10): array
    {
        return $this->createQueryBuilder('trackListen')
            ->innerJoin('trackListen.track', 'track')
            ->innerJoin('track.artist', 'artist')
            ->leftJoin('artist.artistProfile', 'artistProfile')
            ->addSelect('track', 'artist', 'artistProfile')
            ->andWhere('trackListen.listener = :listener')
            ->setParameter('listener', $listener)
            ->orderBy('trackListen.createdAt', 'DESC')
            ->addOrderBy('trackListen.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
