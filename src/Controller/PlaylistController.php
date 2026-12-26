<?php

namespace App\Controller;

use App\Entity\Playlist;
use App\Entity\PlaylistItem;
use App\Entity\Track;
use App\Entity\User;
use App\Repository\PlaylistItemRepository;
use App\Repository\PlaylistRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class PlaylistController extends AbstractController
{
    #[Route('/listener/playlists', name: 'app_listener_playlists', methods: ['GET'])]
    #[IsGranted('ROLE_LISTENER')]
    public function index(PlaylistRepository $playlistRepository): Response
    {
        $user = $this->requireUser();

        return $this->render('playlist/index.html.twig', [
            'playlists' => $playlistRepository->findForOwner($user),
        ]);
    }

    #[Route('/listener/playlists', name: 'app_playlist_create', methods: ['POST'])]
    #[IsGranted('ROLE_LISTENER')]
    public function create(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->requireUser();
        $this->validateCsrf($request, 'create_playlist');
        $name = trim($request->request->getString('name'));
        if ($name === '' || mb_strlen($name) > 120) {
            $this->addFlash('error', 'The playlist name must contain between 1 and 120 characters.');

            return $this->redirectToRoute('app_listener_playlists');
        }

        $playlist = (new Playlist())
            ->setName($name)
            ->setDescription($request->request->getString('description'))
            ->setIsPublic($request->request->getBoolean('is_public'));
        $user->addPlaylist($playlist);
        $entityManager->persist($playlist);
        $entityManager->flush();

        $this->addFlash('success', 'Your playlist has been created.');

        return $this->redirectToRoute('app_playlist_manage', ['id' => $playlist->getId()]);
    }

    #[Route('/listener/playlists/{id}', name: 'app_playlist_manage', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_LISTENER')]
    public function manage(Playlist $playlist, EntityManagerInterface $entityManager): Response
    {
        $user = $this->requireUser();
        $this->denyUnlessOwner($playlist, $user);

        return $this->render('playlist/manage.html.twig', [
            'playlist' => $playlist,
            'tracks' => $entityManager->getRepository(Track::class)->findBy([], ['title' => 'ASC'], 100),
            'selectedTrackIds' => array_map(
                static fn (PlaylistItem $item) => $item->getTrack()?->getId(),
                $playlist->getItems()->toArray(),
            ),
        ]);
    }

    #[Route('/listener/playlists/{id}/update', name: 'app_playlist_update', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_LISTENER')]
    public function update(Playlist $playlist, Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->requireUser();
        $this->denyUnlessOwner($playlist, $user);
        $this->validateCsrf($request, 'update_playlist_' . $playlist->getId());

        $name = trim($request->request->getString('name'));
        if ($name === '' || mb_strlen($name) > 120) {
            $this->addFlash('error', 'The playlist name must contain between 1 and 120 characters.');

            return $this->redirectToRoute('app_playlist_manage', ['id' => $playlist->getId()]);
        }

        $playlist
            ->setName($name)
            ->setDescription($request->request->getString('description'))
            ->setIsPublic($request->request->getBoolean('is_public'))
            ->touch();
        $entityManager->flush();

        $this->addFlash('success', 'Playlist updated.');

        return $this->redirectToRoute('app_playlist_manage', ['id' => $playlist->getId()]);
    }

    #[Route('/listener/playlists/{id}/delete', name: 'app_playlist_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_LISTENER')]
    public function delete(Playlist $playlist, Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->requireUser();
        $this->denyUnlessOwner($playlist, $user);
        $this->validateCsrf($request, 'delete_playlist_' . $playlist->getId());

        $entityManager->remove($playlist);
        $entityManager->flush();
        $this->addFlash('success', 'Playlist deleted.');

        return $this->redirectToRoute('app_listener_playlists');
    }

    #[Route('/listener/playlists/{playlistId}/tracks/{trackId}', name: 'app_playlist_track_toggle', methods: ['POST'], requirements: ['playlistId' => '\d+', 'trackId' => '\d+'])]
    #[IsGranted('ROLE_LISTENER')]
    public function toggleTrack(
        int $playlistId,
        int $trackId,
        Request $request,
        EntityManagerInterface $entityManager,
        PlaylistRepository $playlistRepository,
        PlaylistItemRepository $itemRepository,
    ): Response {
        $user = $this->requireUser();
        $playlist = $playlistRepository->find($playlistId);
        $track = $entityManager->getRepository(Track::class)->find($trackId);
        if (!$playlist instanceof Playlist || !$track instanceof Track) {
            throw $this->createNotFoundException();
        }
        $this->denyUnlessOwner($playlist, $user);
        $this->validateCsrf($request, 'playlist_track_' . $playlist->getId() . '_' . $track->getId());

        $item = $itemRepository->findOneBy(['playlist' => $playlist, 'track' => $track]);
        if ($item instanceof PlaylistItem) {
            $playlist->removeItem($item);
            $entityManager->remove($item);
            $present = false;
        } else {
            $item = (new PlaylistItem())
                ->setPlaylist($playlist)
                ->setTrack($track);
            $playlist->addItem($item);
            $entityManager->persist($item);
            $present = true;
        }
        $entityManager->flush();

        if ($request->isXmlHttpRequest()) {
            return new JsonResponse([
                'playlistId' => $playlist->getId(),
                'trackId' => $track->getId(),
                'present' => $present,
                'itemCount' => $playlist->getItems()->count(),
            ]);
        }

        return $this->redirectToRoute('app_playlist_manage', ['id' => $playlist->getId()]);
    }

    #[Route('/playlists/{slug}', name: 'app_playlist_public', methods: ['GET'])]
    public function public(Playlist $playlist): Response
    {
        $user = $this->getUser();
        if (!$playlist->isPublic() && (!$user instanceof User || $playlist->getOwner() !== $user)) {
            throw $this->createNotFoundException();
        }

        return $this->render('playlist/public.html.twig', [
            'playlist' => $playlist,
        ]);
    }

    private function requireUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }

    private function denyUnlessOwner(Playlist $playlist, User $user): void
    {
        if ($playlist->getOwner() !== $user) {
            throw $this->createNotFoundException();
        }
    }

    private function validateCsrf(Request $request, string $id): void
    {
        if (!$this->isCsrfTokenValid($id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }
}
