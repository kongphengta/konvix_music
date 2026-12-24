<?php

declare(strict_types=1);

namespace App\Validator;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

final class NoProfanityValidator extends ConstraintValidator
{
    private const BLOCKED_TERMS = [
        'abruti', 'batard', 'batarde', 'bordel', 'bouseux', 'connard', 'connasse', 'con',
        'debile', 'encule', 'enculer', 'fdp', 'foutre', 'merde', 'nique', 'niquer',
        'petasse', 'pute', 'putain', 'salaud', 'saloperie', 'salope', 'ta gueule',
        'asshole', 'bastard', 'bitch', 'bullshit', 'dickhead', 'dumbass', 'fuck', 'fucker',
        'moron', 'shit', 'stupid',
    ];

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof NoProfanity) {
            throw new UnexpectedTypeException($constraint, NoProfanity::class);
        }

        if (!is_string($value) || $value === '') {
            return;
        }

        $normalized = self::normalize($value);
        foreach (self::BLOCKED_TERMS as $term) {
            if (preg_match(self::termPattern(self::normalize($term)), $normalized) === 1) {
                $this->context->buildViolation($constraint->message)
                    ->setCode(NoProfanity::class)
                    ->addViolation();

                return;
            }
        }
    }

    private static function normalize(string $value): string
    {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        $normalized = strtolower($ascii !== false ? $ascii : $value);
        $normalized = strtr($normalized, [
            '@' => 'a',
            '$' => 's',
            '0' => 'o',
            '1' => 'i',
            '3' => 'e',
            '4' => 'a',
            '5' => 's',
            '7' => 't',
        ]);
        $normalized = preg_replace('/(.)\1{2,}/u', '$1', $normalized) ?? $normalized;

        return $normalized;
    }

    private static function termPattern(string $term): string
    {
        $characters = preg_split('//u', $term, -1, PREG_SPLIT_NO_EMPTY);
        if ($characters === false) {
            return '/(?!)$/';
        }

        $parts = [];
        foreach ($characters as $character) {
            $parts[] = preg_quote($character, '/')
                . ($character === ' ' ? '+' : '[\W_]*');
        }

        return '/(?<![a-z0-9])' . implode('', $parts) . '(?![a-z0-9])/i';
    }
}
