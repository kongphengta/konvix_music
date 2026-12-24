<?php

namespace App\Controller;

use App\Entity\ArtistSubscription;
use App\Entity\User;
use App\Repository\ArtistSubscriptionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_LISTENER')]
final class ArtistSubscriptionController extends AbstractController
{
    #[Route('/artists/{id}/subscription', name: 'app_artist_subscription_toggle', methods: ['POST'])]
    public function toggle(
        User $artist,
        Request $request,
        EntityManagerInterface $entityManager,
        ArtistSubscriptionRepository $subscriptionRepository,
    ): Response {
        $listener = $this->getUser();
        if (!$listener instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        if (!in_array('ROLE_ARTIST', $artist->getRoles(), true)) {
            throw $this->createNotFoundException('Cet artiste est introuvable.');
        }

        if (!$this->isCsrfTokenValid('subscribe_artist_' . $artist->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $subscription = $subscriptionRepository->findForListenerAndArtist($listener, $artist);
        if ($subscription instanceof ArtistSubscription) {
            $listener->removeArtistSubscription($subscription);
            $entityManager->remove($subscription);
            $subscribed = false;
            $message = 'Vous ne suivez plus cet artiste.';
        } else {
            $subscription = (new ArtistSubscription())
                ->setListener($listener)
                ->setArtist($artist);
            $listener->addArtistSubscription($subscription);
            $entityManager->persist($subscription);
            $subscribed = true;
            $message = 'Vous êtes maintenant abonné à cet artiste.';
        }

        $entityManager->flush();

        if ($request->isXmlHttpRequest()) {
            return new JsonResponse([
                'artistId' => $artist->getId(),
                'subscribed' => $subscribed,
                'subscriberCount' => $subscriptionRepository->count(['artist' => $artist]),
            ]);
        }

        $this->addFlash('success', $message);

        return $this->redirect($this->resolveReturnUrl($request));
    }

    private function resolveReturnUrl(Request $request): string
    {
        $returnTo = $request->request->getString('return_to', '/');

        if (!str_starts_with($returnTo, '/') || str_starts_with($returnTo, '//')) {
            return '/';
        }

        return $returnTo;
    }
}
