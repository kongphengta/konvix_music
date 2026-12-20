<?php

namespace App\Tests\Controller;

use App\Controller\AuthController;
use App\Entity\Favorite;
use App\Entity\TrackListen;
use App\Entity\User;
use App\Entity\UserVerification;
use App\Repository\TrackListenRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

final class AuthControllerTest extends TestCase
{
    public function testBecomeArtistGetOnlyShowsConfirmation(): void
    {
        $user = new User();
        $user->setFirstName('Jean');
        $user->setLastName('Dupont');
        $user->setUsername('jean.dupont.listener');
        $user->setEmail('auditeur@example.com');
        $user->setPassword('hashed-password');
        $user->setRoles(['ROLE_LISTENER']);
        $user->setIsVerified(true);

        $tokenStorage = $this->createStub(TokenStorageInterface::class);
        $tokenStorage->method('getToken')->willReturn(
            new UsernamePasswordToken($user, 'main', $user->getRoles())
        );

        $twig = $this->createMock(\Twig\Environment::class);
        $twig->expects($this->once())
            ->method('render')
            ->with('listener/become_artist.html.twig', [])
            ->willReturn('<html>confirmation</html>');

        $container = $this->createStub(ContainerInterface::class);
        $container->method('has')->willReturnMap([
            ['security.token_storage', true],
            ['twig', true],
        ]);
        $container->method('get')->willReturnMap([
            ['security.token_storage', $tokenStorage],
            ['twig', $twig],
        ]);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('flush');

        $controller = new AuthController();
        $controller->setContainer($container);

        $response = $controller->becomeArtist(new Request(), $entityManager);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertContains('ROLE_LISTENER', $user->getRoles());
        $this->assertNotContains('ROLE_ARTIST', $user->getRoles());
    }

    public function testListenerDashboardIncludesRecentListeningHistory(): void
    {
        $user = new User();
        $user->setFirstName('Jean');
        $user->setLastName('Dupont');
        $user->setUsername('jean.dupont.listener');
        $user->setEmail('auditeur@example.com');
        $user->setPassword('hashed-password');
        $user->setRoles(['ROLE_LISTENER']);
        $user->setIsVerified(true);

        $listen = (new TrackListen())
            ->setListener($user)
            ->setSessionHash(str_repeat('a', 64));

        $favoriteRepository = $this->createMock(EntityRepository::class);
        $favoriteRepository->expects($this->once())
            ->method('findBy')
            ->with(['user' => $user], ['createdAt' => 'DESC'])
            ->willReturn([]);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())
            ->method('getRepository')
            ->with(Favorite::class)
            ->willReturn($favoriteRepository);

        $trackListenRepository = $this->createMock(TrackListenRepository::class);
        $trackListenRepository->expects($this->once())
            ->method('findRecentForListener')
            ->with($user)
            ->willReturn([$listen]);

        $tokenStorage = $this->createStub(TokenStorageInterface::class);
        $tokenStorage->method('getToken')->willReturn(
            new UsernamePasswordToken($user, 'main', $user->getRoles())
        );

        $twig = $this->createMock(\Twig\Environment::class);
        $twig->expects($this->once())
            ->method('render')
            ->with(
                'listener/dashboard.html.twig',
                $this->callback(static fn (array $context) => $context['listeningHistory'] === [$listen])
            )
            ->willReturn('<html>dashboard</html>');

        $container = $this->createStub(ContainerInterface::class);
        $container->method('has')->willReturnMap([
            ['security.token_storage', true],
            ['twig', true],
        ]);
        $container->method('get')->willReturnMap([
            ['security.token_storage', $tokenStorage],
            ['twig', $twig],
        ]);

        $controller = new AuthController();
        $controller->setContainer($container);

        $response = $controller->listenerDashboard(new Request(), $entityManager, $trackListenRepository);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
    }

    public function testRegisterListenerCreatesVerificationAndRedirectsToVerificationPage(): void
    {
        $repository = $this->createMock(EntityRepository::class);
        $repository->method('findOneBy')
            ->willReturnMap([
                [['email' => 'auditeur@example.com'], null],
                [['username' => 'jean.dupont.listener'], null],
            ]);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getRepository')
            ->with(User::class)
            ->willReturn($repository);
        $createdListener = null;
        $entityManager->expects($this->exactly(2))
            ->method('persist')
            ->with($this->callback(static function ($value) use (&$createdListener) {
                if ($value instanceof User) {
                    $createdListener = $value;
                }

                return $value instanceof User || $value instanceof UserVerification;
            }));
        $entityManager->expects($this->once())
            ->method('flush');

        $passwordHasher = $this->createMock(UserPasswordHasherInterface::class);
        $passwordHasher->expects($this->once())
            ->method('hashPassword')
            ->with($this->isInstanceOf(User::class), 'secret123')
            ->willReturn('hashed-password');

        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects($this->once())
            ->method('send');

        $request = new Request([], [
            'firstName' => 'Jean',
            'lastName' => 'Dupont',
            'email' => 'auditeur@example.com',
            'password' => 'secret123',
            'confirmPassword' => 'secret123',
        ], [], [], [], ['REQUEST_METHOD' => 'POST']);

        $session = new Session(new MockArraySessionStorage());
        $requestStack = $this->createMock(RequestStack::class);
        $requestStack->method('getSession')->willReturn($session);

        $router = $this->createMock(RouterInterface::class);
        $router->method('generate')->willReturn('/verify?email=auditeur%40example.com');

        $container = $this->createMock(ContainerInterface::class);
        $container->method('has')->willReturnMap([
            ['twig', true],
            ['request_stack', true],
            ['router', true],
        ]);
        $container->method('get')->willReturnMap([
            ['twig', $this->createMock(\Twig\Environment::class)],
            ['request_stack', $requestStack],
            ['router', $router],
        ]);

        $controller = new AuthController();
        $controller->setContainer($container);

        $response = $controller->registerListener($request, $entityManager, $passwordHasher, $mailer);

        $this->assertSame(Response::HTTP_SEE_OTHER, $response->getStatusCode());
        $this->assertStringContainsString('/verify?email=auditeur%40example.com', $response->headers->get('Location'));
        $this->assertInstanceOf(User::class, $createdListener);
        $this->assertContains('ROLE_LISTENER', $createdListener->getRoles());
        $this->assertNotContains('ROLE_ARTIST', $createdListener->getRoles());
    }

    public function testVerifyRedirectsListenerToHomeAfterSuccessfulValidation(): void
    {
        $user = new User();
        $user->setFirstName('Jean');
        $user->setLastName('Dupont');
        $user->setUsername('jean.dupont.listener');
        $user->setEmail('auditeur@example.com');
        $user->setPassword('hashed-password');
        $user->setRoles(['ROLE_LISTENER']);

        $verification = new UserVerification();
        $verification->setUser($user);
        $verification->setCode('123456');
        $verification->setExpiresAt(new \DateTimeImmutable('+15 minutes'));

        $user->addVerificationCode($verification);

        $userRepository = $this->createMock(EntityRepository::class);
        $userRepository->expects($this->once())
            ->method('findOneBy')
            ->with(['email' => 'auditeur@example.com'])
            ->willReturn($user);

        $verificationRepository = $this->createMock(EntityRepository::class);
        $verificationRepository->expects($this->once())
            ->method('findBy')
            ->with(['user' => $user], ['createdAt' => 'DESC'])
            ->willReturn([$verification]);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getRepository')
            ->willReturnMap([
                [User::class, $userRepository],
                [UserVerification::class, $verificationRepository],
            ]);
        $entityManager->expects($this->once())
            ->method('flush');

        $tokenStorage = $this->createMock(TokenStorageInterface::class);
        $tokenStorage->expects($this->once())
            ->method('setToken')
            ->with($this->isInstanceOf(UsernamePasswordToken::class));

        $session = new Session(new MockArraySessionStorage());
        $requestStack = $this->createMock(RequestStack::class);
        $requestStack->method('getSession')->willReturn($session);

        $request = new Request([], [
            'email' => 'auditeur@example.com',
            'code' => '123456',
        ], [], [], [], ['REQUEST_METHOD' => 'POST']);
        $request->setSession($session);

        $router = $this->createMock(RouterInterface::class);
        $router->method('generate')->willReturn('/home');

        $container = $this->createMock(ContainerInterface::class);
        $container->method('has')->willReturnMap([
            ['twig', true],
            ['request_stack', true],
            ['router', true],
        ]);
        $container->method('get')->willReturnMap([
            ['twig', $this->createMock(\Twig\Environment::class)],
            ['request_stack', $requestStack],
            ['router', $router],
        ]);

        $controller = new AuthController();
        $controller->setContainer($container);

        $response = $controller->verify($request, $entityManager, $tokenStorage);

        $this->assertSame(Response::HTTP_SEE_OTHER, $response->getStatusCode());
        $this->assertSame('/home', $response->headers->get('Location'));
        $this->assertTrue($user->isVerified());
    }
}
