<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Url;

use Ang3\Component\Normalizer\AbstractNormalizer;
use Ang3\Component\Normalizer\OnInvalid;
use Ang3\Component\Normalizer\Text\StringHelper;

/**
 * Cleans and validates URLs, e.g. "www.example.com/page" → "https://www.example.com/page".
 *
 * - $defaultScheme: scheme added to a value without one (null to require it);
 * - $schemes: accepted schemes;
 * - $lowercaseHost (default) lower-cases the scheme and the host, never the path;
 * - $onInvalid: "error" (default), "null" or "pass" (the cleaned value is returned unchanged).
 *
 * Internationalized domains are validated through their ASCII form when ext-intl is loaded. Null and empty values are
 * returned as null.
 */
final class UrlNormalizer extends AbstractNormalizer
{
    /**
     * @param list<string> $schemes
     */
    public function __construct(
        private readonly ?string $defaultScheme = 'https',
        private readonly array $schemes = ['http', 'https'],
        private readonly bool $lowercaseHost = true,
        private readonly OnInvalid $onInvalid = OnInvalid::Error,
    ) {
        self::assertStringList('schemes', $schemes);
    }

    public function normalize(mixed $value): mixed
    {
        if (null === $value) {
            return null;
        }

        $url = trim(StringHelper::normalizeSpaces($this->stringify($value)), " \t\"'<>");

        if ('' === $url) {
            return null;
        }

        $defaultScheme = $this->defaultScheme;

        if (null !== $defaultScheme && 1 !== preg_match('#^[a-z][a-z0-9+.\-]*://#i', $url)) {
            $url = $defaultScheme.'://'.ltrim($url, '/');
        }

        $parts = parse_url($url);
        $scheme = \is_array($parts) ? strtolower($parts['scheme'] ?? '') : '';
        $host = \is_array($parts) ? ($parts['host'] ?? '') : '';
        $schemes = array_map('strtolower', $this->schemes);

        if ('' === $host || ([] !== $schemes && !\in_array($scheme, $schemes, true)) || !$this->isValid($url, $host)) {
            return match ($this->onInvalid) {
                OnInvalid::Null => null,
                OnInvalid::Pass => $url,
                default => throw $this->invalid($value, 'invalid_url', 'The value is not a valid URL.', ['expected' => 'a valid URL']),
            };
        }

        if ($this->lowercaseHost) {
            $url = $scheme.substr($url, \strlen($scheme), 3).StringHelper::lower($host).substr($url, \strlen($scheme) + 3 + \strlen($host));
        }

        return $url;
    }

    private function isValid(string $url, string $host): bool
    {
        if (1 === preg_match('/[^\x00-\x7F]/', $host)) {
            if (!\function_exists('idn_to_ascii')) {
                return 1 === preg_match('/^[^\s\/:?#]+$/u', $host);
            }

            $ascii = idn_to_ascii($host, \IDNA_DEFAULT, \INTL_IDNA_VARIANT_UTS46);

            if (false === $ascii) {
                return false;
            }

            $url = str_replace($host, $ascii, $url);
        }

        return false !== filter_var($url, \FILTER_VALIDATE_URL);
    }
}
