<?php

namespace App\Repository;

use App\Entity\Playlist;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Playlist> */
class PlaylistRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Playlist::class);
    }

    /** @return list<Playlist> */
    public function findForOwner(User $owner): array
    {
        return $this->createQueryBuilder('playlist')
            ->andWhere('playlist.owner = :owner')
            ->setParameter('owner', $owner)
            ->leftJoin('playlist.items', 'item')
            ->addSelect('item')
            ->leftJoin('item.track', 'track')
            ->addSelect('track')
            ->orderBy('playlist.updatedAt', 'DESC')
            ->addOrderBy('playlist.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
