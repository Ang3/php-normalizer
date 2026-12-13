<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Uuid;

use Ang3\Component\Normalizer\AbstractNormalizer;
use Ang3\Component\Normalizer\OnInvalid;
use Ang3\Component\Normalizer\Text\StringHelper;

/**
 * Cleans and validates UUIDs, written with or without dashes, braces or "urn:uuid:" prefix.
 *
 * - $case: "lower" (default) or "upper";
 * - $versions: accepted versions (all by default);
 * - $onInvalid: "error" (default), "null" or "pass" (the cleaned value is returned unchanged).
 *
 * The result is the canonical form "xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx". Null and empty values are returned as null.
 */
final class UuidNormalizer extends AbstractNormalizer
{
    /**
     * @param list<int> $versions
     */
    public function __construct(
        private readonly UuidCase $case = UuidCase::Lower,
        private readonly array $versions = [],
        private readonly OnInvalid $onInvalid = OnInvalid::Error,
    ) {
        self::assertIntList('versions', $versions);
    }

    public function normalize(mixed $value): mixed
    {
        if (null === $value) {
            return null;
        }

        $raw = trim(StringHelper::normalizeSpaces($this->stringify($value)));

        if ('' === $raw) {
            return null;
        }

        $hex = strtolower(preg_replace('/^urn:uuid:/i', '', trim($raw, '{}()')) ?? $raw);
        $hex = str_replace('-', '', $hex);
        $versions = $this->versions;

        if (1 !== preg_match('/^[0-9a-f]{32}$/', $hex) || ([] !== $versions && !\in_array(hexdec($hex[12]), $versions, true))) {
            return match ($this->onInvalid) {
                OnInvalid::Null => null,
                OnInvalid::Pass => $raw,
                default => throw $this->invalid($value, 'invalid_uuid', 'The value is not a valid UUID.', ['expected' => 'a valid UUID']),
            };
        }

        $uuid = sprintf('%s-%s-%s-%s-%s', substr($hex, 0, 8), substr($hex, 8, 4), substr($hex, 12, 4), substr($hex, 16, 4), substr($hex, 20));

        return UuidCase::Upper === $this->case ? strtoupper($uuid) : $uuid;
    }
}
