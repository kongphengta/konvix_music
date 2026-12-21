<?php

namespace App\Tests\Controller;

use App\Entity\ArtistProfile;
use App\Entity\Track;
use App\Entity\User;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ArtistPlayerTest extends WebTestCase
{
    public function testArtistPageExposesDescriptionsForTracksAndPlaylistCards(): void
    {
        $client = static::createClient();

        $artist = new User();
        $profile = new ArtistProfile();
        $profile->setUser($artist);
        $profile->setArtistName('Luna Wave');
        $profile->setSlug('luna-wave');

        $track = $this->createStub(Track::class);
        $track->method('getId')->willReturn(1);
        $track->method('getTitle')->willReturn('First track');
        $track->method('getDescription')->willReturn('Une "description" & <texte>');
        $track->method('getEffectiveAudioFileName')->willReturn('first.mp3');

        $withoutDescription = $this->createStub(Track::class);
        $withoutDescription->method('getId')->willReturn(2);
        $withoutDescription->method('getTitle')->willReturn('Second track');
        $withoutDescription->method('getEffectiveAudioFileName')->willReturn('second.mp3');

        $profileRepository = $this->createStub(EntityRepository::class);
        $profileRepository->method('findOneBy')->willReturn($profile);
        $profileRepository->method('findBy')->willReturn([]);
        $trackRepository = $this->createStub(EntityRepository::class);
        $trackRepository->method('findBy')->willReturn([$track, $withoutDescription]);
        $entityManager = $this->createStub(EntityManager::class);
        $entityManager->method('isOpen')->willReturn(true);
        $entityManager->method('getRepository')->willReturnMap([
            [ArtistProfile::class, $profileRepository],
            [Track::class, $trackRepository],
        ]);
        static::getContainer()->set(EntityManagerInterface::class, $entityManager);

        $crawler = $client->request('GET', '/artist/luna-wave');

        self::assertResponseIsSuccessful();
        self::assertSame('Une "description" & <texte>', $crawler->filter('.artist-track-row')->eq(0)->attr('data-track-description'));
        self::assertSame('', $crawler->filter('.artist-track-row')->eq(1)->attr('data-track-description'));
        self::assertSame('Une "description" & <texte>', $crawler->filter('.artist-album-card')->eq(0)->attr('data-track-description'));
        self::assertCount(1, $crawler->filter('#player-artist + #player-description[hidden] + #player-listeners'));
        self::assertCount(1, $crawler->filter('.artist-profile-player .showcase-player-panel > .row > .col-lg-3 #player-art'));
        self::assertCount(1, $crawler->filter('.artist-profile-player .showcase-player-panel > .row > .col-lg-6 #play-toggle'));
        self::assertCount(1, $crawler->filter('.artist-profile-player .showcase-player-panel > .row > .col-lg-3 #volume-control'));
        self::assertCount(1, $crawler->filter('.artist-profile-player audio#artist-public-audio'));
        self::assertCount(2, $crawler->filter('.artist-tracks-table__artist-inline > .artist-tracks-table__artist-actions + .artist-tracks-table__artist-name'));
    }
}
