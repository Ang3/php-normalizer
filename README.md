PHP Normalizer
==============

[![CI](https://github.com/Ang3/php-normalizer/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/Ang3/php-normalizer/actions/workflows/ci.yml)
[![PHP Version Require](https://poser.pugx.org/ang3/php-normalizer/require/php)](https://packagist.org/packages/ang3/php-normalizer)
[![Latest Stable Version](https://poser.pugx.org/ang3/php-normalizer/v/stable)](https://packagist.org/packages/ang3/php-normalizer)
[![Latest Unstable Version](https://poser.pugx.org/ang3/php-normalizer/v/unstable)](https://packagist.org/packages/ang3/php-normalizer)
[![Total Downloads](https://poser.pugx.org/ang3/php-normalizer/downloads)](https://packagist.org/packages/ang3/php-normalizer)
[![License](https://poser.pugx.org/ang3/php-normalizer/license)](https://packagist.org/packages/ang3/php-normalizer)

Normalizers of **dirty values**: text, numbers, dates, booleans, emails, IBAN, BIC, URL, UUID, JSON... Each normalizer
cleans, parses, validates and formats values, with its parameters given to its constructor.

- **Built for dirty data**: Unicode spaces, invisible characters, broken encodings, typographic punctuation, spreadsheet
  artifacts, decorations ("12,5 %", "IBAN: FR76-…").
- **Exact**: numbers are parsed on their digits, never through floats.
- **Typed parameters**: named arguments and enums, validated once by the constructor.
- **Structured errors**: a stable code, a reason and details, to report or translate.
- **Constant memory**: immutable normalizers, for millions of values.
- **Maintained foundations**: symfony/string (Unicode, transliteration), egulias/email-validator (RFC validation),
  globalcitizen/php-iban (SWIFT IBAN registry).

Installation
------------

```bash
composer require ang3/php-normalizer
```

Requires PHP >= 8.2. The `intl` extension extends the transliteration to the non-Latin scripts.

Usage
-----

```php
use Ang3\Component\Normalizer\Date\DateNormalizer;
use Ang3\Component\Normalizer\Exception\NormalizationException;
use Ang3\Component\Normalizer\Number\DecimalSeparator;
use Ang3\Component\Normalizer\Number\NumberNormalizer;

$number = new NumberNormalizer(decimalSeparator: DecimalSeparator::Comma);
$number->normalize('1 234,50');   // 1234.5
$number->normalize('(12,50)');    // error: parentheses are not a number by default

// Accounting notations, enabled explicitly: a negative number between parentheses
// (accounting statements, "Accounting" format of spreadsheets) or followed by a minus sign (ERP exports)
$accounting = new NumberNormalizer(decimalSeparator: DecimalSeparator::Comma, allowParentheses: true, allowTrailingMinus: true);
$accounting->normalize('(12,50)'); // -12.5
$accounting->normalize('12,50-');  // -12.5

$percent = new NumberNormalizer(decimalSeparator: DecimalSeparator::Comma, stripCharacters: ['%']);
$percent->normalize('12,5 %');    // 12.5

$grams = new NumberNormalizer(minorUnits: 3);
$grams->normalize('1.25');        // 1250 (kilograms stored as grams)

$date = new DateNormalizer(formats: ['d/m/Y']);
$date->normalize('15/01/2024');   // DateTimeImmutable

try {
    $number->normalize('twelve');
} catch (NormalizationException $e) {
    $e->errorCode(); // "invalid_number"
    $e->details();   // ["expected" => "a number"]
}
```

Amounts with their currency are normalized by `ang3/php-money-normalizer`. Other normalizers, with their own
dependencies: `ang3/php-intl-normalizer` (countries, currencies, languages),
`ang3/php-phone-normalizer`, `ang3/php-money-normalizer`, `ang3/php-person-name-normalizer`.

Documentation
-------------

  * 🇬🇧 [English](docs/en/index.md)
  * 🇫🇷 [Français](docs/fr/index.md)

License
-------

MIT
