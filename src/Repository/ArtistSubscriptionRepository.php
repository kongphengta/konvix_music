<?php

namespace App\Repository;

use App\Entity\ArtistSubscription;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ArtistSubscription>
 */
class ArtistSubscriptionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ArtistSubscription::class);
    }

    public function findForListenerAndArtist(User $listener, User $artist): ?ArtistSubscription
    {
        return $this->findOneBy([
            'listener' => $listener,
            'artist' => $artist,
        ]);
    }

    /**
     * @return list<ArtistSubscription>
     */
    public function findLatestForListener(User $listener): array
    {
        return $this->findBy(['listener' => $listener], ['createdAt' => 'DESC']);
    }
}
