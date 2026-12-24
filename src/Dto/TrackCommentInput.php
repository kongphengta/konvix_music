<?php

declare(strict_types=1);

namespace App\Dto;

use App\Validator\NoProfanity;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class TrackCommentInput
{
    public function __construct(
        #[Assert\NotBlank(message: 'Le commentaire ne peut pas être vide.')]
        #[NoProfanity]
        #[Assert\Length(
            min: 2,
            max: 500,
            minMessage: 'Le commentaire doit contenir au moins {{ limit }} caractères.',
            maxMessage: 'Le commentaire ne peut pas dépasser {{ limit }} caractères.',
        )]
        public string $content,
    ) {
    }
}
