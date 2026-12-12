# Cookbook PHP Normalizer

> 🇬🇧 [English version](../en/index.md)

Un normaliseur transforme une valeur sale en valeur propre — ou la rejette avec une erreur structurée.

1. [Prise en main](#prise-en-main)
2. [Référence des normaliseurs génériques](normalizers.md)
3. [Normaliseurs sur mesure](custom-normalizers.md)

## Prise en main

Chaque normaliseur implémente `NormalizerInterface` :

| Méthode                                   | Rôle                                                                  |
|-------------------------------------------|-----------------------------------------------------------------------|
| `name(): string`                          | Nom unique, par exemple `email`.                                      |
| `optionsSchema(): OptionsSchema`          | Options déclarées : types, valeurs par défaut, valeurs permises, validateurs. |
| `normalize(mixed $value, array $options)` | La valeur normalisée ; null pour une valeur nulle ou vide.           |

```php
use Ang3\Component\Normalizer\Generic\EmailNormalizer;

$email = new EmailNormalizer();
$email->normalize(' John Doe <John.Doe@Example.COM> ');                // "john.doe@example.com"
$email->normalize('a@example.com; b@example.com', ['multiple' => 'list']); // ["a@example.com", "b@example.com"]
```

Les options sont résolues une fois par jeu d'options : normaliser des millions de valeurs avec les mêmes options ne coûte
qu'une résolution.

### Registre

`GenericNormalizers::registry()` renvoie un `NormalizerRegistry` contenant les normaliseurs génériques, pour normaliser avec
des normaliseurs choisis par une configuration :

```php
use Ang3\Component\Normalizer\Generic\GenericNormalizers;

$registry = GenericNormalizers::registry();
$registry->add(new MyNormalizer());
$registry->normalize('iban', 'fr76 3000 6000 0112 3456 7890 189'); // "FR7630006000011234567890189"
```

### Options

Des options invalides lèvent une `InvalidOptionsException` qui contient **toutes** les violations, chacune avec son chemin,
un code stable (`unknown_option`, `missing_option`, `invalid_option_type`, `invalid_option_value`) et un message :

```php
try {
    $registry->normalize('date', '2024-01-15', ['formats' => ['Y-m-d', 42], 'unknown' => true]);
} catch (InvalidOptionsException $e) {
    foreach ($e->violations() as $violation) {
        echo $violation->path, ' : ', $violation->message, "\n"; // "unknown : …", "formats[1] : …"
    }
}
```

Le schéma décrit aussi les options (`OptionDefinition` : nom, type, type des éléments, valeur par défaut, valeurs
permises, `metadata` libres), par exemple pour construire un formulaire de configuration.

### Erreurs

Une valeur rejetée lève une `NormalizationException` :

| Méthode         | Contenu                                                                          |
|-----------------|----------------------------------------------------------------------------------|
| `errorCode()`   | Code stable : `invalid_number`, `invalid_date`, `invalid_email`…                 |
| `normalizer()`  | Nom du normaliseur.                                                              |
| `value()`       | La valeur rejetée.                                                               |
| `reason()`      | Cause, quand un code en a plusieurs (par exemple `check_digits` pour un IBAN).   |
| `details()`     | Détails structurés : `reason`, `expected`, bornes…                               |

Une valeur d'un type non supporté (un tableau donné à un normaliseur de texte) lève une `UnsupportedValueException`
(`unsupported_value`). Toutes les exceptions implémentent `ExceptionInterface`.

Beaucoup de normaliseurs acceptent `on_invalid` : `error` (par défaut), `null` (la valeur invalide devient null) ou
`pass` (la valeur nettoyée est renvoyée telle quelle).

Suite : [Référence des normaliseurs génériques](normalizers.md)
