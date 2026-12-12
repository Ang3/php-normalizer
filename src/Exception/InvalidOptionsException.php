<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Exception;

use Ang3\Component\Normalizer\Options\OptionViolation;

/**
 * Options which do not match their schema: every violation is collected before failing.
 */
final class InvalidOptionsException extends \InvalidArgumentException implements ExceptionInterface
{
    /**
     * @param non-empty-list<OptionViolation> $violations
     */
    public function __construct(private readonly array $violations, ?\Throwable $previous = null)
    {
        $lines = array_map(
            static fn (OptionViolation $violation): string => '' === $violation->path ? $violation->message : sprintf('%s: %s', $violation->path, $violation->message),
            $violations,
        );

        parent::__construct(sprintf("Invalid options:\n- %s", implode("\n- ", $lines)), previous: $previous);
    }

    /**
     * @return non-empty-list<OptionViolation>
     */
    public function violations(): array
    {
        return $this->violations;
    }
}
