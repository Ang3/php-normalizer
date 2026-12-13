<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Exception;

/**
 * A value which cannot be normalized.
 *
 * It carries a stable code (e.g. "invalid_email"), the normalizer which rejected the value and structured details: the
 * "reason" when the code has several causes, the "expected" value... so that a consumer can report or translate it.
 */
class NormalizationException extends \RuntimeException implements ExceptionInterface
{
    public const DEFAULT_CODE = 'invalid_value';

    /**
     * @param array<string, scalar|null> $details
     */
    public function __construct(
        string $message,
        private readonly mixed $value = null,
        private readonly string $errorCode = self::DEFAULT_CODE,
        /** @var class-string|null */
        private readonly ?string $normalizer = null,
        private readonly array $details = [],
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, previous: $previous);
    }

    /**
     * The rejected value.
     */
    public function value(): mixed
    {
        return $this->value;
    }

    /**
     * Stable code of the error, e.g. "invalid_email".
     */
    public function errorCode(): string
    {
        return $this->errorCode;
    }

    /**
     * Class of the normalizer which rejected the value.
     *
     * @return class-string|null
     */
    public function normalizer(): ?string
    {
        return $this->normalizer;
    }

    /**
     * @return array<string, scalar|null>
     */
    public function details(): array
    {
        return $this->details;
    }

    /**
     * The "reason" detail, when the code has several causes.
     */
    public function reason(): ?string
    {
        $reason = $this->details['reason'] ?? null;

        return null === $reason ? null : (string) $reason;
    }
}
