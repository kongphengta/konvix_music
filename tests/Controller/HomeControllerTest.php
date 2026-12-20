<?php

namespace App\Tests\Controller;

use App\Controller\HomeController;
use App\Entity\Track;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

final class HomeControllerTest extends TestCase
{
    private function ensureAudioFileExists(string $fileName): void
    {
        $audioDir = __DIR__ . '/../../public/uploads/tracks/audio';
        if (!is_dir($audioDir)) {
            mkdir($audioDir, 0777, true);
        }

        file_put_contents($audioDir . '/' . $fileName, 'test-audio');
    }

    public function testIndexRendersFallbackArtistNameWhenArtistProfileIsMissing(): void
    {
        $this->ensureAudioFileExists('midnight-echo.mp3');

        $user = new User();
        $user->setFirstName('Luna');
        $user->setLastName('Wave');
        $user->setUsername('luna-wave');
        $user->setEmail('luna@example.com');
        $user->setPassword('hashed-password');
        $user->setRoles(['ROLE_ARTIST']);

        $track = new Track();
        $track->setArtist($user);
        $track->setTitle('Midnight Echo');
        $track->setDescription('Une balade nocturne.');
        $track->setAudioFileName('midnight-echo.mp3');

        $repository = $this->createMock(EntityRepository::class);
        $repository->expects($this->once())
            ->method('findBy')
            ->with([], ['createdAt' => 'DESC'], 20)
            ->willReturn([$track]);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getRepository')
            ->with(Track::class)
            ->willReturn($repository);

        $twig = $this->createMock(Environment::class);
        $twig->expects($this->once())
            ->method('render')
            ->with(
                'home/index.html.twig',
                [
                    'tracks' => [[
                        'id' => null,
                        'title' => 'Midnight Echo',
                        'description' => 'Une balade nocturne.',
                        'audioFileName' => 'midnight-echo.mp3',
                        'coverFileName' => null,
                        'artistName' => 'Luna Wave',
                        'artistLocation' => '',
                        'createdAt' => $track->getCreatedAt(),
                        'listenCount' => '0 Écoutes',
                    ]],
                ]
            )
            ->willReturn('<html><body>ok</body></html>');

        $container = $this->createMock(ContainerInterface::class);
        $container->method('has')->with('twig')->willReturn(true);
        $container->method('get')->with('twig')->willReturn($twig);

        $controller = new HomeController();
        $controller->setContainer($container);

        $response = $controller->index($entityManager);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertSame('<html><body>ok</body></html>', $response->getContent());
    }

    public function testIndexSkipsTracksWithoutPlayableAudioFile(): void
    {
        $this->ensureAudioFileExists('sunset-drive.mp3');

        $validArtist = new User();
        $validArtist->setFirstName('Ava');
        $validArtist->setLastName('Bloom');
        $validArtist->setUsername('ava-bloom');
        $validArtist->setEmail('ava@example.com');
        $validArtist->setPassword('hashed-password');
        $validArtist->setRoles(['ROLE_ARTIST']);

        $validTrack = new Track();
        $validTrack->setArtist($validArtist);
        $validTrack->setTitle('Sunset Drive');
        $validTrack->setAudioFileName('sunset-drive.mp3');

        $invalidTrack = new Track();
        $invalidTrack->setArtist($validArtist);
        $invalidTrack->setTitle('Broken Track');
        $invalidTrack->setAudioFileName('missing-track.mp3');

        $repository = $this->createMock(EntityRepository::class);
        $repository->expects($this->once())
            ->method('findBy')
            ->with([], ['createdAt' => 'DESC'], 20)
            ->willReturn([$invalidTrack, $validTrack]);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getRepository')
            ->with(Track::class)
            ->willReturn($repository);

        $twig = $this->createMock(Environment::class);
        $twig->expects($this->once())
            ->method('render')
            ->with(
                'home/index.html.twig',
                ['tracks' => [[
                    'id' => null,
                    'title' => 'Sunset Drive',
                    'description' => null,
                    'audioFileName' => 'sunset-drive.mp3',
                    'coverFileName' => null,
                    'artistName' => 'Ava Bloom',
                    'artistLocation' => '',
                    'createdAt' => $validTrack->getCreatedAt(),
                    'listenCount' => '0 Écoutes',
                ]]]
            )
            ->willReturn('<html><body>ok</body></html>');

        $container = $this->createMock(ContainerInterface::class);
        $container->method('has')->with('twig')->willReturn(true);
        $container->method('get')->with('twig')->willReturn($twig);

        $controller = new HomeController();
        $controller->setContainer($container);

        $response = $controller->index($entityManager);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertSame('<html><body>ok</body></html>', $response->getContent());
    }
}
