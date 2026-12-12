<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Generic;

use Ang3\Component\Normalizer\NormalizerInterface;
use Ang3\Component\Normalizer\NormalizerRegistry;

/**
 * Entry point to the generic normalizers.
 */
final class GenericNormalizers
{
    /**
     * @return list<NormalizerInterface>
     */
    public static function all(): array
    {
        return [
            new CleanNormalizer(),
            new CaseNormalizer(),
            new AsciiNormalizer(),
            new KeepCharactersNormalizer(),
            new TruncateNormalizer(),
            new PadNormalizer(),
            new ReplaceNormalizer(),
            new RegexExtractNormalizer(),
            new RegexReplaceNormalizer(),
            new MapNormalizer(),
            new SplitNormalizer(),
            new NumberNormalizer(),
            new BooleanNormalizer(),
            new DateNormalizer(),
            new EmailNormalizer(),
            new IbanNormalizer(),
            new BicNormalizer(),
            new UrlNormalizer(),
            new UuidNormalizer(),
            new JsonNormalizer(),
            new HashNormalizer(),
        ];
    }

    /**
     * A registry holding the generic normalizers.
     */
    public static function registry(): NormalizerRegistry
    {
        return new NormalizerRegistry(self::all());
    }
}
