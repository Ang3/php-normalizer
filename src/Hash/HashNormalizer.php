<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Hash;

use Ang3\Component\Normalizer\AbstractNormalizer;

/**
 * Hashes a value, e.g. to build a deduplication key or to pseudonymize a personal value.
 *
 * $algorithm is any algorithm of hash_algos() ("sha256" by default); $key turns it into an HMAC (recommended for
 * pseudonymization, since a plain hash of a guessable value can be reversed by brute force). Null is returned unchanged.
 */
final class HashNormalizer extends AbstractNormalizer
{
    public function __construct(
        private readonly string $algorithm = 'sha256',
        private readonly ?string $key = null,
    ) {
        // A keyed hash (HMAC) needs a cryptographic algorithm; a plain hash accepts any one (xxh3, crc32b...)
        $algorithms = null === $key ? hash_algos() : hash_hmac_algos();
        self::check(\in_array($algorithm, $algorithms, true), 'algorithm', sprintf('The algorithm must be one of "%s".', implode('", "', $algorithms)));
    }

    public function normalize(mixed $value): mixed
    {
        if (null === $value) {
            return null;
        }

        $string = $this->stringify($value);
        $algorithm = $this->algorithm;
        $key = $this->key;

        return null === $key ? hash($algorithm, $string) : hash_hmac($algorithm, $string, $key);
    }
}
