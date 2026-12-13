# PHP Normalizer cookbook

> 🇫🇷 [Version française](../fr/index.md)

A normalizer turns a dirty value into a clean one — or rejects it with a structured error.

1. [Getting started](#getting-started)
2. [Generic normalizers reference](normalizers.md)
3. [Custom normalizers](custom-normalizers.md)

## Getting started

A normalizer is configured once, by its constructor, then normalizes any number of values:

```php
use Ang3\Component\Normalizer\Email\EmailNormalizer;
use Ang3\Component\Normalizer\Multiple;

$email = new EmailNormalizer();
$email->normalize(' John Doe <John.Doe@Example.COM> '); // "john.doe@example.com"

$emails = new EmailNormalizer(multiple: Multiple::List);
$emails->normalize('a@example.com; b@example.com');    // ["a@example.com", "b@example.com"]
```

Every normalizer implements `NormalizerInterface::normalize(mixed $value): mixed`; null and empty values are returned as
null. Normalizers are immutable: share them freely, and create one per configuration.

### Parameters

The parameters are named arguments. The closed choices are enums, whose values are given in the
[reference](normalizers.md): `Rounding::HalfUp` is `half_up`. The constructor validates the parameters once and throws an
`InvalidParameterException` naming the invalid one — or the invalid item of a list:

```php
use Ang3\Component\Normalizer\Date\DateNormalizer;
use Ang3\Component\Normalizer\Exception\InvalidParameterException;

try {
    new DateNormalizer(formats: ['Y-m-d', 42]);
} catch (InvalidParameterException $e) {
    $e->parameter(); // "formats"
    $e->path();      // "formats[1]"
}
```

### Errors

A rejected value throws a `NormalizationException`:

| Method          | Content                                                                        |
|-----------------|--------------------------------------------------------------------------------|
| `errorCode()`   | Stable code: `invalid_number`, `invalid_date`, `invalid_email`...              |
| `normalizer()`  | Class of the normalizer.                                                       |
| `value()`       | The rejected value.                                                            |
| `reason()`      | Cause, when a code has several (e.g. `check_digits` for an IBAN).              |
| `details()`     | Structured details: `reason`, `expected`, bounds...                            |

A value of an unsupported type (an array given to a text normalizer) throws an `UnsupportedValueException`
(`unsupported_value`). Every exception implements `ExceptionInterface`.

Many normalizers accept `$onInvalid` (`OnInvalid` enum): `Error` (default), `Null` (the invalid value becomes null) or
`Pass` (the cleaned value is returned unchanged):

```php
use Ang3\Component\Normalizer\Iban\IbanNormalizer;
use Ang3\Component\Normalizer\OnInvalid;

(new IbanNormalizer(onInvalid: OnInvalid::Null))->normalize('FR76 0000'); // null
```

### Configuration

A normalizer does not know where its parameters come from. To configure normalizers from data (a JSON file, a database,
a form), map the options to the named arguments of the constructor and the strings to the enums (`Rounding::from()`), as
the ETL integration of `ang3/php-etl-engine` does.

Next: [Generic normalizers reference](normalizers.md)
