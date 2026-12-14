# Generic normalizers reference

> 🇫🇷 [Version française](../fr/normalizers.md) · [← Cookbook](index.md)

The package ships the generic normalizers, built on maintained libraries where they exist (symfony/string,
egulias/email-validator, globalcitizen/php-iban). Each one lives in its own namespace with its enums (e.g.
`Ang3\Component\Normalizer\Number\NumberNormalizer` and `Number\Rounding`) and receives its parameters in its constructor:
`new NumberNormalizer(decimalSeparator: DecimalSeparator::Comma)`. The values of the enums are given in the descriptions.

Unless stated otherwise, **null and empty values are returned as null**, and the errors are `NormalizationException`s
carrying a stable code (`errorCode()`) and structured details (`details()`: `expected`, `reason`...).

| Normalizer                        | Purpose                                         |
|-----------------------------------|-------------------------------------------------|
| [`CleanNormalizer`](#cleannormalizer)                 | Clean a text value                              |
| [`CaseNormalizer`](#casenormalizer)                   | Change the case                                 |
| [`MapNormalizer`](#mapnormalizer)                     | Correspondence table                            |
| [`RegexExtractNormalizer`](#regexextractnormalizer) | Extract a part with a regular expression        |
| [`RegexReplaceNormalizer`](#regexreplacenormalizer) | Replace with a regular expression               |
| [`NumberNormalizer`](#numbernormalizer)               | Parse a number (exact, any notation)            |
| [`BooleanNormalizer`](#booleannormalizer)             | Parse a boolean                                 |
| [`DateNormalizer`](#datenormalizer)                   | Parse a date, a date-time or a time             |
| [`EmailNormalizer`](#emailnormalizer)                 | Clean and validate email addresses              |
| [`IbanNormalizer`](#ibannormalizer)                   | Clean and validate an IBAN                      |
| [`BicNormalizer`](#bicnormalizer)                     | Clean and validate a BIC                        |
| [`UrlNormalizer`](#urlnormalizer)                     | Clean and validate a URL                        |
| [`UuidNormalizer`](#uuidnormalizer)                   | Clean and validate a UUID                       |
| [`SplitNormalizer`](#splitnormalizer)                 | Split a text into parts                         |
| [`TruncateNormalizer`](#truncatenormalizer)           | Limit the length of a text                      |
| [`PadNormalizer`](#padnormalizer)                     | Pad a value to a minimum length                 |
| [`ReplaceNormalizer`](#replacenormalizer)             | Replace substrings                              |
| [`AsciiNormalizer`](#asciinormalizer)                 | Transliterate to ASCII                          |
| [`KeepCharactersNormalizer`](#keepcharactersnormalizer) | Keep only digits, letters...                |
| [`JsonNormalizer`](#jsonnormalizer)                   | Decode or encode JSON                           |
| [`HashNormalizer`](#hashnormalizer)                   | Hash a value                                    |

---

## CleanNormalizer

Converts scalars and `Stringable` objects to strings, then cleans them.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$invalidUtf8` | `InvalidUtf8` | `InvalidUtf8::Convert` | Value which is not valid UTF-8: `convert` (from `$sourceEncoding`), `strip` (invalid bytes removed) or `keep`. |
| `$sourceEncoding` | `string` | `'Windows-1252'` | Encoding of the invalid values to convert, among `mb_list_encodings()` (checked by the constructor). |
| `$trim` | `bool` | `true` | Trim the value. |
| `$characters` | `string` | `" \t\n\r\0\x0B"` | Characters trimmed. |
| `$unicodeSpaces` | `bool` | `true` | Replace Unicode spaces (no-break, narrow, thin...) by regular ones and remove the invisible characters (zero width, BOM, soft hyphen). |
| `$normalizePunctuation` | `bool` | `false` | Replace typographic quotes, dashes, minus signs and ellipses by plain ones. |
| `$removeControlCharacters` | `bool` | `false` | Remove control characters (tabs and line breaks are kept). |
| `$removeLineBreaks` | `bool` | `false` | Replace line breaks by spaces. |
| `$collapseWhitespace` | `bool` | `false` | Replace any sequence of whitespace by one space. |
| `$stripLeadingApostrophe` | `bool` | `false` | Remove the apostrophe spreadsheets put before values kept as text (`'0123`). |
| `$nullValues` | `list<string>` | `[]` | Values meaning "no value" (e.g. `["N/A", "NULL", "-"]`), returned as null. |
| `$nullValuesCaseSensitive` | `bool` | `false` | Case-sensitive comparison of the null values. |
| `$emptyToNull` | `bool` | `true` | Return null for an empty result. |

Errors: `unsupported_value` for arrays and objects.

## CaseNormalizer

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$mode` | `CaseMode` | *required* | `upper`, `lower`, `title`, `sentence` (lower-cased, first letter upper-cased) or `capitalize` (first letter only). |
| `$titleDelimiters` | `string` | `" \t-'’"` | Characters after which a letter is upper-cased in `title` mode. |

`"JEAN-PIERRE d'ORMESSON"` in `title` mode gives `"Jean-Pierre D'Ormesson"`. Multibyte-aware when `ext-mbstring` is loaded.



## MapNormalizer

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$map` | `array<array-key, mixed>` | *required* | Correspondence table, source value → target value. |
| `$unknown` | `UnknownValue` | `UnknownValue::Error` | Value missing from the table: `error`, `pass` (unchanged), `default` or `null`. |
| `$default` | `mixed` | `null` | Value returned when `unknown` is `default`. |
| `$caseSensitive` | `bool` | `false` | Case-sensitive comparison. |
| `$trim` | `bool` | `true` | Trim the values (and collapse inner spaces) before comparing. |
| `$ignoreAccents` | `bool` | `false` | Accent-insensitive comparison (`Detail` matches `Détail`). |

Keys are compared as strings. Errors: `unmapped_value`.

## RegexExtractNormalizer

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$pattern` | `string` | *required* | Regular expression, validated before processing. |
| `$group` | `int|string` | `0` | Index or name of the capturing group (0: whole match). |
| `$onNoMatch` | `OnInvalid` | `OnInvalid::Error` | `error`, `null` or `pass` (unchanged). |
| `$trim` | `bool` | `true` | Trim the extracted value. |
| `$emptyToNull` | `bool` | `true` | Return null for an empty extraction. |

```php
// "75001 PARIS" → "75001"
new RegexExtractNormalizer(pattern: '/^\s*(\d{5})/', group: 1);
```

Errors: `pattern_mismatch`.

## RegexReplaceNormalizer

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$pattern` | `string` | *required* | Regular expression, validated before processing. |
| `$replacement` | `string` | `''` | Replacement, may use `$1`, `${name}`... |
| `$limit` | `int` | `-1` | Maximum number of replacements (-1: no limit). |

## NumberNormalizer

Parses a number written in any common notation. **Computations are made on the digits, never through floats**:
`"19,99"` with 2 minor units always gives `1999`.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$decimalSeparator` | `DecimalSeparator` | `DecimalSeparator::Dot` | `.`, `,` or `auto` (see below). |
| `$thousandsSeparators` | `list<string>` | `[]` | Characters removed from the number, e.g. `[","]` or `["'"]`. |
| `$stripWhitespace` | `bool` | `true` | Remove every space, Unicode ones included (`"1 234"`). |
| `$stripCharacters` | `list<string>` | `[]` | Other characters to remove, e.g. `["%"]`. |
| `$allowLeadingPlus` | `bool` | `true` | Accept `+12`. |
| `$allowTrailingMinus` | `bool` | `false` | Accept `12-` as -12 (minus sign after the number, exports of some ERP). |
| `$allowParentheses` | `bool` | `false` | Accept `(12)` as -12 (accounting notation: accounting statements, "Accounting" format of spreadsheets). |
| `$allowNegative` | `bool` | `true` | Reject negative numbers when false. |
| `$allowExponent` | `bool` | `false` | Accept `1.5E3` (exponents from -400 to 400). |
| `$inputScale` | `int` | `0` | Number of implied decimals of the input: with 2, `"1999"` is 19.99. |
| `$minorUnits` | `?int` | `null` | Return an integer with this number of implied decimals (fixed point): with 3, `"1,25"` gives `1250`. |
| `$precision` | `?int` | `null` | Number of decimals of the result. |
| `$rounding` | `Rounding` | `Rounding::Error` | When digits must be dropped: `error`, `half_up` (half away from zero), `half_even`, `down` (toward zero), `up` (away from zero). |
| `$output` | `NumberOutput` | `NumberOutput::Auto` | `auto` (integer without decimals, float otherwise), `int`, `float` or `string` (exact decimal string). Ignored with `$minorUnits`. |
| `$min`, `$max` | `int\|float\|null` | `null` | Bounds of the parsed value (major units). |

`auto` decimal separator: when both `.` and `,` are present, the last one is the decimal separator (`1.234,56`); a single
separator occurring several times is a thousands separator (`1.234.567`), occurring once it is the decimal separator
(`12,5` — so `1,234` reads 1.234: prefer an explicit separator when you know it).

Typographic minus signs and dashes (`−12`, `– 12`) are read as minus signs, typographic apostrophes as apostrophes, and a
value which is not valid UTF-8 is read as Windows-1252.

**Accounting notations** are disabled by default, as they change the sign of a value written without minus sign: a
number between parentheses `(12,50)` (accounting statements, "Accounting" format of spreadsheets) and a number followed
by a minus sign `12,50-` (exports of some ERP) are invalid, unless `$allowParentheses` or `$allowTrailingMinus` enables
them for a source using them; both then read -12.5.

Empty values return null; a value made of stripped characters only (`%`) is invalid. A currency is not stripped: an
amount with its currency (`12,50 €`) is invalid, and is the job of a money normalizer (`ang3/php-money-normalizer`). Errors: `invalid_number` (with
`expected`, `min`, `max` or `decimals` in the details).

```php
// "1,25" (kilograms) → 1250 (grams, an integer)
new NumberNormalizer(decimalSeparator: DecimalSeparator::Comma, minorUnits: 3);
// "1250" (grams in the file) → 1.25 (kilograms)
new NumberNormalizer(inputScale: 3);
// "12,5 %" → 12.5
new NumberNormalizer(decimalSeparator: DecimalSeparator::Comma, stripCharacters: ['%']);
// "2.345" → 2.35
new NumberNormalizer(precision: 2, rounding: Rounding::HalfUp);
// "(12,50)" and "12,50-" → -12.5 (accounting source)
new NumberNormalizer(decimalSeparator: DecimalSeparator::Comma, allowParentheses: true, allowTrailingMinus: true);
```

## BooleanNormalizer

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$trueValues` | `list<string>` | `['1', 'true', 'yes', 'y', 'on']` | Values read as true. |
| `$falseValues` | `list<string>` | `['0', 'false', 'no', 'n', 'off']` | Values read as false. |
| `$caseSensitive` | `bool` | `false` | Case-sensitive comparison. |
| `$ignoreAccents` | `bool` | `false` | Accent-insensitive comparison. |
| `$empty` | `BooleanFallback` | `BooleanFallback::Null` | Empty value: `null`, `false` or `error`. |
| `$unknown` | `BooleanFallback` | `BooleanFallback::Error` | Unknown value: `error`, `null` or `false`. |

Booleans are returned unchanged. Errors: `invalid_boolean`.

## DateNormalizer

Parses dates and date-times. Returns a `DateTimeImmutable` by default.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$formats` | `list<string>` | `[]` | PHP date formats tried in order, with or without time: `d/m/Y`, `d/m/Y H:i`, `d/m/Y H:i:s`, `Y-m-d\TH:i:sP`, `Ymd`, `d.m.y`, `j F Y`... |
| `$timezone` | `string` | `'UTC'` | Timezone of the values without explicit offset. |
| `$outputTimezone` | `?string` | `null` | Timezone the result is converted to. |
| `$time` | `TimeOfDay` | `TimeOfDay::Keep` | Force the time: `keep`, `start_of_day`, `end_of_day`, `noon`, or `fixed` (with `$fixedTime`). |
| `$fixedTime` | `?string` | `null` | The time `HH:MM[:SS]`, required with `TimeOfDay::Fixed` and only with it. |
| `$strict` | `bool` | `true` | Reject overflowing dates (`31/02/2024`, `15/13/2024`). |
| `$replacements` | `array<string, string>` | `[]` | Case-insensitive replacements applied first, e.g. localized month names `{"janvier": "January"}`. |
| `$nativeFallback` | `bool` | `false` | Finally try PHP's free-form parser (`"2024-01-15 10:00"`, `"next monday"`). |
| `$spreadsheetSerial` | `?SpreadsheetSystem` | `null` | Read numbers as spreadsheet serial dates: `1900` (Excel default) or `1904` (old Mac workbooks). The fraction is the time of day, as displayed. Below 1 (1900) or 0 (1904), a value is a time only: rejected. |
| `$min`, `$max` | `?string` | `null` | Bounds, any date understood by PHP (`"1900-01-01"`, `"+10 years"`). |
| `$output` | `DateOutput` | `DateOutput::DateTime` | `datetime` (`DateTimeImmutable`), `string` or `timestamp`. |
| `$outputFormat` | `string` | `\DateTimeInterface::ATOM` | Format of the `string` output. |

Good to know:

- Values are cleaned before parsing: invalid UTF-8 bytes, Unicode spaces and invisible characters, typographic dashes,
  repeated spaces, spaces around the separators between digits (`15 / 01 / 2024`).
- The parts missing from a format are **reset**: `15/01/2024` with `d/m/Y` is `2024-01-15 00:00:00`, never the current time.
- Integers are read as strings (`20240115` with `Ymd`) unless `$spreadsheetSerial` is set.
- `DateTimeInterface` values are used as is (useful when a spreadsheet reader already returns dates).
- `time` is applied after the conversion to `$outputTimezone`.

Empty values return null. Errors: `invalid_date` (with the `expected` formats, `min` or `max` in the details).

```php
// "15/01/2024" or "15/01/2024 14:30", Paris time
new DateNormalizer(formats: ['d/m/Y H:i', 'd/m/Y'], timezone: 'Europe/Paris');
// Excel cell exported as a number: 45306.75 → 2024-01-15 18:00
new DateNormalizer(spreadsheetSerial: SpreadsheetSystem::Windows);
```


## EmailNormalizer

Cleans the decorations (`mailto:`, display name `John Doe <john@example.com>`, brackets, quotes, punctuation, Unicode
spaces) and validates against the RFCs with egulias/email-validator, without warnings: quoted local parts, IP literals and
domains without dot (`john@localhost`) are rejected. No DNS lookup: a network call per value has no place in a bulk
normalization.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$lowercase` | `EmailLowercase` | `EmailLowercase::All` | `all`, `domain` (the local part is kept) or `none`. |
| `$allowUnicode` | `bool` | `true` | Accept internationalized addresses (`élodie@exämple.fr`). |
| `$multiple` | `Multiple` | `Multiple::Error` | Several addresses in a value: `error`, `first` or `list` (returns a list). |
| `$separators` | `list<string>` | `[';', ',', ' ', '|']` | Separators between several addresses. |
| `$onInvalid` | `OnInvalid` | `OnInvalid::Error` | `error`, `null` or `pass` (the cleaned value). |

Errors: `invalid_email`.

## IbanNormalizer

Cleans (spaces, dashes, dots, `IBAN` prefix, case) and validates against the SWIFT IBAN registry maintained by
globalcitizen/php-iban: the country, the length and the format of each country, and the check digits.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$countries` | `list<string>` | `[]` | Accepted countries (all by default). |
| `$format` | `IbanFormat` | `IbanFormat::Compact` | `compact` or `print` (groups of four characters). |
| `$onInvalid` | `OnInvalid` | `OnInvalid::Error` | `error`, `null` or `pass` (the cleaned value). |

Errors: `invalid_iban`, with the `country` and the `reason` in the details: `structure`, `unknown_country`,
`country_not_accepted`, `registry` (length or format of the country) or `check_digits`. For the last two, `suggestions`
lists the IBANs a mistyped character would give (e.g. a letter `O` for a zero), to help fix the value.

## BicNormalizer

Cleans (spaces, `BIC` / `SWIFT` prefix, case) and validates (ISO 9362, 8 or 11 characters).

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$countries` | `list<string>` | `[]` | Accepted countries. |
| `$length` | `BicLength` | `BicLength::Keep` | `keep`, `8` (the `XXX` head office branch is removed) or `11` (completed with `XXX`). |
| `$onInvalid` | `OnInvalid` | `OnInvalid::Error` | `error`, `null` or `pass`. |

Errors: `invalid_bic`, with the `reason` (`structure` or `country_not_accepted`) in the details.

## UrlNormalizer

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$defaultScheme` | `?string` | `'https'` | Scheme added to a value without one (null to require it). |
| `$schemes` | `list<string>` | `['http', 'https']` | Accepted schemes. |
| `$lowercaseHost` | `bool` | `true` | Lower-case the scheme and the host (never the path). |
| `$onInvalid` | `OnInvalid` | `OnInvalid::Error` | `error`, `null` or `pass`. |

Errors: `invalid_url`.

## UuidNormalizer

Accepts UUIDs with or without dashes, braces or `urn:uuid:` prefix and returns the canonical form.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$case` | `UuidCase` | `UuidCase::Lower` | `lower` or `upper`. |
| `$versions` | `list<int>` | `[]` | Accepted versions (all by default). |
| `$onInvalid` | `OnInvalid` | `OnInvalid::Error` | `error`, `null` or `pass`. |

Errors: `invalid_uuid`.

## SplitNormalizer

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$separators` | `list<string>` | `[',', ';', '|']` | Separators. |
| `$pattern` | `?string` | `null` | Regular expression, instead of the separators. |
| `$trim` | `bool` | `true` | Trim the parts. |
| `$removeEmpty` | `bool` | `true` | Remove the empty parts. |
| `$index` | `?int` | `null` | Return one part only (0: first, -1: last; null when missing); else the list. |


## TruncateNormalizer

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$maxLength` | `int` | *required* | Maximum length, in characters. |
| `$ellipsis` | `string` | `''` | Appended to a truncated value, counted in the length. |
| `$wordBoundary` | `bool` | `false` | Cut at the end of the last whole word. |

## PadNormalizer

Pads a value to a minimum length, e.g. codes whose leading zeros were lost by a spreadsheet (`1000` → `01000`). A longer
value is never truncated.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$length` | `int` | *required* | Minimum length. |
| `$character` | `string` | `'0'` | Padding character. |
| `$side` | `PadSide` | `PadSide::Left` | `left` or `right`. |

## ReplaceNormalizer

Replaces substrings, in order, without regular expression (`RegexReplaceNormalizer` for patterns, `MapNormalizer` for whole values).

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$replacements` | `array<string, string>` | *required* | E.g. `{"Av.": "Avenue"}`. |
| `$caseSensitive` | `bool` | `true` | Case-sensitive search. |

## AsciiNormalizer

Transliterates to ASCII with symfony/string (`Élodie Œuvre` → `Elodie OEuvre`, `ß` → `ss`, `€` → `EUR`), typographic
punctuation normalized. With ext-intl, the non-Latin scripts are transliterated too (`Москва` → `Moskva`).

The characters without transliteration are replaced by `$replacement` (`?`) by default, so that the loss stays
visible: `RemainingCharacters::Remove` drops them silently, `Keep` leaves them.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$remaining` | `RemainingCharacters` | `RemainingCharacters::Replace` | Characters still not ASCII (emojis, non-Latin scripts without ext-intl): `replace` (visible loss), `remove` or `keep`. |
| `$replacement` | `string` | `'?'` | Replacement of the remaining characters. |

## KeepCharactersNormalizer

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$keep` | `CharacterSet` | *required* | `digits` (ASCII digits), `letters` (any alphabet, with their combining marks) or `alphanumeric`. |
| `$extra` | `string` | `''` | Other characters to keep, e.g. `+` or `-`. |
| `$emptyToNull` | `bool` | `true` | Return null when nothing is kept. |

## JsonNormalizer

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$mode` | `JsonMode` | `JsonMode::Decode` | `decode` or `encode`. |
| `$path` | `?string` | `null` | When decoding, the value to extract (`address.city`; null when missing). |
| `$onInvalid` | `OnInvalid` | `OnInvalid::Error` | `error`, `null` or `pass`. |

Errors: `invalid_json`.

## HashNormalizer

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$algorithm` | `string` | `'sha256'` | Any algorithm of `hash_algos()`, or of `hash_hmac_algos()` with a `$key`. |
| `$key` | `?string` | `null` | HMAC key: recommended to pseudonymize, a plain hash of a guessable value can be reversed. |

## Other normalizers

What needs heavier libraries or data evolving over time is provided by separate packages:

| Package                              | Provides                                                                      |
|--------------------------------------|-------------------------------------------------------------------------------|
| `ang3/php-intl-normalizer`           | Countries, currencies and languages: names, symbols and codes (symfony/intl)  |
| `ang3/php-phone-normalizer`          | Phone numbers (libphonenumber)                                                |
| `ang3/php-money-normalizer`          | Amounts with their currency, fiat or crypto (moneyphp/money)                  |
| `ang3/php-person-name-normalizer`    | Person names: title, first name, last name (name dictionaries)                |

The normalizers **clean and normalize**; validating against other references (ISBN, card numbers, business rules...) is
the job of a validator such as symfony/validator.

## Dirty data

Values coming from third parties are rarely clean. The normalizers are built for it:

- **Encodings**: `CleanNormalizer` converts the values which are not valid UTF-8 (Windows-1252 by default); `NumberNormalizer` and `DateNormalizer`
  read them too.
- **Invisible characters**: zero width spaces, byte order marks and soft hyphens are removed; Unicode spaces (no-break,
  narrow, thin...) become regular spaces — everywhere, not only in `CleanNormalizer`.
- **Typography**: typographic minus signs, dashes and apostrophes are understood by `NumberNormalizer` and `DateNormalizer`;
  `CleanNormalizer` can normalize them (`$normalizePunctuation`).
- **Decorations**: spaces and the characters given to `$stripCharacters` (percent signs, units) are removed from numbers,
  but a value made of them only is reported as invalid instead of becoming null silently. Currencies are not: amounts
  are normalized by `ang3/php-money-normalizer`.
- **Spreadsheets**: serial dates (`DateNormalizer`, `$spreadsheetSerial`), text markers (`CleanNormalizer`, `$stripLeadingApostrophe`).
- **Case, accents and spacing**: `MapNormalizer` and `BooleanNormalizer` compare trimmed values, with inner spaces collapsed,
  case-insensitively, and accent-insensitively on demand (`$ignoreAccents`).
- **Null markers**: `CleanNormalizer` turns `N/A`, `NULL`, `-`... into null (`$nullValues`).

Next: [Custom normalizers](custom-normalizers.md)
