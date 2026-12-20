<?php

namespace App\Tests\Controller;

use App\Controller\FavoriteController;
use App\Entity\Favorite;
use App\Entity\Track;
use App\Entity\User;
use App\Repository\FavoriteRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final class FavoriteControllerTest extends TestCase
{
    public function testToggleAddsFavoriteAndReturnsToThePreviousPage(): void
    {
        [$controller, $user] = $this->createController();
        $track = new Track();
        $track->setTitle('Midnight Echo');
        $trackId = new \ReflectionProperty(Track::class, 'id');
        $trackId->setValue($track, 42);

        $repository = $this->createMock(FavoriteRepository::class);
        $repository->expects($this->once())
            ->method('findOneBy')
            ->with(['user' => $user, 'track' => $track])
            ->willReturn(null);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())
            ->method('persist')
            ->with($this->callback(static fn ($favorite) => $favorite instanceof Favorite
                && $favorite->getUser() === $user
                && $favorite->getTrack() === $track));
        $entityManager->expects($this->once())->method('flush');
        $entityManager->expects($this->never())->method('remove');

        $request = $this->createRequest('/listener/dashboard');
        $response = $controller->toggle($track, $request, $entityManager, $repository);

        $this->assertSame(Response::HTTP_FOUND, $response->getStatusCode());
        $this->assertSame('/listener/dashboard', $response->headers->get('Location'));
        $this->assertCount(1, $user->getFavorites());
        $this->assertTrue($user->isTrackFavorite(42));
    }

    public function testToggleRemovesExistingFavoriteAndRejectsExternalReturnUrl(): void
    {
        [$controller, $user] = $this->createController();
        $track = new Track();
        $track->setTitle('Sunset Drive');
        $favorite = (new Favorite())->setUser($user)->setTrack($track);
        $user->addFavorite($favorite);
        $track->addFavorite($favorite);

        $repository = $this->createMock(FavoriteRepository::class);
        $repository->expects($this->once())
            ->method('findOneBy')
            ->with(['user' => $user, 'track' => $track])
            ->willReturn($favorite);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('remove')->with($favorite);
        $entityManager->expects($this->once())->method('flush');
        $entityManager->expects($this->never())->method('persist');

        $request = $this->createRequest('//external.example/favorites');
        $response = $controller->toggle($track, $request, $entityManager, $repository);

        $this->assertSame(Response::HTTP_FOUND, $response->getStatusCode());
        $this->assertSame('/', $response->headers->get('Location'));
        $this->assertCount(0, $user->getFavorites());
        $this->assertCount(0, $track->getFavorites());
    }

    /**
     * @return array{FavoriteController, User}
     */
    private function createController(): array
    {
        $user = new User();
        $user->setFirstName('Jean');
        $user->setLastName('Dupont');
        $user->setUsername('jean.dupont.listener');
        $user->setEmail('listener@example.com');
        $user->setPassword('hashed-password');
        $user->setRoles(['ROLE_LISTENER']);

        $tokenStorage = $this->createStub(TokenStorageInterface::class);
        $tokenStorage->method('getToken')->willReturn(
            new UsernamePasswordToken($user, 'main', $user->getRoles())
        );

        $csrfTokenManager = $this->createStub(CsrfTokenManagerInterface::class);
        $csrfTokenManager->method('isTokenValid')->willReturn(true);

        $session = new Session(new MockArraySessionStorage());
        $requestStack = $this->createStub(RequestStack::class);
        $requestStack->method('getSession')->willReturn($session);

        $container = $this->createStub(ContainerInterface::class);
        $container->method('has')->willReturnMap([
            ['security.token_storage', true],
            ['security.csrf.token_manager', true],
            ['request_stack', true],
        ]);
        $container->method('get')->willReturnMap([
            ['security.token_storage', $tokenStorage],
            ['security.csrf.token_manager', $csrfTokenManager],
            ['request_stack', $requestStack],
        ]);

        $controller = new FavoriteController();
        $controller->setContainer($container);

        return [$controller, $user];
    }

    private function createRequest(string $returnTo): Request
    {
        return new Request([], [
            '_token' => 'valid-token',
            'return_to' => $returnTo,
        ], [], [], [], ['REQUEST_METHOD' => 'POST']);
    }
}
