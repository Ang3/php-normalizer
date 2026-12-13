<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Json;

use Ang3\Component\Normalizer\AbstractNormalizer;
use Ang3\Component\Normalizer\OnInvalid;
use Ang3\Component\Normalizer\Text\StringHelper;

/**
 * Decodes or encodes JSON, e.g. a column holding a JSON object.
 *
 * - $mode: "decode" (default) or "encode";
 * - $path: when decoding, the value to extract, as keys separated by dots (e.g. "address.city"; null when missing);
 * - $onInvalid: "error" (default), "null" or "pass" (the value is returned unchanged).
 *
 * Arrays are returned unchanged when decoding. Null and empty values are returned as null.
 */
final class JsonNormalizer extends AbstractNormalizer
{
    public function __construct(
        private readonly JsonMode $mode = JsonMode::Decode,
        private readonly ?string $path = null,
        private readonly OnInvalid $onInvalid = OnInvalid::Error,
    ) {
    }

    public function normalize(mixed $value): mixed
    {
        if (null === $value || (\is_string($value) && '' === trim(StringHelper::normalizeSpaces($value)))) {
            return null;
        }

        try {
            if (JsonMode::Encode === $this->mode) {
                return json_encode($value, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_PRESERVE_ZERO_FRACTION);
            }

            $decoded = \is_array($value) ? $value : json_decode(trim($this->stringify($value)), true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            return match ($this->onInvalid) {
                OnInvalid::Null => null,
                OnInvalid::Pass => $value,
                default => throw $this->invalid($value, 'invalid_json', sprintf('The value is not valid JSON: %s.', $e->getMessage()), ['expected' => 'valid JSON']),
            };
        }

        $path = $this->path;

        if (null === $path || '' === $path) {
            return $decoded;
        }

        foreach (explode('.', $path) as $key) {
            if (!\is_array($decoded) || !\array_key_exists($key, $decoded)) {
                return null;
            }

            $decoded = $decoded[$key];
        }

        return $decoded;
    }
}
