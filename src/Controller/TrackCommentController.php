<?php

namespace App\Controller;

use App\Dto\TrackCommentInput;
use App\Entity\Track;
use App\Entity\TrackComment;
use App\Entity\User;
use App\Repository\TrackCommentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class TrackCommentController extends AbstractController
{
    #[Route('/tracks/{id}/comments', name: 'app_track_comments', methods: ['GET'])]
    public function list(Track $track, TrackCommentRepository $commentRepository): JsonResponse
    {
        $comments = $commentRepository->findLatestForTrack($track);

        return new JsonResponse([
            'trackId' => $track->getId(),
            'total' => $commentRepository->count(['track' => $track]),
            'comments' => array_map($this->normalizeComment(...), $comments),
        ]);
    }

    #[Route('/tracks/{id}/comments', name: 'app_track_comment_create', methods: ['POST'])]
    #[IsGranted('ROLE_LISTENER')]
    public function create(
        Track $track,
        #[MapRequestPayload] TrackCommentInput $input,
        Request $request,
        EntityManagerInterface $entityManager,
        TrackCommentRepository $commentRepository,
    ): JsonResponse {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        if (!$this->isCsrfTokenValid('comment_track_' . $track->getId(), (string) $request->headers->get('X-CSRF-Token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $comment = (new TrackComment())
            ->setTrack($track)
            ->setAuthor($user)
            ->setContent($input->content);

        $entityManager->persist($comment);
        $entityManager->flush();

        return new JsonResponse([
            'trackId' => $track->getId(),
            'total' => $commentRepository->count(['track' => $track]),
            'comment' => $this->normalizeComment($comment),
        ], Response::HTTP_CREATED);
    }

    /**
     * @return array{id: ?int, content: string, author: string, createdAt: string}
     */
    private function normalizeComment(TrackComment $comment): array
    {
        $author = $comment->getAuthor();
        $authorName = trim(sprintf('%s %s', $author?->getFirstName() ?? '', $author?->getLastName() ?? ''));
        if ($authorName === '') {
            $authorName = $author?->getUsername() ?? 'Listener';
        }

        return [
            'id' => $comment->getId(),
            'content' => $comment->getContent(),
            'author' => $authorName,
            'createdAt' => $comment->getCreatedAt()->format(\DateTimeInterface::ATOM),
        ];
    }
}
