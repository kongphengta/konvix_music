<?php

namespace App\Tests\Controller;

use App\Controller\TrackListenController;
use App\Entity\Track;
use App\Entity\TrackListen;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final class TrackListenControllerTest extends TestCase
{
    public function testRecordCreatesOneListenAndIncrementsTrackCounter(): void
    {
        $listener = new User();
        $listener->setFirstName('Jean');
        $listener->setLastName('Dupont');
        $listener->setUsername('jean.listener');
        $listener->setEmail('jean@example.com');
        $listener->setPassword('hashed-password');
        $listener->setRoles(['ROLE_LISTENER']);
        $controller = $this->createController($listener);
        $track = new Track();
        $track->setTitle('Midnight Echo');

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $query = $this->createMock(Query::class);
        $query->expects($this->once())->method('setParameter')->with('track', $track)->willReturnSelf();
        $query->expects($this->once())->method('execute');
        $entityManager->method('createQuery')->willReturn($query);
        $entityManager->method('wrapInTransaction')->willReturnCallback(static fn (callable $callback) => $callback($entityManager));
        $entityManager->method('refresh')->willReturnCallback(static fn (Track $refreshedTrack) => $refreshedTrack->incrementListenCount());
        $entityManager->expects($this->once())
            ->method('persist')
            ->with($this->callback(static fn ($listen) => $listen instanceof TrackListen
                && $listen->getTrack() === $track
                && $listen->getListener() === $listener
                && strlen((string) $listen->getSessionHash()) === 64));
        $response = $controller->record($track, $this->createRequest(), $entityManager);

        $this->assertSame(201, $response->getStatusCode());
        $this->assertSame(1, $track->getListenCount());
        $this->assertSame('1 Écoute', $track->getListenCountLabel());
        $this->assertTrue($response->getContent() !== false);
        $this->assertStringContainsString('"recorded":true', (string) $response->getContent());
    }

    public function testRecordCountsEachCompletionInTheSameSession(): void
    {
        $controller = $this->createController();
        $track = new Track();
        $track->setTitle('Sunset Drive');
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $query = $this->createMock(Query::class);
        $query->expects($this->exactly(10))->method('setParameter')->with('track', $track)->willReturnSelf();
        $query->expects($this->exactly(10))->method('execute');
        $entityManager->method('createQuery')->willReturn($query);
        $entityManager->method('wrapInTransaction')->willReturnCallback(static fn (callable $callback) => $callback($entityManager));
        $entityManager->method('refresh')->willReturnCallback(static fn (Track $refreshedTrack) => $refreshedTrack->incrementListenCount());
        $entityManager->expects($this->exactly(10))->method('persist');
        $request = $this->createRequest();

        for ($count = 1; $count <= 10; ++$count) {
            $response = $controller->record($track, $request, $entityManager);
            $this->assertSame(201, $response->getStatusCode());
            $this->assertSame($count, $track->getListenCount());
        }

        $this->assertStringContainsString('"listenCount":10', (string) $response->getContent());
    }

    private function createController(?User $listener = null): TrackListenController
    {
        $tokenStorage = $this->createStub(TokenStorageInterface::class);
        $tokenStorage->method('getToken')->willReturn(
            $listener ? new UsernamePasswordToken($listener, 'main', $listener->getRoles()) : null
        );

        $csrfTokenManager = $this->createStub(CsrfTokenManagerInterface::class);
        $csrfTokenManager->method('isTokenValid')->willReturn(true);

        $container = $this->createStub(ContainerInterface::class);
        $container->method('has')->willReturnMap([
            ['security.csrf.token_manager', true],
            ['security.token_storage', true],
            ['serializer', false],
        ]);
        $container->method('get')->willReturnMap([
            ['security.csrf.token_manager', $csrfTokenManager],
            ['security.token_storage', $tokenStorage],
        ]);

        $controller = new TrackListenController();
        $controller->setContainer($container);

        return $controller;
    }

    private function createRequest(): Request
    {
        $request = new Request([], [], [], [], [], [
            'REQUEST_METHOD' => 'POST',
            'HTTP_X_CSRF_TOKEN' => 'valid-token',
        ]);
        $request->setSession(new Session(new MockArraySessionStorage()));

        return $request;
    }
}
