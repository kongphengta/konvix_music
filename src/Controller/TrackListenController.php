<?php

namespace App\Controller;

use App\Entity\Track;
use App\Entity\TrackListen;
use App\Entity\User;
use App\Repository\TrackListenRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class TrackListenController extends AbstractController
{
    #[Route('/tracks/{id}/listens', name: 'app_track_listen', methods: ['POST'])]
    public function record(
        Track $track,
        Request $request,
        EntityManagerInterface $entityManager,
        TrackListenRepository $trackListenRepository,
    ): JsonResponse {
        if (!$this->isCsrfTokenValid('record_track_listen', (string) $request->headers->get('X-CSRF-Token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $session = $request->getSession();
        $sessionHash = hash('sha256', $session->getId());
        $today = new \DateTimeImmutable('today');

        if ($trackListenRepository->findOneBy([
            'track' => $track,
            'sessionHash' => $sessionHash,
            'listenedOn' => $today,
        ])) {
            return $this->json([
                'recorded' => false,
                'listenCount' => $track->getListenCount(),
                'label' => $track->getListenCountLabel(),
            ]);
        }

        $listen = (new TrackListen())
            ->setTrack($track)
            ->setSessionHash($sessionHash);

        $listener = $this->getUser();
        if ($listener instanceof User) {
            $listen->setListener($listener);
        }

        $track->incrementListenCount();
        $entityManager->persist($listen);

        try {
            $entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            $track->decrementListenCount();

            return $this->json([
                'recorded' => false,
                'listenCount' => $track->getListenCount(),
                'label' => $track->getListenCountLabel(),
            ]);
        }

        return $this->json([
            'recorded' => true,
            'listenCount' => $track->getListenCount(),
            'label' => $track->getListenCountLabel(),
        ], Response::HTTP_CREATED);
    }
}
