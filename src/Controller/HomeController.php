<?php

namespace App\Controller;

use App\Entity\Track;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(EntityManagerInterface $entityManager): Response
    {
        $tracks = $entityManager->getRepository(Track::class)->findBy([], ['createdAt' => 'DESC'], 20);

        $normalizedTracks = [];
        foreach ($tracks as $track) {
            $audioFileName = $track->getEffectiveAudioFileName();
            if ($audioFileName === null || trim((string) $audioFileName) === '') {
                $audioFileName = $track->getAudioFileName();
                if ($audioFileName === null || trim((string) $audioFileName) === '') {
                    continue;
                }

                $actualAudioPath = __DIR__ . '/../../public/uploads/tracks/audio/' . $audioFileName;
                if (!is_file($actualAudioPath)) {
                    continue;
                }
            }

            $artist = $track->getArtist();
            $artistProfile = $artist?->getArtistProfile();

            $normalizedTracks[] = [
                'id' => $track->getId(),
                'artistId' => $artist?->getId(),
                'subscriberCount' => $artist?->getSubscribers()->count() ?? 0,
                'title' => $track->getTitle(),
                'description' => $track->getDescription(),
                'audioFileName' => $audioFileName,
                'coverFileName' => $track->getEffectiveCoverImageName() ?? $track->getCoverImageName(),
                'artistName' => $this->resolveArtistName($artist, $artistProfile),
                'artistLocation' => $this->resolveArtistLocation($artistProfile),
                'createdAt' => $track->getCreatedAt(),
                'listenCount' => $this->resolveListenCount($track),
                'favoriteCount' => $track->getFavoriteCount(),
            ];

            if (count($normalizedTracks) >= 5) {
                break;
            }
        }

        return $this->render('home/index.html.twig', [
            'tracks' => $normalizedTracks,
        ]);
    }

    private function resolveArtistName(?\App\Entity\User $artist, ?\App\Entity\ArtistProfile $artistProfile): string
    {
        if ($artistProfile !== null && $artistProfile->getArtistName()) {
            return $artistProfile->getArtistName();
        }

        if ($artist === null) {
            return 'Artiste';
        }

        $firstName = trim((string) $artist->getFirstName());
        $lastName = trim((string) $artist->getLastName());

        if ($firstName !== '' && $lastName !== '') {
            return $firstName . ' ' . $lastName;
        }

        if ($firstName !== '') {
            return $firstName;
        }

        if ($lastName !== '') {
            return $lastName;
        }

        return 'Artiste';
    }

    private function resolveArtistLocation(?\App\Entity\ArtistProfile $artistProfile): string
    {
        if ($artistProfile === null) {
            return '';
        }

        $city = trim((string) $artistProfile->getCity());
        $country = trim((string) $artistProfile->getCountry());

        if ($city !== '' && $country !== '') {
            return sprintf('%s-%s', $this->normalizeLocationToken($city), $this->normalizeLocationToken($country));
        }

        if ($city !== '') {
            return $this->normalizeLocationToken($city);
        }

        if ($country !== '') {
            return $this->normalizeLocationToken($country);
        }

        return '';
    }

    private function normalizeLocationToken(string $value): string
    {
        $normalized = preg_replace('/\s+/', '-', trim($value));

        return strtoupper((string) $normalized);
    }

    private function resolveListenCount(\App\Entity\Track $track): string
    {
        return $track->getListenCountLabel();
    }
}
