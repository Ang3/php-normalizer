# Custom normalizers

> 🇫🇷 [Version française](../fr/custom-normalizers.md) · [← Cookbook](index.md)

## Writing a normalizer

Implement `NormalizerInterface`, usually by extending `AbstractNormalizer` for its helpers. The parameters are
constructor arguments, validated once:

```php
use Ang3\Component\Normalizer\AbstractNormalizer;
use Ang3\Component\Normalizer\OnInvalid;
use Ang3\Component\Normalizer\Text\StringHelper;

final class PostalCodeNormalizer extends AbstractNormalizer
{
    public function __construct(
        private readonly int $length = 5,
        private readonly OnInvalid $onInvalid = OnInvalid::Error,
    ) {
        self::check($length > 0, 'length', 'The length must be greater than 0.');
    }

    public function normalize(mixed $value): mixed
    {
        if (null === $value) {
            return null;
        }

        // Dirty values first: Unicode spaces, invisible characters
        $code = preg_replace('/\s+/', '', StringHelper::normalizeSpaces($this->stringify($value))) ?? '';

        if ('' === $code) {
            return null;
        }

        // A spreadsheet drops the leading zeros: "1000" is "01000"
        $code = ctype_digit($code) ? str_pad($code, $this->length, '0', \STR_PAD_LEFT) : $code;

        if (1 === preg_match(sprintf('/^\d{%d}$/', $this->length), $code)) {
            return $code;
        }

        return match ($this->onInvalid) {
            OnInvalid::Null => null,
            OnInvalid::Pass => $code,
            OnInvalid::Error => throw $this->invalid($value, 'invalid_postal_code', 'The value is not a valid postal code.', ['expected' => sprintf('%d digits', $this->length)]),
        };
    }
}
```

## Conventions

- **Parameters**: named constructor arguments, readonly, with defaults when possible; **enums** for the closed choices
  (their values are what a configuration gives); validated by the constructor (`InvalidParameterException`).
- **Null and empty values** are returned as null.
- **Clean before parsing**: the values come from third parties. Use `StringHelper` (below).
- **Immutable and stateless**: no cache growing with the data, so that millions of values keep a constant memory footprint.
- **Errors**: `$this->invalid($value, $code, $message, $details)` builds a `NormalizationException` carrying the class of
  the normalizer. Give a stable code, a `reason` when the code has several causes, and an `expected` value.
- **`$onInvalid`** (`OnInvalid` enum): offer it when rejecting a value is not always wanted.
- **Data evolving over time** (countries, currencies, numbering plans...) comes from a maintained library, never from a
  table copied in the code.

## Helpers

`AbstractNormalizer` provides:

| Helper                                                    | Role                                                                 |
|-----------------------------------------------------------|----------------------------------------------------------------------|
| `stringify($value)`                                       | Scalar or `Stringable` to string (booleans as `1`/`0`); `UnsupportedValueException` otherwise. |
| `invalid($value, $code, $message, $details)`              | The `NormalizationException` of a rejected value.                    |
| `check($condition, $parameter, $message)`                  | Throws an `InvalidParameterException` when the condition is false.   |
| `assertStringList()`, `assertIntList()`, `assertStringMap()` | Check the items of an array parameter, with their path (`formats[1]`). |
| `assertRegex()`, `assertTimezone()`                        | Check a regular expression or a timezone parameter.                  |

`StringHelper` (static) cleans text: `normalizeSpaces()` (Unicode spaces to spaces, invisible characters removed),
`normalizePunctuation()` (typographic quotes, dashes, minus signs), `removeAccents()`, `toAscii()` (symfony/string),
`isUtf8()`, `convertToUtf8()`,
`stripInvalidUtf8()`, and multibyte `upper()`, `lower()`, `capitalize()`, `title()`.
