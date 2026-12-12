# Custom normalizers

> 🇫🇷 [Version française](../fr/custom-normalizers.md) · [← Cookbook](index.md)

## Writing a normalizer

Extend `AbstractNormalizer`: it resolves the options once per set of options, then calls `process()` with the resolved
options.

```php
use Ang3\Component\Normalizer\AbstractNormalizer;
use Ang3\Component\Normalizer\Options\OptionDefinition;
use Ang3\Component\Normalizer\Options\OptionsSchema;
use Ang3\Component\Normalizer\Options\OptionType;
use Ang3\Component\Normalizer\Text\StringHelper;

final class PostalCodeNormalizer extends AbstractNormalizer
{
    public function name(): string
    {
        return 'postal_code';
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('length', OptionType::Int, default: 5, validator: static fn (mixed $value): ?string => \is_int($value) && $value > 0 ? null : 'The length must be positive.'),
            new OptionDefinition('on_invalid', OptionType::String, default: 'error', allowedValues: ['error', 'null', 'pass']),
        );
    }

    protected function process(mixed $value, array $options): mixed
    {
        if (null === $value) {
            return null;
        }

        // Dirty values first: Unicode spaces, invisible characters
        $code = preg_replace('/\s+/', '', StringHelper::normalizeSpaces($this->stringify($value))) ?? '';

        if ('' === $code) {
            return null;
        }

        $length = self::intOption($options, 'length');
        // A spreadsheet drops the leading zeros: "1000" is "01000"
        $code = ctype_digit($code) ? str_pad($code, $length, '0', \STR_PAD_LEFT) : $code;

        if (1 === preg_match(sprintf('/^\d{%d}$/', $length), $code)) {
            return $code;
        }

        return match (self::stringOption($options, 'on_invalid')) {
            'null' => null,
            'pass' => $code,
            default => throw $this->invalid($value, 'invalid_postal_code', 'The value is not a valid postal code.', ['expected' => sprintf('%d digits', $length)]),
        };
    }
}
```

## Conventions

- **Null and empty values** are returned as null.
- **Clean before parsing**: the values come from third parties. Use `StringHelper` (below).
- **Stateless**: no cache growing with the data, so that millions of values keep a constant memory footprint. A cache
  bounded by the configuration (e.g. per set of options) is fine.
- **Errors**: `$this->invalid($value, $code, $message, $details)` builds a `NormalizationException` carrying the name of
  the normalizer. Give a stable code, a `reason` when the code has several causes, and an `expected` value.
- **`on_invalid`**: offer `error`, `null` and `pass` when rejecting a value is not always wanted.
- **Data evolving over time** (countries, currencies, numbering plans...) comes from a maintained library, never from a
  table copied in the code.

## Helpers

`AbstractNormalizer` provides:

| Helper                                                   | Role                                                                 |
|----------------------------------------------------------|----------------------------------------------------------------------|
| `stringify($value)`                                      | Scalar or `Stringable` to string (booleans as `1`/`0`); `UnsupportedValueException` otherwise. |
| `invalid($value, $code, $message, $details)`             | The `NormalizationException` of a rejected value.                    |
| `boolOption()`, `stringOption()`, `intOption()`...       | Typed access to the resolved options (`OptionsAccessorTrait`).      |
| `regexValidator()`, `timezoneValidator()`                | Validators of regular expression and timezone options.               |

`StringHelper` (static) cleans text: `normalizeSpaces()` (Unicode spaces to spaces, invisible characters removed),
`normalizePunctuation()` (typographic quotes, dashes, minus signs), `removeAccents()`, `isUtf8()`, `convertToUtf8()`,
`stripInvalidUtf8()`, and multibyte `upper()`, `lower()`, `capitalize()`, `title()`.

A normalizer which does not extend `AbstractNormalizer` implements `NormalizerInterface` and resolves its options itself
with `$this->optionsSchema()->resolve($options)`.

## Options

| `OptionType` | Accepted values                                                                      |
|--------------|--------------------------------------------------------------------------------------|
| `String`     | strings                                                                              |
| `Int`        | integers                                                                             |
| `Float`      | integers and floats, resolved as floats                                              |
| `Number`     | integers and floats, resolved as given                                               |
| `Bool`       | booleans                                                                             |
| `List`       | lists, whose items may be typed (`itemType`)                                         |
| `Map`        | arrays, whose values may be typed (`itemType`)                                       |
| `Mixed`      | anything                                                                             |

`OptionDefinition` also takes `required`, `default`, `nullable`, `allowedValues`, a `validator` (a closure returning an
error message or null) and free-form `metadata` (e.g. rendering hints for a user interface).
