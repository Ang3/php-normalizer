<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Exception;

/**
 * An invalid parameter given to the constructor of a normalizer.
 *
 * The path locates the invalid part of the parameter: the parameter itself ("pattern"), or one of its items
 * ("formats[1]", "replacements.foo").
 */
final class InvalidParameterException extends \InvalidArgumentException implements ExceptionInterface
{
    private readonly string $path;

    public function __construct(private readonly string $parameter, string $message, ?string $path = null, ?\Throwable $previous = null)
    {
        $this->path = $path ?? $parameter;

        parent::__construct(sprintf('Invalid parameter "%s": %s', $this->path, $message), previous: $previous);
    }

    /**
     * Name of the parameter, as in the constructor of the normalizer.
     */
    public function parameter(): string
    {
        return $this->parameter;
    }

    /**
     * Location of the invalid part: the parameter, or one of its items (e.g. "formats[1]").
     */
    public function path(): string
    {
        return $this->path;
    }
}
