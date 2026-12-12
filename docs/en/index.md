# PHP Normalizer cookbook

> 🇫🇷 [Version française](../fr/index.md)

A normalizer turns one dirty value into a clean one — or rejects it with a structured error.

1. [Getting started](#getting-started)
2. [Generic normalizers reference](normalizers.md)
3. [Custom normalizers](custom-normalizers.md)

## Getting started

Every normalizer implements `NormalizerInterface`:

| Method                                    | Role                                                               |
|-------------------------------------------|--------------------------------------------------------------------|
| `name(): string`                          | Unique name, e.g. `email`.                                         |
| `optionsSchema(): OptionsSchema`          | Declared options: types, defaults, allowed values, validators.     |
| `normalize(mixed $value, array $options)` | The normalized value; null for null and empty values.             |

```php
use Ang3\Component\Normalizer\Generic\EmailNormalizer;

$email = new EmailNormalizer();
$email->normalize(' John Doe <John.Doe@Example.COM> ');                // "john.doe@example.com"
$email->normalize('a@example.com; b@example.com', ['multiple' => 'list']); // ["a@example.com", "b@example.com"]
```

The options are resolved once per set of options: normalizing millions of values with the same options costs one
resolution.

### Registry

`GenericNormalizers::registry()` returns a `NormalizerRegistry` holding the generic normalizers, to normalize with
normalizers chosen by a configuration:

```php
use Ang3\Component\Normalizer\Generic\GenericNormalizers;

$registry = GenericNormalizers::registry();
$registry->add(new MyNormalizer());
$registry->normalize('iban', 'fr76 3000 6000 0112 3456 7890 189'); // "FR7630006000011234567890189"
```

### Options

Invalid options throw an `InvalidOptionsException` holding **every** violation, each with its path, a stable code
(`unknown_option`, `missing_option`, `invalid_option_type`, `invalid_option_value`) and a message:

```php
try {
    $registry->normalize('date', '2024-01-15', ['formats' => ['Y-m-d', 42], 'unknown' => true]);
} catch (InvalidOptionsException $e) {
    foreach ($e->violations() as $violation) {
        echo $violation->path, ': ', $violation->message, "\n"; // "unknown: ...", "formats[1]: ..."
    }
}
```

The schema also describes the options (`OptionDefinition`: name, type, item type, default, allowed values, free-form
`metadata`), e.g. to build a configuration form.

### Errors

A rejected value throws a `NormalizationException`:

| Method          | Content                                                                        |
|-----------------|--------------------------------------------------------------------------------|
| `errorCode()`   | Stable code: `invalid_number`, `invalid_date`, `invalid_email`...              |
| `normalizer()`  | Name of the normalizer.                                                        |
| `value()`       | The rejected value.                                                            |
| `reason()`      | Cause, when a code has several (e.g. `check_digits` for an IBAN).              |
| `details()`     | Structured details: `reason`, `expected`, bounds...                            |

A value of an unsupported type (an array given to a text normalizer) throws an `UnsupportedValueException`
(`unsupported_value`). Every exception implements `ExceptionInterface`.

Many normalizers accept `on_invalid`: `error` (default), `null` (the invalid value becomes null) or `pass` (the cleaned
value is returned unchanged).

Next: [Generic normalizers reference](normalizers.md)
