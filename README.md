PHP Normalizer
==============

Normalizers of **dirty values**: text, numbers, dates, booleans, emails, IBAN, BIC, URL, UUID, JSON... Each normalizer
cleans, parses, validates and formats one value, with declarative options checked before use.

- **Built for dirty data**: Unicode spaces, invisible characters, broken encodings, typographic punctuation, spreadsheet
  artifacts, decorations ("1 234,50 €", "Tél. : 06…").
- **Exact**: numbers are parsed on their digits, never through floats.
- **Declarative options**: every normalizer describes its options (types, defaults, allowed values), validated with
  precise paths — a configuration screen can be built from them.
- **Structured errors**: a stable code, a reason and details, to report or translate.
- **Constant memory**: stateless normalizers, for millions of values.
- **No dependency.**

Installation
------------

```bash
composer require ang3/php-normalizer
```

Requires PHP >= 8.2. The `intl` extension improves the transliteration and the internationalized emails.

Usage
-----

```php
use Ang3\Component\Normalizer\Exception\NormalizationException;
use Ang3\Component\Normalizer\Generic\DateNormalizer;
use Ang3\Component\Normalizer\Generic\NumberNormalizer;

$number = new NumberNormalizer();
$number->normalize('1 234,50 €', ['decimal_separator' => ',']); // 1234.5
$number->normalize('(12.50)', ['minor_units' => 2]);           // -1250

$date = new DateNormalizer();
$date->normalize('15/01/2024', ['formats' => ['d/m/Y']]);       // DateTimeImmutable

try {
    $number->normalize('twelve');
} catch (NormalizationException $e) {
    $e->errorCode(); // "invalid_number"
    $e->details();   // ["expected" => "a number"]
}
```

Other normalizers, with their own dependencies: `ang3/php-intl-normalizer` (countries, currencies, languages),
`ang3/php-phone-normalizer`, `ang3/php-money-normalizer`, `ang3/php-person-name-normalizer`.

Documentation
-------------

  * 🇬🇧 [English](docs/en/index.md)
  * 🇫🇷 [Français](docs/fr/index.md)

License
-------

MIT
