<?php

namespace App\Tests\Controller;

use App\Controller\ArtistTrackController;
use App\Entity\ArtistProfile;
use App\Entity\Track;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Twig\Environment;

final class ArtistPublicPageTest extends KernelTestCase
{
    public function testProfilePathMatchesProfileRoute(): void
    {
        self::bootKernel();

        $route = self::getContainer()->get('router')->match('/artist/profile');

        $this->assertSame('app_artist_profile', $route['_route']);
    }

    public function testTrackUploadRouteDisablesProfilerCollection(): void
    {
        $arguments = (new \ReflectionMethod(ArtistTrackController::class, 'new'))
            ->getAttributes(Route::class)[0]
            ->getArguments();

        $this->assertFalse($arguments['defaults']['_profiler_collect'] ?? null);
    }

    public function testTrackEditAndDeleteRoutesAreConfigured(): void
    {
        $editArguments = (new \ReflectionMethod(ArtistTrackController::class, 'edit'))
            ->getAttributes(Route::class)[0]
            ->getArguments();
        $deleteArguments = (new \ReflectionMethod(ArtistTrackController::class, 'delete'))
            ->getAttributes(Route::class)[0]
            ->getArguments();

        $this->assertSame('app_artist_tracks_edit', $editArguments['name']);
        $this->assertSame('app_artist_tracks_delete', $deleteArguments['name']);
        $this->assertSame(['POST'], $deleteArguments['methods']);
    }

    public function testPublicProfileLoadsArtistDetailsAndTracks(): void
    {
        $user = new User();
        $user->setFirstName('Luna');
        $user->setLastName('Wave');
        $user->setUsername('luna-wave');
        $user->setEmail('luna@example.com');
        $user->setPassword('hashed-password');
        $user->setRoles(['ROLE_ARTIST']);
        $user->setIsVerified(true);

        $profile = new ArtistProfile();
        $profile->setUser($user);
        $profile->setArtistName('Luna Wave');
        $profile->setSlug('luna-wave');
        $profile->setBio('Art pop et énergie pure.');
        $profile->setCity('Paris');
        $profile->setCountry('France');

        $track = new Track();
        $track->setArtist($user);
        $track->setTitle('Midnight Echo');

        $profileRepository = $this->getMockBuilder(EntityRepository::class)
            ->disableOriginalConstructor()
            ->getMock();
        $profileRepository->expects($this->once())
            ->method('findOneBy')
            ->with(['slug' => 'luna-wave'])
            ->willReturn($profile);

        $trackRepository = $this->getMockBuilder(EntityRepository::class)
            ->disableOriginalConstructor()
            ->getMock();
        $trackRepository->expects($this->once())
            ->method('findBy')
            ->with(['artist' => $user], ['createdAt' => 'DESC'])
            ->willReturn([$track]);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getRepository')
            ->willReturnMap([
                [ArtistProfile::class, $profileRepository],
                [Track::class, $trackRepository],
            ]);

        $twig = $this->createMock(Environment::class);
        $twig->expects($this->once())
            ->method('render')
            ->with(
                'artist/public_profile.html.twig',
                [
                    'profile' => $profile,
                    'tracks' => [$track],
                ]
            )
            ->willReturn('<html><body>Luna Wave Midnight Echo</body></html>');

        $container = $this->createMock(ContainerInterface::class);
        $container->method('has')->with('twig')->willReturn(true);
        $container->method('get')->with('twig')->willReturn($twig);

        $controller = new ArtistTrackController();
        $controller->setContainer($container);

        $response = $controller->publicProfile('luna-wave', $entityManager);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertStringContainsString('Luna Wave', $response->getContent());
        $this->assertStringContainsString('Midnight Echo', $response->getContent());
    }

    public function testArtistTracksIndexUsesTwelveResultsPerPage(): void
    {
        self::bootKernel();

        $user = new User();
        $user->setFirstName('Luna');
        $user->setLastName('Wave');
        $user->setUsername('luna-wave');
        $user->setEmail('luna@example.com');
        $user->setPassword('hashed-password');
        $user->setRoles(['ROLE_ARTIST']);
        $user->setIsVerified(true);

        $tokenStorage = $this->createMock(TokenStorageInterface::class);
        $tokenStorage->expects($this->once())
            ->method('getToken')
            ->willReturn(new UsernamePasswordToken($user, 'main', $user->getRoles()));

        $track = new Track();
        $track->setArtist($user);
        $track->setTitle('Midnight Echo');

        $trackRepository = $this->getMockBuilder(EntityRepository::class)
            ->disableOriginalConstructor()
            ->getMock();
        $trackRepository->expects($this->once())
            ->method('count')
            ->with(['artist' => $user])
            ->willReturn(13);
        $trackRepository->expects($this->once())
            ->method('findBy')
            ->with(['artist' => $user], ['createdAt' => 'DESC'], 12, 0)
            ->willReturn([$track]);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getRepository')
            ->with(Track::class)
            ->willReturn($trackRepository);

        $twig = $this->createMock(Environment::class);
        $twig->expects($this->once())
            ->method('render')
            ->with(
                'artist/tracks.html.twig',
                [
                    'tracks' => [$track],
                    'currentPage' => 1,
                    'totalPages' => 2,
                    'totalTracks' => 13,
                    'pageSize' => 12,
                ]
            )
            ->willReturn('<html><body>Midnight Echo</body></html>');

        $container = $this->createMock(ContainerInterface::class);
        $container->method('has')->willReturnMap([
            ['twig', true],
            ['security.token_storage', true],
        ]);
        $container->method('get')->willReturnMap([
            ['twig', $twig],
            ['security.token_storage', $tokenStorage],
        ]);

        $controller = new ArtistTrackController();
        $controller->setContainer($container);

        $response = $controller->index(new Request(), $entityManager);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertStringContainsString('Midnight Echo', $response->getContent());
    }
}
