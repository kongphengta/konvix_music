<?php

namespace App\Tests\Controller;

use App\Entity\ArtistProfile;
use App\Entity\Track;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HomePlayerTest extends WebTestCase
{
    public function testHomeExposesTrackDescriptionsToThePlayer(): void
    {
        $client = static::createClient();

        $track = $this->createStub(Track::class);
        $track->method('getId')->willReturn(1);
        $track->method('getTitle')->willReturn('First track');
        $track->method('getDescription')->willReturn("Une \"description\" & <texte>\nDeuxième ligne");
        $track->method('getEffectiveAudioFileName')->willReturn('first.mp3');
        $track->method('getCreatedAt')->willReturn(new \DateTimeImmutable());

        $withoutDescription = $this->createStub(Track::class);
        $withoutDescription->method('getId')->willReturn(2);
        $withoutDescription->method('getTitle')->willReturn('Second track');
        $withoutDescription->method('getEffectiveAudioFileName')->willReturn('second.mp3');
        $withoutDescription->method('getCreatedAt')->willReturn(new \DateTimeImmutable());

        $repository = $this->createStub(EntityRepository::class);
        $repository->method('findBy')->willReturn([$track, $withoutDescription]);
        $artistRepository = $this->createStub(EntityRepository::class);
        $artistRepository->method('findBy')->willReturn([]);
        $entityManager = $this->createStub(EntityManager::class);
        $entityManager->method('isOpen')->willReturn(true);
        $entityManager->method('getRepository')->willReturnMap([
            [Track::class, $repository],
            [ArtistProfile::class, $artistRepository],
        ]);
        static::getContainer()->set(EntityManagerInterface::class, $entityManager);

        $crawler = $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSame("Une \"description\" & <texte>\nDeuxième ligne", $crawler->filter('.track-row')->eq(0)->attr('data-track-description'));
        self::assertSame('', $crawler->filter('.track-row')->eq(1)->attr('data-track-description'));
        self::assertCount(1, $crawler->filter('#player-artist + #player-description[hidden] + #player-listeners'));
    }
}
