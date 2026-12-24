<?php

namespace App\Repository;

use App\Entity\Track;
use App\Entity\TrackComment;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TrackComment>
 */
class TrackCommentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TrackComment::class);
    }

    /**
     * @return list<TrackComment>
     */
    public function findLatestForTrack(Track $track, int $limit = 50): array
    {
        return $this->createQueryBuilder('comment')
            ->andWhere('comment.track = :track')
            ->setParameter('track', $track)
            ->orderBy('comment.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
