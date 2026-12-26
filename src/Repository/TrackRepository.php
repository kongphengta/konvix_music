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

    /**
     * @return list<Track>
     */
    public function search(string $query, int $limit = 20, int $offset = 0): array
    {
        $term = self::likePattern($query);

        return $this->createQueryBuilder('track')
            ->innerJoin('track.artist', 'artist')
            ->leftJoin('artist.artistProfile', 'profile')
            ->andWhere(
                'track.title LIKE :term ESCAPE \'!\'
                OR track.description LIKE :term ESCAPE \'!\'
                OR track.genre LIKE :term ESCAPE \'!\'
                OR track.playlist LIKE :term ESCAPE \'!\'
                OR profile.artistName LIKE :term ESCAPE \'!\''
            )
            ->setParameter('term', $term)
            ->orderBy('track.listenCount', 'DESC')
            ->addOrderBy('track.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<array{playlist: string, slug: string, artistName: string, trackCount: int|string}>
     */
    public function searchPlaylists(string $query, int $limit = 20, int $offset = 0): array
    {
        $term = self::likePattern($query);

        return $this->createQueryBuilder('track')
            ->select(
                'track.playlist AS playlist',
                'profile.slug AS slug',
                'profile.artistName AS artistName',
                'COUNT(track.id) AS trackCount'
            )
            ->innerJoin('track.artist', 'artist')
            ->innerJoin('artist.artistProfile', 'profile')
            ->andWhere('track.playlist IS NOT NULL')
            ->andWhere('track.playlist <> :empty')
            ->andWhere('track.playlist LIKE :term ESCAPE \'!\'')
            ->setParameter('empty', '')
            ->setParameter('term', $term)
            ->groupBy('track.playlist, profile.slug, profile.artistName')
            ->orderBy('trackCount', 'DESC')
            ->addOrderBy('track.playlist', 'ASC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getArrayResult();
    }

    public function countSearch(string $query): int
    {
        $term = self::likePattern($query);

        return (int) $this->createQueryBuilder('track')
            ->select('COUNT(track.id)')
            ->innerJoin('track.artist', 'artist')
            ->leftJoin('artist.artistProfile', 'profile')
            ->andWhere(
                'track.title LIKE :term ESCAPE \'!\'
                OR track.description LIKE :term ESCAPE \'!\'
                OR track.genre LIKE :term ESCAPE \'!\'
                OR track.playlist LIKE :term ESCAPE \'!\'
                OR profile.artistName LIKE :term ESCAPE \'!\''
            )
            ->setParameter('term', $term)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countPlaylistSearch(string $query): int
    {
        $term = self::likePattern($query);

        return (int) $this->createQueryBuilder('track')
            ->select('COUNT(DISTINCT CONCAT(profile.slug, \'-\', track.playlist))')
            ->innerJoin('track.artist', 'artist')
            ->innerJoin('artist.artistProfile', 'profile')
            ->andWhere('track.playlist IS NOT NULL')
            ->andWhere('track.playlist <> :empty')
            ->andWhere('track.playlist LIKE :term ESCAPE \'!\'')
            ->setParameter('empty', '')
            ->setParameter('term', $term)
            ->getQuery()
            ->getSingleScalarResult();
    }

    private static function likePattern(string $query): string
    {
        $escaped = addcslashes(trim($query), '!%_');

        return '%' . $escaped . '%';
    }
}
