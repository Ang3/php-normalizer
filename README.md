PHP Normalizer
==============

Normalizers of **dirty values**: text, numbers, dates, booleans, emails, IBAN, BIC, URL, UUID, JSON... Each normalizer
cleans, parses, validates and formats values, with its parameters given to its constructor.

- **Built for dirty data**: Unicode spaces, invisible characters, broken encodings, typographic punctuation, spreadsheet
  artifacts, decorations ("1 234,50 €", "IBAN: FR76-…").
- **Exact**: numbers are parsed on their digits, never through floats.
- **Typed parameters**: named arguments and enums, validated once by the constructor.
- **Structured errors**: a stable code, a reason and details, to report or translate.
- **Constant memory**: immutable normalizers, for millions of values.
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
use Ang3\Component\Normalizer\Date\DateNormalizer;
use Ang3\Component\Normalizer\Exception\NormalizationException;
use Ang3\Component\Normalizer\Number\DecimalSeparator;
use Ang3\Component\Normalizer\Number\NumberNormalizer;

$amount = new NumberNormalizer(decimalSeparator: DecimalSeparator::Comma);
$amount->normalize('1 234,50 €'); // 1234.5
$amount->normalize('(12,50)');    // -12.5

$cents = new NumberNormalizer(minorUnits: 2);
$cents->normalize('19.99');       // 1999

$date = new DateNormalizer(formats: ['d/m/Y']);
$date->normalize('15/01/2024');   // DateTimeImmutable

try {
    $amount->normalize('twelve');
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
