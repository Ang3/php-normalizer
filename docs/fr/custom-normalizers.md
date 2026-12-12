# Normaliseurs sur mesure

> 🇬🇧 [English version](../en/custom-normalizers.md) · [← Cookbook](index.md)

## Écrire un normaliseur

Étendez `AbstractNormalizer` : il résout les options une fois par jeu d'options, puis appelle `process()` avec les
options résolues.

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

        // Les valeurs sales d'abord : espaces Unicode, caractères invisibles
        $code = preg_replace('/\s+/', '', StringHelper::normalizeSpaces($this->stringify($value))) ?? '';

        if ('' === $code) {
            return null;
        }

        $length = self::intOption($options, 'length');
        // Un tableur supprime les zéros initiaux : "1000" est "01000"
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

- **Une valeur nulle ou vide** donne null.
- **Nettoyer avant d'analyser** : les valeurs viennent de tiers. Utilisez `StringHelper` (ci-dessous).
- **Sans état** : aucun cache qui grossit avec les données, pour que des millions de valeurs gardent une mémoire
  constante. Un cache borné par la configuration (par exemple par jeu d'options) convient.
- **Erreurs** : `$this->invalid($value, $code, $message, $details)` construit une `NormalizationException` qui porte le nom
  du normaliseur. Donnez un code stable, un `reason` quand le code a plusieurs causes, et une valeur `expected`.
- **`on_invalid`** : proposez `error`, `null` et `pass` quand rejeter une valeur n'est pas toujours souhaité.
- **Les données qui évoluent dans le temps** (pays, devises, plans de numérotation…) viennent d'une bibliothèque
  maintenue, jamais d'une table copiée dans le code.

## Utilitaires

`AbstractNormalizer` fournit :

| Utilitaire                                               | Rôle                                                                   |
|----------------------------------------------------------|------------------------------------------------------------------------|
| `stringify($value)`                                      | Scalaire ou `Stringable` en chaîne (booléens en `1`/`0`) ; `UnsupportedValueException` sinon. |
| `invalid($value, $code, $message, $details)`             | La `NormalizationException` d'une valeur rejetée.                      |
| `boolOption()`, `stringOption()`, `intOption()`…         | Accès typé aux options résolues (`OptionsAccessorTrait`).              |
| `regexValidator()`, `timezoneValidator()`                | Validateurs d'options expression régulière et fuseau horaire.          |

`StringHelper` (statique) nettoie le texte : `normalizeSpaces()` (espaces Unicode en espaces, caractères invisibles
retirés), `normalizePunctuation()` (guillemets, tirets et signes moins typographiques), `removeAccents()`, `isUtf8()`,
`convertToUtf8()`, `stripInvalidUtf8()`, et les versions multioctets `upper()`, `lower()`, `capitalize()`, `title()`.

Un normaliseur qui n'étend pas `AbstractNormalizer` implémente `NormalizerInterface` et résout lui-même ses options avec
`$this->optionsSchema()->resolve($options)`.

## Options

| `OptionType` | Valeurs acceptées                                                                     |
|--------------|---------------------------------------------------------------------------------------|
| `String`     | chaînes                                                                               |
| `Int`        | entiers                                                                               |
| `Float`      | entiers et flottants, résolus en flottants                                            |
| `Number`     | entiers et flottants, résolus tels quels                                              |
| `Bool`       | booléens                                                                              |
| `List`       | listes, dont les éléments peuvent être typés (`itemType`)                             |
| `Map`        | tableaux, dont les valeurs peuvent être typées (`itemType`)                           |
| `Mixed`      | tout                                                                                  |

`OptionDefinition` accepte aussi `required`, `default`, `nullable`, `allowedValues`, un `validator` (une closure qui
renvoie un message d'erreur ou null) et des `metadata` libres (par exemple des indications d'affichage pour une interface).
