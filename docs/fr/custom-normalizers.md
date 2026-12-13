# Normaliseurs sur mesure

> 🇬🇧 [English version](../en/custom-normalizers.md) · [← Cookbook](index.md)

## Écrire un normaliseur

Implémentez `NormalizerInterface`, en général en étendant `AbstractNormalizer` pour ses utilitaires. Les paramètres sont
des arguments du constructeur, validés une seule fois :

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

        // Les valeurs sales d'abord : espaces Unicode, caractères invisibles
        $code = preg_replace('/\s+/', '', StringHelper::normalizeSpaces($this->stringify($value))) ?? '';

        if ('' === $code) {
            return null;
        }

        // Un tableur supprime les zéros initiaux : "1000" est "01000"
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

- **Paramètres** : arguments nommés du constructeur, en lecture seule, avec des valeurs par défaut quand c'est possible ;
  des **enums** pour les choix fermés (leurs valeurs sont celles que donne une configuration) ; validés par le
  constructeur (`InvalidParameterException`).
- **Une valeur nulle ou vide** donne null.
- **Nettoyer avant d'analyser** : les valeurs viennent de tiers. Utilisez `StringHelper` (ci-dessous).
- **Immuables et sans état** : aucun cache qui grossit avec les données, pour que des millions de valeurs gardent une
  mémoire constante.
- **Erreurs** : `$this->invalid($value, $code, $message, $details)` construit une `NormalizationException` qui porte la
  classe du normaliseur. Donnez un code stable, un `reason` quand le code a plusieurs causes, et une valeur `expected`.
- **`$onInvalid`** (enum `OnInvalid`) : proposez-le quand rejeter une valeur n'est pas toujours souhaité.
- **Les données qui évoluent dans le temps** (pays, devises, plans de numérotation…) viennent d'une bibliothèque
  maintenue, jamais d'une table copiée dans le code.

## Utilitaires

`AbstractNormalizer` fournit :

| Utilitaire                                                | Rôle                                                                   |
|-----------------------------------------------------------|------------------------------------------------------------------------|
| `stringify($value)`                                       | Scalaire ou `Stringable` en chaîne (booléens en `1`/`0`) ; `UnsupportedValueException` sinon. |
| `invalid($value, $code, $message, $details)`              | La `NormalizationException` d'une valeur rejetée.                      |
| `check($condition, $parameter, $message)`                  | Lève une `InvalidParameterException` si la condition est fausse.       |
| `assertStringList()`, `assertIntList()`, `assertStringMap()` | Contrôlent les éléments d'un paramètre tableau, avec leur chemin (`formats[1]`). |
| `assertRegex()`, `assertTimezone()`                        | Contrôlent un paramètre expression régulière ou fuseau horaire.        |

`StringHelper` (statique) nettoie le texte : `normalizeSpaces()` (espaces Unicode en espaces, caractères invisibles
retirés), `normalizePunctuation()` (guillemets, tirets et signes moins typographiques), `removeAccents()`, `toAscii()`
(symfony/string), `isUtf8()`,
`convertToUtf8()`, `stripInvalidUtf8()`, et les versions multioctets `upper()`, `lower()`, `capitalize()`, `title()`.
