<?php

namespace App\Twig;

use App\Entity\ArtistProfile;
use Doctrine\ORM\EntityManagerInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class ArtistMenuExtension extends AbstractExtension
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('artist_menu_items', [$this, 'getArtistMenuItems']),
        ];
    }

    public function getArtistMenuItems(): array
    {
        $profiles = $this->entityManager->getRepository(ArtistProfile::class)->findBy([], ['artistName' => 'ASC']);

        $items = [];

        $seenSlugs = [];

        foreach ($profiles as $profile) {
            $artistName = trim((string) $profile->getArtistName());
            $slug = trim((string) $profile->getSlug());

            if ('' === $artistName || '' === $slug) {
                continue;
            }

            if ('konvix-music' === strtolower($slug)) {
                continue;
            }

            if (isset($seenSlugs[strtolower($slug)])) {
                continue;
            }

            $seenSlugs[strtolower($slug)] = true;

            $items[] = [
                'name' => $artistName,
                'slug' => $slug,
            ];
        }

        return $items;
    }
}
