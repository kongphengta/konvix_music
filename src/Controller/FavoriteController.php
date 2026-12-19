<?php

namespace App\Controller;

use App\Entity\Favorite;
use App\Entity\Track;
use App\Entity\User;
use App\Repository\FavoriteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class FavoriteController extends AbstractController
{
    #[Route('/favorites/{id}/toggle', name: 'app_favorite_toggle', methods: ['POST'])]
    public function toggle(
        Track $track,
        Request $request,
        EntityManagerInterface $entityManager,
        FavoriteRepository $favoriteRepository,
    ): RedirectResponse {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        if (!$this->isCsrfTokenValid('favorite_track_' . $track->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $favorite = $favoriteRepository->findOneBy([
            'user' => $user,
            'track' => $track,
        ]);

        if ($favorite instanceof Favorite) {
            $user->removeFavorite($favorite);
            $track->removeFavorite($favorite);
            $entityManager->remove($favorite);
            $this->addFlash('success', 'Le morceau a été retiré de vos favoris.');
        } else {
            $favorite = (new Favorite())
                ->setUser($user)
                ->setTrack($track);

            $user->addFavorite($favorite);
            $track->addFavorite($favorite);
            $entityManager->persist($favorite);
            $this->addFlash('success', 'Le morceau a été ajouté à vos favoris.');
        }

        $entityManager->flush();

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
