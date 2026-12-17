<?php

namespace App\Controller;

use App\Entity\ArtistProfile;
use App\Entity\Track;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ArtistTrackController extends AbstractController
{
    private function findOwnedTrack(EntityManagerInterface $entityManager, User $user, int $trackId): ?Track
    {
        $track = $entityManager->getRepository(Track::class)->find($trackId);

        if (!$track || $track->getArtist() !== $user) {
            return null;
        }

        return $track;
    }

    private function deleteUploadedFile(?string $fileName, string $directory): void
    {
        if (null === $fileName || '' === trim($fileName)) {
            return;
        }

        $path = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . $fileName;

        if (is_file($path)) {
            unlink($path);
        }
    }

    private function detectRejectedUpload(Request $request): ?string
    {
        $contentType = strtolower((string) $request->headers->get('Content-Type', ''));
        if (!str_contains($contentType, 'multipart/form-data')) {
            return null;
        }

        $token = (string) $request->request->get('_token', '');
        if ('' !== $token) {
            return null;
        }

        $contentLength = $request->headers->get('Content-Length');
        $size = null !== $contentLength ? filter_var($contentLength, FILTER_VALIDATE_INT) : false;

        if (false !== $size && $size > 80 * 1024 * 1024) {
            return 'Le fichier envoyé est trop volumineux pour le serveur. Vérifiez la taille du fichier (80 Mo max pour l’audio, 8 Mo max pour la pochette).';
        }

        return 'La requête a été rejetée par le serveur avant validation du formulaire. Vérifiez la taille du fichier (80 Mo max pour l’audio, 8 Mo max pour la pochette).';
    }

    private function getAllowedTrackGenres(): array
    {
        return [
            'Afrobeat',
            'Blues',
            'Classique',
            'Country',
            'Country Rock',
            'Country Honky Tonk',
            'Country Boogie',
            'Country Modern',
            'Dance',
            'Electro',
            'Funk',
            'Gospel',
            'Hip-Hop',
            'House',
            'Indie',
            'Jazz',
            'K-Pop',
            'Latin',
            'Metal',
            'Pop',
            'R&B',
            'Reggae',
            'Rock',
            'Soul',
            'Techno',
            'World',
            'Autre',
        ];
    }

    private function getAllowedTrackLanguages(): array
    {
        return [
            'French',
            'English',
            'Spanish',
            'German',
            'Portuguese',
            'Italian',
            'Arabic',
            'Thai',
            'Japanese',
            'Laotian',
            'Korean',
            'Cambodian',
            'Vietnamese',
            'Russian',
            'Chinese',
            'Hindi',
            'Other',
        ];
    }

    private function getAllowedTrackPlaylists(): array
    {
        return ['Featured', 'New Releases', 'Daily Mix', 'Deep Cuts', 'Chill', 'Night Drive', 'Workout', 'Underground', 'Acoustic', 'Global', 'Fresh Finds'];
    }

    #[Route('/artist/{slug}', name: 'app_artist_public', methods: ['GET'], requirements: ['slug' => '^(?!(?:dashboard|profile|tracks)$)[a-z0-9-]+$'])]
    public function publicProfile(string $slug, EntityManagerInterface $entityManager): Response
    {
        $profile = $entityManager->getRepository(ArtistProfile::class)->findOneBy(['slug' => strtolower(trim($slug))]);

        if (!$profile) {
            throw $this->createNotFoundException('This artist is not found.');
        }

        $tracks = $entityManager->getRepository(Track::class)->findBy(['artist' => $profile->getUser()], ['createdAt' => 'DESC']);

        return $this->render('artist/public_profile.html.twig', [
            'profile' => $profile,
            'tracks' => $tracks,
        ]);
    }

    #[Route('/artist/{slug}/playlists', name: 'app_artist_public_playlists', methods: ['GET'], requirements: ['slug' => '^(?!(?:dashboard|profile|tracks)$)[a-z0-9-]+$'])]
    public function publicPlaylists(string $slug, Request $request, EntityManagerInterface $entityManager): Response
    {
        $profile = $entityManager->getRepository(ArtistProfile::class)->findOneBy(['slug' => strtolower(trim($slug))]);

        if (!$profile) {
            throw $this->createNotFoundException('This artist is not found.');
        }

        $page = max(1, (int) $request->query->get('page', 1));
        $pageSize = 12;
        $trackRepository = $entityManager->getRepository(Track::class);
        $totalTracks = $trackRepository->count(['artist' => $profile->getUser()]);
        $totalPages = $totalTracks > 0 ? (int) ceil($totalTracks / $pageSize) : 1;
        $page = min($page, $totalPages);

        $tracks = $trackRepository->findBy(
            ['artist' => $profile->getUser()],
            ['createdAt' => 'DESC'],
            $pageSize,
            ($page - 1) * $pageSize
        );

        return $this->render('artist/public_playlists.html.twig', [
            'profile' => $profile,
            'tracks' => $tracks,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalTracks' => $totalTracks,
        ]);
    }

    #[Route('/artist/tracks', name: 'app_artist_tracks', methods: ['GET'])]
    public function index(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login', [], Response::HTTP_SEE_OTHER);
        }

        if (!$user->isVerified()) {
            $this->addFlash('error', 'Veuillez vérifier votre compte avant d’ajouter un morceau.');

            return $this->redirectToRoute('app_verify', ['email' => $user->getEmail()], Response::HTTP_SEE_OTHER);
        }

        $page = max(1, (int) $request->query->get('page', 1));
        $pageSize = 12;
        $offset = ($page - 1) * $pageSize;

        $trackRepository = $entityManager->getRepository(Track::class);
        $totalTracks = $trackRepository->count(['artist' => $user]);
        $totalPages = $totalTracks > 0 ? (int) ceil($totalTracks / $pageSize) : 1;
        $page = min($page, $totalPages);

        $tracks = $trackRepository->findBy(['artist' => $user], ['createdAt' => 'DESC'], $pageSize, ($page - 1) * $pageSize);

        return $this->render('artist/tracks.html.twig', [
            'tracks' => $tracks,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalTracks' => $totalTracks,
            'pageSize' => $pageSize,
        ]);
    }

    #[Route('/artist/tracks/{id}/edit', name: 'app_artist_tracks_edit', methods: ['GET', 'POST'], defaults: ['_profiler_collect' => false])]
    public function edit(Request $request, EntityManagerInterface $entityManager, int $id): Response
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login', [], Response::HTTP_SEE_OTHER);
        }

        $track = $this->findOwnedTrack($entityManager, $user, $id);

        if (!$track) {
            throw $this->createNotFoundException('Ce morceau est introuvable.');
        }

        $errors = [];
        $formData = [
            'title' => $track->getTitle() ?? '',
            'genre' => $track->getGenre() ?? '',
            'playlist' => $track->getPlaylist() ?? '',
            'description' => $track->getDescription() ?? '',
            'language' => $track->getLanguage() ?? '',
            'duration' => $track->getDurationLabel(),
        ];

        if ($request->isMethod('POST')) {
            $uploadIssue = $this->detectRejectedUpload($request);
            if (null !== $uploadIssue) {
                $this->addFlash('error', $uploadIssue);

                return $this->redirectToRoute('app_artist_tracks', [], Response::HTTP_SEE_OTHER);
            }

            $token = (string) $request->request->get('_token', '');
            if (!$this->isCsrfTokenValid('edit_track_' . $track->getId(), $token)) {
                $this->addFlash('error', 'La session a expiré. Merci de réessayer.');

                return $this->redirectToRoute('app_artist_tracks', [], Response::HTTP_SEE_OTHER);
            }

            $formData['title'] = trim((string) $request->request->get('title', ''));
            $formData['genre'] = trim((string) $request->request->get('genre', ''));
            $formData['playlist'] = trim((string) $request->request->get('playlist', ''));
            $formData['description'] = trim((string) $request->request->get('description', ''));
            $formData['language'] = trim((string) $request->request->get('language', ''));
            $formData['duration'] = trim((string) $request->request->get('duration', ''));
            $audioFile = $request->files->get('audioFile');
            $coverImage = $request->files->get('coverImage');

            if ('' === $formData['title']) {
                $errors[] = 'Le titre du morceau est obligatoire.';
            }

            if ('' !== $formData['genre'] && !in_array($formData['genre'], $this->getAllowedTrackGenres(), true)) {
                $errors[] = 'Le genre sélectionné n’est pas valide.';
            }

            if ('' !== $formData['playlist'] && mb_strlen($formData['playlist']) > 80) {
                $errors[] = 'Le nom de la playlist ne doit pas dépasser 80 caractères.';
            }

            if ('' !== $formData['language'] && !in_array($formData['language'], $this->getAllowedTrackLanguages(), true)) {
                $errors[] = 'La langue sélectionnée n’est pas valide.';
            }

            if (mb_strlen($formData['description']) > 1500) {
                $errors[] = 'La description ne doit pas dépasser 1500 caractères.';
            }

            if ($audioFile && !$audioFile->isValid()) {
                $errors[] = sprintf('Le fichier audio n’a pas pu être téléversé: %s', $audioFile->getErrorMessage());
            } elseif ($audioFile) {
                $allowedAudioTypes = ['audio/mpeg', 'audio/mp3', 'audio/wav', 'audio/x-wav', 'audio/aac', 'audio/ogg'];
                $allowedAudioExtensions = ['mp3', 'wav', 'aac', 'ogg'];
                $extension = strtolower(pathinfo($audioFile->getClientOriginalName(), PATHINFO_EXTENSION));

                if (!in_array($audioFile->getMimeType(), $allowedAudioTypes, true) && !in_array($extension, $allowedAudioExtensions, true)) {
                    $errors[] = 'Le fichier audio doit être un MP3, WAV, AAC ou OGG.';
                }

                if ($audioFile->getSize() > 80 * 1024 * 1024) {
                    $errors[] = 'Le fichier audio ne doit pas dépasser 80 Mo.';
                }
            } elseif (!$track->getAudioFileName()) {
                $errors[] = 'Le fichier audio est obligatoire.';
            }

            if ($coverImage && !$coverImage->isValid()) {
                $errors[] = sprintf('La pochette n’a pas pu être téléversée: %s', $coverImage->getErrorMessage());
            } elseif ($coverImage) {
                $allowedImageMimeTypes = ['image/jpeg', 'image/png', 'image/webp'];
                $allowedImageExtensions = ['jpg', 'jpeg', 'png', 'webp'];
                $extension = strtolower(pathinfo($coverImage->getClientOriginalName(), PATHINFO_EXTENSION));

                if (!in_array($coverImage->getMimeType(), $allowedImageMimeTypes, true) && !in_array($extension, $allowedImageExtensions, true)) {
                    $errors[] = 'La pochette doit être une image JPG, PNG ou WebP.';
                }

                if ($coverImage->getSize() > 8 * 1024 * 1024) {
                    $errors[] = 'La pochette ne doit pas dépasser 8 Mo.';
                }
            }

            if ([] === $errors) {
                $track->setTitle($formData['title']);
                $track->setGenre('' === $formData['genre'] ? null : $formData['genre']);
                $track->setPlaylist('' === $formData['playlist'] ? null : $formData['playlist']);
                $track->setDescription('' === $formData['description'] ? null : $formData['description']);
                $track->setLanguage('' === $formData['language'] ? null : $formData['language']);
                if ('' !== $formData['duration']) {
                    $parts = array_map('intval', preg_split('/[:]/', $formData['duration']));
                    $seconds = 0;
                    if (count($parts) === 2) {
                        $seconds = ($parts[0] * 60) + $parts[1];
                    } elseif (count($parts) === 1) {
                        $seconds = $parts[0];
                    }
                    $track->setDuration(max(0, $seconds));
                }

                if ($audioFile) {
                    $this->deleteUploadedFile($track->getAudioFileName(), __DIR__ . '/../../public/uploads/tracks/audio');
                    $track->setAudioFile($audioFile);
                }

                if ($coverImage) {
                    $this->deleteUploadedFile($track->getCoverImageName(), __DIR__ . '/../../public/uploads/tracks/covers');
                    $track->setCoverImage($coverImage);
                }

                $entityManager->flush();

                $this->addFlash('success', 'Le morceau a bien été modifié.');

                return $this->redirectToRoute('app_artist_tracks', [], Response::HTTP_SEE_OTHER);
            }

            $this->addFlash('error', 'Le morceau n’a pas pu être modifié. Merci de corriger les erreurs ci-dessous.');
        }

        return $this->render('artist/track_form.html.twig', [
            'errors' => $errors,
            'formData' => $formData,
            'track' => $track,
            'isEdit' => true,
        ]);
    }

    #[Route('/artist/tracks/new', name: 'app_artist_tracks_new', methods: ['GET', 'POST'], defaults: ['_profiler_collect' => false])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login', [], Response::HTTP_SEE_OTHER);
        }

        if (!$user->isVerified()) {
            $this->addFlash('error', 'Veuillez vérifier votre compte avant d’ajouter un morceau.');

            return $this->redirectToRoute('app_verify', ['email' => $user->getEmail()], Response::HTTP_SEE_OTHER);
        }

        if (!$user->getArtistProfile()) {
            $this->addFlash('info', 'Complétez d’abord votre profil artiste.');

            return $this->redirectToRoute('app_artist_profile', [], Response::HTTP_SEE_OTHER);
        }

        $errors = [];
        $formData = [
            'title' => '',
            'genre' => '',
            'playlist' => '',
            'description' => '',
            'language' => '',
            'duration' => '',
        ];

        if ($request->isMethod('POST')) {
            $uploadIssue = $this->detectRejectedUpload($request);
            if (null !== $uploadIssue) {
                $this->addFlash('error', $uploadIssue);

                return $this->redirectToRoute('app_artist_tracks', [], Response::HTTP_SEE_OTHER);
            }

            $token = (string) $request->request->get('_token', '');
            if (!$this->isCsrfTokenValid('create_track', $token)) {
                $this->addFlash('error', 'La session a expiré. Merci de réessayer.');

                return $this->redirectToRoute('app_artist_tracks', [], Response::HTTP_SEE_OTHER);
            }

            $formData['title'] = trim((string) $request->request->get('title', ''));
            $formData['genre'] = trim((string) $request->request->get('genre', ''));
            $formData['playlist'] = trim((string) $request->request->get('playlist', ''));
            $formData['description'] = trim((string) $request->request->get('description', ''));
            $formData['language'] = trim((string) $request->request->get('language', ''));
            $formData['duration'] = trim((string) $request->request->get('duration', ''));
            $audioFile = $request->files->get('audioFile');
            $coverImage = $request->files->get('coverImage');

            if ('' === $formData['title']) {
                $errors[] = 'Le titre du morceau est obligatoire.';
            }

            if ('' !== $formData['genre'] && !in_array($formData['genre'], $this->getAllowedTrackGenres(), true)) {
                $errors[] = 'Le genre sélectionné n’est pas valide.';
            }

            if ('' !== $formData['playlist'] && mb_strlen($formData['playlist']) > 80) {
                $errors[] = 'Le nom de la playlist ne doit pas dépasser 80 caractères.';
            }

            if ('' !== $formData['language'] && !in_array($formData['language'], $this->getAllowedTrackLanguages(), true)) {
                $errors[] = 'La langue sélectionnée n’est pas valide.';
            }

            if (mb_strlen($formData['description']) > 1500) {
                $errors[] = 'La description ne doit pas dépasser 1500 caractères.';
            }

            if (!$audioFile) {
                $contentLength = $request->headers->get('Content-Length');
                $size = null !== $contentLength ? filter_var($contentLength, FILTER_VALIDATE_INT) : false;

                if (false !== $size && $size > 80 * 1024 * 1024) {
                    $errors[] = 'Le fichier audio n’a pas été reçu par le serveur. Vérifiez qu’il ne dépasse pas la limite de téléchargement autorisée (80 Mo max).';
                } else {
                    $errors[] = 'Le fichier audio est obligatoire.';
                }
            } elseif (!$audioFile->isValid()) {
                $errors[] = sprintf('Le fichier audio n’a pas pu être téléversé: %s', $audioFile->getErrorMessage());
            } else {
                $allowedAudioTypes = ['audio/mpeg', 'audio/mp3', 'audio/wav', 'audio/x-wav', 'audio/aac', 'audio/ogg'];
                $allowedAudioExtensions = ['mp3', 'wav', 'aac', 'ogg'];
                $extension = strtolower(pathinfo($audioFile->getClientOriginalName(), PATHINFO_EXTENSION));

                if (!in_array($audioFile->getMimeType(), $allowedAudioTypes, true) && !in_array($extension, $allowedAudioExtensions, true)) {
                    $errors[] = 'Le fichier audio doit être un MP3, WAV, AAC ou OGG.';
                }

                if ($audioFile->getSize() > 80 * 1024 * 1024) {
                    $errors[] = 'Le fichier audio ne doit pas dépasser 80 Mo.';
                }
            }

            if ($coverImage && !$coverImage->isValid()) {
                $errors[] = sprintf('La pochette n’a pas pu être téléversée: %s', $coverImage->getErrorMessage());
            } elseif ($coverImage) {
                $allowedImageMimeTypes = ['image/jpeg', 'image/png', 'image/webp'];
                $allowedImageExtensions = ['jpg', 'jpeg', 'png', 'webp'];
                $extension = strtolower(pathinfo($coverImage->getClientOriginalName(), PATHINFO_EXTENSION));

                if (!in_array($coverImage->getMimeType(), $allowedImageMimeTypes, true) && !in_array($extension, $allowedImageExtensions, true)) {
                    $errors[] = 'La pochette doit être une image JPG, PNG ou WebP.';
                }

                if ($coverImage->getSize() > 8 * 1024 * 1024) {
                    $errors[] = 'La pochette ne doit pas dépasser 8 Mo.';
                }
            }

            if ([] === $errors) {
                $track = new Track();
                $track->setArtist($user);
                $track->setTitle($formData['title']);
                $track->setGenre('' === $formData['genre'] ? null : $formData['genre']);
                $track->setPlaylist('' === $formData['playlist'] ? null : $formData['playlist']);
                $track->setDescription('' === $formData['description'] ? null : $formData['description']);
                $track->setLanguage('' === $formData['language'] ? null : $formData['language']);
                if ('' !== $formData['duration']) {
                    $parts = array_map('intval', preg_split('/[:]/', $formData['duration']));
                    $seconds = 0;
                    if (count($parts) === 2) {
                        $seconds = ($parts[0] * 60) + $parts[1];
                    } elseif (count($parts) === 1) {
                        $seconds = $parts[0];
                    }
                    $track->setDuration(max(0, $seconds));
                }

                if ($audioFile) {
                    $track->setAudioFile($audioFile);
                }

                if ($coverImage) {
                    $track->setCoverImage($coverImage);
                }

                $entityManager->persist($track);
                $entityManager->flush();

                $this->addFlash('success', 'Le morceau a bien été ajouté.');

                return $this->redirectToRoute('app_artist_tracks', [], Response::HTTP_SEE_OTHER);
            }

            $this->addFlash('error', 'Le morceau n’a pas pu être enregistré. Merci de corriger les erreurs ci-dessous.');
        }

        return $this->render('artist/track_form.html.twig', [
            'errors' => $errors,
            'formData' => $formData,
            'isEdit' => false,
        ]);
    }

    #[Route('/artist/tracks/{id}/delete', name: 'app_artist_tracks_delete', methods: ['POST'])]
    public function delete(Request $request, EntityManagerInterface $entityManager, int $id): Response
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login', [], Response::HTTP_SEE_OTHER);
        }

        $track = $this->findOwnedTrack($entityManager, $user, $id);

        if (!$track) {
            throw $this->createNotFoundException('Ce morceau est introuvable.');
        }

        $token = (string) $request->request->get('_token', '');

        if (!$this->isCsrfTokenValid('delete_track_' . $track->getId(), $token)) {
            $this->addFlash('error', 'La session a expiré. Merci de réessayer.');

            return $this->redirectToRoute('app_artist_tracks', [], Response::HTTP_SEE_OTHER);
        }

        $this->deleteUploadedFile($track->getAudioFileName(), __DIR__ . '/../../public/uploads/tracks/audio');
        $this->deleteUploadedFile($track->getCoverImageName(), __DIR__ . '/../../public/uploads/tracks/covers');

        $entityManager->remove($track);
        $entityManager->flush();

        $this->addFlash('success', 'Le morceau a bien été supprimé.');

        return $this->redirectToRoute('app_artist_tracks', [], Response::HTTP_SEE_OTHER);
    }
}
