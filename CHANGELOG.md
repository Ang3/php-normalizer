# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to
[Semantic Versioning](https://semver.org/spec/v2.0.0.html). Until 1.0, minor versions may contain breaking changes.

## [0.2.0] - 2026-12-14

### Removed

- `NumberNormalizer` no longer strips currency symbols and codes (`$stripCurrencySymbols`, `$currencyCodes` and
  `NumberNormalizer::CURRENCY_CODES` are removed): an amount with its currency is the job of a money normalizer, such
  as `ang3/php-money-normalizer`. Other decorations (`%`, units) are removed with `$stripCharacters`.

### Changed

- `DateNormalizer::$time` is an enum, `TimeOfDay` (`keep`, `start_of_day`, `end_of_day`, `noon`, `fixed`); a fixed time
  is given by the new `$fixedTime` parameter (`"HH:MM[:SS]"`), required with `TimeOfDay::Fixed`.
- `NumberNormalizer`: the accounting notations of negative numbers, `(12.50)` (`$allowParentheses`) and `12.50-`
  (`$allowTrailingMinus`), are disabled by default: they change the sign of a value written without minus sign, and are
  enabled explicitly for accounting sources.
- `AsciiNormalizer`: the characters without transliteration are replaced by `?` by default
  (`RemainingCharacters::Replace`) instead of removed, so that the loss stays visible.
- The documentation presents the normalizers as a standalone library, without reference to any consumer.

## [0.1.0] - 2026-12-14

First release.

### Added

- Contracts: `NormalizerInterface` (`normalize(mixed $value): mixed`) and `AbstractNormalizer` (helpers: conversion to
  strings, errors, validation of the constructor parameters).
- Parameters given to the constructors as named arguments, with enums for the closed choices (`OnInvalid`, `Multiple`
  and one per normalizer), validated once (`InvalidParameterException`, with the path of the invalid item).
- Errors: `NormalizationException` (stable code, normalizer class, value, reason and details), `UnsupportedValueException`.
- Text cleaning: `StringHelper` (Unicode spaces, invisible characters, typographic punctuation, accents, encodings),
  with symfony/string for the case changes, the accents and the transliteration (`toAscii()`).
- Generic normalizers, each in its own namespace: `Clean`, `Casing`, `Ascii`, `KeepCharacters`, `Truncate`, `Pad`,
  `Replace`, `Regex` (extract and replace), `Map`, `Split`, `Number`, `Boolean`, `Date`, `Email`, `Iban`, `Bic`, `Url`,
  `Uuid`, `Json`, `Hash`. The emails are validated with egulias/email-validator (RFCs, without warnings), the IBANs against
  the SWIFT registry of globalcitizen/php-iban, with suggestions for mistyped characters.

[0.2.0]: https://github.com/Ang3/php-normalizer/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/Ang3/php-normalizer/releases/tag/v0.1.0
