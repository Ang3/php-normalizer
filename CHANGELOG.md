# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to
[Semantic Versioning](https://semver.org/spec/v2.0.0.html). Until 1.0, minor versions may contain breaking changes.

## [0.1.0] - Unreleased

First release.

### Added

- Contracts: `NormalizerInterface`, `AbstractNormalizer` (options resolved once per set of options, bounded cache),
  `NormalizerRegistry`.
- Declarative options: `OptionsSchema`, `OptionDefinition`, `OptionType`, with every violation collected
  (`InvalidOptionsException`, `OptionViolation`, stable `OptionViolationCode`).
- Errors: `NormalizationException` (stable code, normalizer, value, reason and details), `UnsupportedValueException`.
- Text cleaning: `StringHelper` (Unicode spaces, invisible characters, typographic punctuation, accents, encodings).
- Generic normalizers: `clean`, `case`, `ascii`, `keep_characters`, `truncate`, `pad`, `replace`, `regex_extract`,
  `regex_replace`, `map`, `split`, `number`, `boolean`, `date`, `email`, `iban`, `bic`, `url`, `uuid`, `json`, `hash`.
