<?php

namespace App\Controller;

use App\Entity\ArtistProfile;
use App\Entity\Track;
use App\Repository\ArtistProfileRepository;
use App\Repository\TrackRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class SearchController extends AbstractController
{
    #[Route('/search', name: 'app_search', methods: ['GET'])]
    public function index(
        Request $request,
        TrackRepository $trackRepository,
        ArtistProfileRepository $artistProfileRepository,
    ): Response {
        $query = $this->normalizeQuery($request->query->getString('q'));
        $type = $request->query->getString('type', 'all');
        if (!in_array($type, ['all', 'tracks', 'artists', 'playlists'], true)) {
            $type = 'all';
        }
        $pageSize = $type === 'all' ? 8 : 12;
        $page = max(1, $request->query->getInt('page', 1));
        $offset = ($page - 1) * $pageSize;

        $counts = [
            'tracks' => $query === '' ? 0 : $trackRepository->countSearch($query),
            'artists' => $query === '' ? 0 : $artistProfileRepository->countSearch($query),
            'playlists' => $query === '' ? 0 : $trackRepository->countPlaylistSearch($query),
        ];
        $totalPages = $type === 'all'
            ? 1
            : max(1, (int) ceil(($counts[$type] ?? 0) / $pageSize));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $pageSize;

        $tracks = $query !== '' && ($type === 'all' || $type === 'tracks')
            ? $trackRepository->search($query, $pageSize, $offset)
            : [];
        $artists = $query !== '' && ($type === 'all' || $type === 'artists')
            ? $artistProfileRepository->search($query, $pageSize, $offset)
            : [];
        $playlists = $query !== '' && ($type === 'all' || $type === 'playlists')
            ? $trackRepository->searchPlaylists($query, $pageSize, $offset)
            : [];

        return $this->render('search/index.html.twig', [
            'query' => $query,
            'tracks' => $tracks,
            'artists' => $artists,
            'playlists' => $playlists,
            'counts' => $counts,
            'type' => $type,
            'currentPage' => $page,
            'totalPages' => $totalPages,
        ]);
    }

    #[Route('/search/suggestions', name: 'app_search_suggestions', methods: ['GET'])]
    public function suggestions(
        Request $request,
        TrackRepository $trackRepository,
        ArtistProfileRepository $artistProfileRepository,
    ): JsonResponse {
        $query = $this->normalizeQuery($request->query->getString('q'));
        if (mb_strlen($query) < 2) {
            return new JsonResponse(['tracks' => [], 'artists' => [], 'playlists' => []]);
        }

        $tracks = array_map(
            fn (Track $track) => [
                'title' => $track->getTitle(),
                'subtitle' => $track->getArtist()?->getArtistProfile()?->getArtistName() ?? 'Artist',
                'url' => $track->getArtist()?->getArtistProfile()?->getSlug()
                    ? $this->generateUrl('app_artist_public', ['slug' => $track->getArtist()->getArtistProfile()->getSlug()])
                    : $this->generateUrl('app_home', ['_fragment' => 'songs']),
            ],
            $trackRepository->search($query, 5),
        );
        $artists = array_map(
            fn (ArtistProfile $profile) => [
                'title' => $profile->getArtistName(),
                'subtitle' => trim(sprintf('%s %s', $profile->getCity() ?? '', $profile->getCountry() ?? '')),
                'url' => $this->generateUrl('app_artist_public', ['slug' => $profile->getSlug()]),
            ],
            $artistProfileRepository->search($query, 5),
        );
        $playlists = array_map(
            static fn (array $playlist) => [
                'title' => $playlist['playlist'],
                'subtitle' => sprintf('%s · %d tracks', $playlist['artistName'], (int) $playlist['trackCount']),
                'url' => null,
                'slug' => $playlist['slug'],
            ],
            $trackRepository->searchPlaylists($query, 5),
        );

        foreach ($playlists as &$playlist) {
            $playlist['url'] = $this->generateUrl('app_artist_public_playlists', ['slug' => $playlist['slug']]);
            unset($playlist['slug']);
        }
        unset($playlist);

        return new JsonResponse([
            'tracks' => $tracks,
            'artists' => $artists,
            'playlists' => $playlists,
        ]);
    }

    private function normalizeQuery(string $query): string
    {
        return mb_substr(trim(preg_replace('/\s+/u', ' ', $query) ?? ''), 0, 100);
    }
}
