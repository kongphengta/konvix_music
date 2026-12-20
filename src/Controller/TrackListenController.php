<?php

namespace App\Controller;

use App\Entity\Track;
use App\Entity\TrackListen;
use App\Entity\User;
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
    ): JsonResponse {
        if (!$this->isCsrfTokenValid('record_track_listen', (string) $request->headers->get('X-CSRF-Token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $session = $request->getSession();
        $sessionHash = hash('sha256', $session->getId());

        $listen = (new TrackListen())
            ->setTrack($track)
            ->setSessionHash($sessionHash);

        $listener = $this->getUser();
        if ($listener instanceof User) {
            $listen->setListener($listener);
        }

        $entityManager->wrapInTransaction(static function (EntityManagerInterface $entityManager) use ($track, $listen): void {
            $entityManager->persist($listen);
            $entityManager->createQuery('UPDATE App\Entity\Track t SET t.listenCount = t.listenCount + 1 WHERE t = :track')
                ->setParameter('track', $track)
                ->execute();
            $entityManager->refresh($track);
        });

        return $this->json([
            'recorded' => true,
            'listenCount' => $track->getListenCount(),
            'label' => $track->getListenCountLabel(),
        ], Response::HTTP_CREATED);
    }
}
