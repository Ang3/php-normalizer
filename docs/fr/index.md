# Cookbook PHP Normalizer

> 🇬🇧 [English version](../en/index.md)

Un normaliseur transforme une valeur sale en valeur propre — ou la rejette avec une erreur structurée.

1. [Prise en main](#prise-en-main)
2. [Référence des normaliseurs génériques](normalizers.md)
3. [Normaliseurs sur mesure](custom-normalizers.md)

## Prise en main

Un normaliseur est configuré une fois, par son constructeur, puis normalise autant de valeurs que nécessaire :

```php
use Ang3\Component\Normalizer\Email\EmailNormalizer;
use Ang3\Component\Normalizer\Multiple;

$email = new EmailNormalizer();
$email->normalize(' John Doe <John.Doe@Example.COM> '); // "john.doe@example.com"

$emails = new EmailNormalizer(multiple: Multiple::List);
$emails->normalize('a@example.com; b@example.com');    // ["a@example.com", "b@example.com"]
```

Chaque normaliseur implémente `NormalizerInterface::normalize(mixed $value): mixed` ; une valeur nulle ou vide donne null.
Les normaliseurs sont immuables : partagez-les librement, et créez-en un par configuration.

### Paramètres

Les paramètres sont des arguments nommés. Les choix fermés sont des enums, dont les valeurs sont données dans la
[référence](normalizers.md) : `Rounding::HalfUp` vaut `half_up`. Le constructeur valide les paramètres une seule fois et lève
une `InvalidParameterException` qui nomme le paramètre invalide — ou l'élément invalide d'une liste :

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

### Erreurs

Une valeur rejetée lève une `NormalizationException` :

| Méthode         | Contenu                                                                          |
|-----------------|----------------------------------------------------------------------------------|
| `errorCode()`   | Code stable : `invalid_number`, `invalid_date`, `invalid_email`…                 |
| `normalizer()`  | Classe du normaliseur.                                                           |
| `value()`       | La valeur rejetée.                                                               |
| `reason()`      | Cause, quand un code en a plusieurs (par exemple `check_digits` pour un IBAN).   |
| `details()`     | Détails structurés : `reason`, `expected`, bornes…                               |

Une valeur d'un type non supporté (un tableau donné à un normaliseur de texte) lève une `UnsupportedValueException`
(`unsupported_value`). Toutes les exceptions implémentent `ExceptionInterface`.

Beaucoup de normaliseurs acceptent `$onInvalid` (enum `OnInvalid`) : `Error` (par défaut), `Null` (la valeur invalide
devient null) ou `Pass` (la valeur nettoyée est renvoyée telle quelle) :

```php
use Ang3\Component\Normalizer\Iban\IbanNormalizer;
use Ang3\Component\Normalizer\OnInvalid;

(new IbanNormalizer(onInvalid: OnInvalid::Null))->normalize('FR76 0000'); // null
```

### Configuration

Un normaliseur ne sait pas d'où viennent ses paramètres. Pour configurer des normaliseurs à partir de données (un fichier
JSON, une base de données, un formulaire), faites correspondre les options aux arguments nommés du constructeur et les
chaînes aux enums (`Rounding::from()`), comme le fait l'intégration ETL de `ang3/php-etl-engine`.

Suite : [Référence des normaliseurs génériques](normalizers.md)
