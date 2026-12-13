<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Email;

use Ang3\Component\Normalizer\AbstractNormalizer;
use Ang3\Component\Normalizer\Multiple;
use Ang3\Component\Normalizer\OnInvalid;
use Ang3\Component\Normalizer\Text\StringHelper;
use Egulias\EmailValidator\EmailValidator;
use Egulias\EmailValidator\Validation\NoRFCWarningsValidation;

/**
 * Cleans and validates email addresses.
 *
 * Dirty values are cleaned first: Unicode spaces and invisible characters, "mailto:" prefixes, display names
 * ("John Doe <john@example.com>"), surrounding brackets, quotes and punctuation. The validation relies on
 * egulias/email-validator, against the RFCs, without warnings: quoted local parts, IP literals and domains without dot
 * ("john@localhost") are rejected. There is no DNS lookup: a network call per value has no place in a bulk
 * normalization.
 *
 * - $lowercase: "all" (default), "domain" (the local part is kept) or "none";
 * - $multiple: what to do with several addresses in a value (e.g. "a@x.com; b@y.com"): "error" (default), "first" or
 *   "list" (returns a list); $separators lists the accepted separators;
 * - $onInvalid: "error" (default), "null" or "pass" (the cleaned value is returned unchanged).
 *
 * Null and empty values are returned as null.
 */
final class EmailNormalizer extends AbstractNormalizer
{
    private readonly EmailValidator $validator;

    /**
     * @param list<string> $separators
     */
    public function __construct(
        private readonly EmailLowercase $lowercase = EmailLowercase::All,
        private readonly bool $allowUnicode = true,
        private readonly Multiple $multiple = Multiple::Error,
        private readonly array $separators = [';', ',', ' ', '|'],
        private readonly OnInvalid $onInvalid = OnInvalid::Error,
    ) {
        self::assertStringList('separators', $separators);
        $this->validator = new EmailValidator();
    }

    public function normalize(mixed $value): mixed
    {
        if (null === $value) {
            return null;
        }

        $string = trim(StringHelper::normalizeSpaces($this->stringify($value)));

        if ('' === $string) {
            return null;
        }

        $addresses = $this->split($string, $this->separators);

        if ([] === $addresses) {
            return null;
        }

        $multiple = $this->multiple->value;

        if (\count($addresses) > 1 && 'error' === $multiple) {
            return $this->reject($value, $string, 'a single email address');
        }

        if ('first' === $multiple) {
            $addresses = [$addresses[0]];
        }

        $normalized = [];

        foreach ($addresses as $address) {
            $address = $this->normalizeAddress($address, $this->lowercase->value);

            if (!$this->isValid($address, $this->allowUnicode)) {
                return $this->reject($value, $address, 'a valid email address');
            }

            $normalized[] = $address;
        }

        return 'list' === $multiple ? $normalized : $normalized[0];
    }

    /**
     * @param list<string> $separators
     *
     * @return list<string>
     */
    private function split(string $string, array $separators): array
    {
        // Display names ("John Doe <john@example.com>", "\"Doe, John\" <john@example.com>"): replaced by their address,
        // so that the separators they contain do not split them
        $string = preg_replace('/(?:"[^"]*"|[^<>,;|@"]*?)\s*<([^<>]+)>/u', ' $1 ', $string) ?? $string;
        $separators = array_values(array_filter($separators, static fn (string $separator): bool => '' !== $separator));
        $pattern = '/(?:'.implode('|', array_map(static fn (string $separator): string => preg_quote($separator, '/'), $separators)).')+/u';
        $parts = [] === $separators ? [$string] : (preg_split($pattern, $string) ?: [$string]);

        return array_values(array_filter(array_map([$this, 'clean'], $parts), static fn (string $part): bool => '' !== $part));
    }

    /**
     * Removes the decorations around an address: "mailto:", display name, brackets, quotes, punctuation.
     */
    private function clean(string $address): string
    {
        $address = trim($address);

        if (1 === preg_match('/<([^<>]+)>/u', $address, $matches)) {
            $address = $matches[1];
        }

        $address = preg_replace('/^mailto:/iu', '', trim($address)) ?? $address;

        return trim($address, " \t\"'()[]<>{}.,;:");
    }

    private function normalizeAddress(string $address, string $lowercase): string
    {
        $at = strrpos($address, '@');

        if (false === $at || 'none' === $lowercase) {
            return $address;
        }

        $local = substr($address, 0, $at);
        $domain = StringHelper::lower(substr($address, $at + 1));

        return ('all' === $lowercase ? StringHelper::lower($local) : $local).'@'.$domain;
    }

    private function isValid(string $address, bool $allowUnicode): bool
    {
        if (!$allowUnicode && 1 === preg_match('/[^\x00-\x7F]/', $address)) {
            return false;
        }

        return $this->validator->isValid($address, new NoRFCWarningsValidation());
    }

    private function reject(mixed $value, string $cleaned, string $expected): mixed
    {
        return match ($this->onInvalid) {
            OnInvalid::Null => null,
            OnInvalid::Pass => $cleaned,
            default => throw $this->invalid($value, 'invalid_email', sprintf('The value is not %s.', $expected), ['expected' => $expected]),
        };
    }
}
