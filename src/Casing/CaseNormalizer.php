<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Casing;

use Ang3\Component\Normalizer\AbstractNormalizer;
use Ang3\Component\Normalizer\Text\StringHelper;

/**
 * Changes the case of a text value.
 *
 * Modes: "upper", "lower", "title" (first letter of each word, words being separated by the title delimiters),
 * "sentence" (lower-cased, then first letter upper-cased) and "capitalize" (first letter upper-cased, the rest unchanged).
 */
final class CaseNormalizer extends AbstractNormalizer
{
    public function __construct(
        private readonly CaseMode $mode,
        private readonly string $titleDelimiters = " \t-'’",
    ) {
    }

    public function normalize(mixed $value): mixed
    {
        if (null === $value) {
            return null;
        }

        $value = $this->stringify($value);

        return match ($this->mode) {
            CaseMode::Upper => StringHelper::upper($value),
            CaseMode::Lower => StringHelper::lower($value),
            CaseMode::Title => StringHelper::title($value, $this->titleDelimiters),
            CaseMode::Sentence => StringHelper::capitalize(StringHelper::lower($value)),
            default => StringHelper::capitalize($value),
        };
    }
}
