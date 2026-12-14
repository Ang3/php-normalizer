# Référence des normaliseurs génériques

> 🇬🇧 [English version](../en/normalizers.md) · [← Cookbook](index.md)

Le paquet fournit les normaliseurs génériques, construits sur des bibliothèques maintenues quand elles existent
(symfony/string, egulias/email-validator, globalcitizen/php-iban). Chacun vit dans son propre namespace avec ses enums (par
exemple `Ang3\Component\Normalizer\Number\NumberNormalizer` et `Number\Rounding`) et reçoit ses paramètres dans son
constructeur : `new NumberNormalizer(decimalSeparator: DecimalSeparator::Comma)`. Les valeurs des enums sont données dans les
descriptions.

Sauf mention contraire, **une valeur nulle ou vide donne null**, et les erreurs sont des `NormalizationException` portant
un code stable (`errorCode()`) et des détails structurés (`details()` : `expected`, `reason`…).

| Normaliseur                       | Rôle                                                 |
|-----------------------------------|------------------------------------------------------|
| [`CleanNormalizer`](#cleannormalizer)                 | Nettoyer un texte                                    |
| [`CaseNormalizer`](#casenormalizer)                   | Changer la casse                                     |
| [`MapNormalizer`](#mapnormalizer)                     | Table de correspondance                              |
| [`RegexExtractNormalizer`](#regexextractnormalizer) | Extraire une partie avec une expression régulière    |
| [`RegexReplaceNormalizer`](#regexreplacenormalizer) | Remplacer avec une expression régulière              |
| [`NumberNormalizer`](#numbernormalizer)               | Lire un nombre (exact, toutes notations)             |
| [`BooleanNormalizer`](#booleannormalizer)             | Lire un booléen                                      |
| [`DateNormalizer`](#datenormalizer)                   | Lire une date, une date-heure ou une heure           |
| [`EmailNormalizer`](#emailnormalizer)                 | Nettoyer et valider des adresses email               |
| [`IbanNormalizer`](#ibannormalizer)                   | Nettoyer et valider un IBAN                          |
| [`BicNormalizer`](#bicnormalizer)                     | Nettoyer et valider un BIC                           |
| [`UrlNormalizer`](#urlnormalizer)                     | Nettoyer et valider une URL                          |
| [`UuidNormalizer`](#uuidnormalizer)                   | Nettoyer et valider un UUID                          |
| [`SplitNormalizer`](#splitnormalizer)                 | Découper un texte                                    |
| [`TruncateNormalizer`](#truncatenormalizer)           | Limiter la longueur d'un texte                       |
| [`PadNormalizer`](#padnormalizer)                     | Compléter une valeur jusqu'à une longueur minimale   |
| [`ReplaceNormalizer`](#replacenormalizer)             | Remplacer des sous-chaînes                           |
| [`AsciiNormalizer`](#asciinormalizer)                 | Translittérer en ASCII                               |
| [`KeepCharactersNormalizer`](#keepcharactersnormalizer) | Ne garder que les chiffres, les lettres…         |
| [`JsonNormalizer`](#jsonnormalizer)                   | Décoder ou encoder du JSON                           |
| [`HashNormalizer`](#hashnormalizer)                   | Hacher une valeur                                    |

---

## CleanNormalizer

Convertit les scalaires et les objets `Stringable` en chaîne, puis les nettoie.

| Paramètre | Type | Défaut | Description |
|---|---|---|---|
| `$invalidUtf8` | `InvalidUtf8` | `InvalidUtf8::Convert` | Valeur qui n'est pas en UTF-8 valide : `convert` (depuis `$sourceEncoding`), `strip` (octets invalides retirés) ou `keep`. |
| `$sourceEncoding` | `string` | `'Windows-1252'` | Encodage des valeurs invalides à convertir, parmi `mb_list_encodings()` (contrôlé par le constructeur). |
| `$trim` | `bool` | `true` | Retirer les espaces en début et fin. |
| `$characters` | `string` | `" \t\n\r\0\x0B"` | Caractères retirés par `trim`. |
| `$unicodeSpaces` | `bool` | `true` | Remplacer les espaces Unicode (insécable, fine…) par des espaces simples et retirer les caractères invisibles (largeur nulle, BOM, trait d'union conditionnel). |
| `$normalizePunctuation` | `bool` | `false` | Remplacer les guillemets, tirets, signes moins et points de suspension typographiques par leur équivalent simple. |
| `$removeControlCharacters` | `bool` | `false` | Retirer les caractères de contrôle (tabulations et retours à la ligne conservés). |
| `$removeLineBreaks` | `bool` | `false` | Remplacer les retours à la ligne par des espaces. |
| `$collapseWhitespace` | `bool` | `false` | Remplacer toute suite d'espaces par un seul espace. |
| `$stripLeadingApostrophe` | `bool` | `false` | Retirer l'apostrophe que les tableurs placent devant les valeurs gardées en texte (`'0123`). |
| `$nullValues` | `list<string>` | `[]` | Valeurs signifiant « pas de valeur » (par exemple `["N/A", "NULL", "-"]`), renvoyées en null. |
| `$nullValuesCaseSensitive` | `bool` | `false` | Comparaison sensible à la casse pour ces valeurs. |
| `$emptyToNull` | `bool` | `true` | Renvoyer null pour un résultat vide. |

Erreurs : `unsupported_value` pour les tableaux et les objets.

## CaseNormalizer

| Paramètre | Type | Défaut | Description |
|---|---|---|---|
| `$mode` | `CaseMode` | *obligatoire* | `upper`, `lower`, `title`, `sentence` (minuscules puis première lettre en majuscule) ou `capitalize` (première lettre seulement). |
| `$titleDelimiters` | `string` | `" \t-'’"` | Caractères après lesquels une lettre passe en majuscule en mode `title`. |

`"JEAN-PIERRE d'ORMESSON"` en mode `title` donne `"Jean-Pierre D'Ormesson"`. Gère les caractères accentués si
`ext-mbstring` est chargée.



## MapNormalizer

| Paramètre | Type | Défaut | Description |
|---|---|---|---|
| `$map` | `array<array-key, mixed>` | *obligatoire* | Table de correspondance, valeur source → valeur cible. |
| `$unknown` | `UnknownValue` | `UnknownValue::Error` | Valeur absente de la table : `error`, `pass` (inchangée), `default` ou `null`. |
| `$default` | `mixed` | `null` | Valeur renvoyée quand `unknown` vaut `default`. |
| `$caseSensitive` | `bool` | `false` | Comparaison sensible à la casse. |
| `$trim` | `bool` | `true` | Retirer les espaces (et réduire les espaces internes) avant de comparer. |
| `$ignoreAccents` | `bool` | `false` | Comparaison insensible aux accents (`Detail` correspond à `Détail`). |

Les clés sont comparées en tant que chaînes. Erreurs : `unmapped_value`.

## RegexExtractNormalizer

| Paramètre | Type | Défaut | Description |
|---|---|---|---|
| `$pattern` | `string` | *obligatoire* | Expression régulière, contrôlée avant le traitement. |
| `$group` | `int|string` | `0` | Position ou nom du groupe capturant (0 : toute la correspondance). |
| `$onNoMatch` | `OnInvalid` | `OnInvalid::Error` | `error`, `null` ou `pass` (inchangée). |
| `$trim` | `bool` | `true` | Retirer les espaces de la valeur extraite. |
| `$emptyToNull` | `bool` | `true` | Renvoyer null pour une extraction vide. |

```php
// "75001 PARIS" → "75001"
new RegexExtractNormalizer(pattern: '/^\s*(\d{5})/', group: 1);
```

Erreurs : `pattern_mismatch`.

## RegexReplaceNormalizer

| Paramètre | Type | Défaut | Description |
|---|---|---|---|
| `$pattern` | `string` | *obligatoire* | Expression régulière, contrôlée avant le traitement. |
| `$replacement` | `string` | `''` | Remplacement, peut utiliser `$1`, `${name}`… |
| `$limit` | `int` | `-1` | Nombre maximal de remplacements (-1 : sans limite). |

## NumberNormalizer

Lit un nombre écrit dans n'importe quelle notation courante. **Les calculs se font sur les chiffres, jamais en passant
par un flottant** : `"19,99"` avec 2 unités mineures donne toujours `1999`.

| Paramètre | Type | Défaut | Description |
|---|---|---|---|
| `$decimalSeparator` | `DecimalSeparator` | `DecimalSeparator::Dot` | `.`, `,` ou `auto` (voir ci-dessous). |
| `$thousandsSeparators` | `list<string>` | `[]` | Caractères retirés du nombre, par exemple `[","]` ou `["'"]`. |
| `$stripWhitespace` | `bool` | `true` | Retirer tous les espaces, Unicode compris (`"1 234"`). |
| `$stripCharacters` | `list<string>` | `[]` | Autres caractères à retirer, par exemple `["%"]`. |
| `$allowLeadingPlus` | `bool` | `true` | Accepter `+12`. |
| `$allowTrailingMinus` | `bool` | `false` | Accepter `12-` comme -12 (signe moins après le nombre, exports de certains ERP). |
| `$allowParentheses` | `bool` | `false` | Accepter `(12)` comme -12 (notation comptable : états financiers, format « Comptabilité » des tableurs). |
| `$allowNegative` | `bool` | `true` | Refuser les nombres négatifs si false. |
| `$allowExponent` | `bool` | `false` | Accepter `1.5E3` (exposants de -400 à 400). |
| `$inputScale` | `int` | `0` | Nombre de décimales implicites de l'entrée : avec 2, `"1999"` vaut 19,99. |
| `$minorUnits` | `?int` | `null` | Renvoyer un entier avec ce nombre de décimales implicites (virgule fixe) : avec 3, `"1,25"` donne `1250`. |
| `$precision` | `?int` | `null` | Nombre de décimales du résultat. |
| `$rounding` | `Rounding` | `Rounding::Error` | Quand des chiffres doivent être supprimés : `error`, `half_up` (demi à l'opposé de zéro), `half_even`, `down` (vers zéro), `up` (à l'opposé de zéro). |
| `$output` | `NumberOutput` | `NumberOutput::Auto` | `auto` (entier sans décimale, flottant sinon), `int`, `float` ou `string` (chaîne décimale exacte). Ignoré avec `$minorUnits`. |
| `$min`, `$max` | `int\|float\|null` | `null` | Bornes de la valeur lue (en unités principales). |

Séparateur décimal `auto` : si `.` et `,` sont tous deux présents, le dernier est le séparateur décimal (`1.234,56`) ; un
séparateur unique présent plusieurs fois est un séparateur de milliers (`1.234.567`), présent une seule fois il est
décimal (`12,5` — donc `1,234` vaut 1,234 : préférez un séparateur explicite quand vous le connaissez).

Les signes moins et tirets typographiques (`−12`, `– 12`) sont lus comme des signes moins, les apostrophes typographiques
comme des apostrophes, et une valeur qui n'est pas en UTF-8 valide est lue en Windows-1252.

**Les notations comptables** sont désactivées par défaut, car elles changent le signe d'une valeur écrite sans signe
moins : un nombre entre parenthèses `(12,50)` (états financiers, format « Comptabilité » des tableurs) et un nombre suivi
d'un signe moins `12,50-` (exports de certains ERP) sont invalides, sauf si `$allowParentheses` ou `$allowTrailingMinus`
les active pour une source qui les utilise ; tous deux donnent alors -12.5.

Une valeur vide donne null ; une valeur faite uniquement de caractères retirés (`%`) est invalide. Une devise n'est pas
retirée : un montant avec sa devise (`12,50 €`) est invalide, et relève d'un normaliseur de montants
(`ang3/php-money-normalizer`). Erreurs :
`invalid_number` (avec `expected`, `min`, `max` ou `decimals` dans les détails).

```php
// "1,25" (kilogrammes) → 1250 (grammes, un entier)
new NumberNormalizer(decimalSeparator: DecimalSeparator::Comma, minorUnits: 3);
// "1250" (grammes dans le fichier) → 1.25 (kilogrammes)
new NumberNormalizer(inputScale: 3);
// "12,5 %" → 12.5
new NumberNormalizer(decimalSeparator: DecimalSeparator::Comma, stripCharacters: ['%']);
// "2.345" → 2.35
new NumberNormalizer(precision: 2, rounding: Rounding::HalfUp);
// "(12,50)" et "12,50-" → -12.5 (source comptable)
new NumberNormalizer(decimalSeparator: DecimalSeparator::Comma, allowParentheses: true, allowTrailingMinus: true);
```

## BooleanNormalizer

| Paramètre | Type | Défaut | Description |
|---|---|---|---|
| `$trueValues` | `list<string>` | `['1', 'true', 'yes', 'y', 'on']` | Valeurs lues comme vraies. |
| `$falseValues` | `list<string>` | `['0', 'false', 'no', 'n', 'off']` | Valeurs lues comme fausses. |
| `$caseSensitive` | `bool` | `false` | Comparaison sensible à la casse. |
| `$ignoreAccents` | `bool` | `false` | Comparaison insensible aux accents. |
| `$empty` | `BooleanFallback` | `BooleanFallback::Null` | Valeur vide : `null`, `false` ou `error`. |
| `$unknown` | `BooleanFallback` | `BooleanFallback::Error` | Valeur inconnue : `error`, `null` ou `false`. |

Les booléens sont renvoyés tels quels. Erreurs : `invalid_boolean`.

## DateNormalizer

Lit des dates et des dates-heures. Renvoie un `DateTimeImmutable` par défaut.

| Paramètre | Type | Défaut | Description |
|---|---|---|---|
| `$formats` | `list<string>` | `[]` | Formats de date PHP essayés dans l'ordre, avec ou sans heure : `d/m/Y`, `d/m/Y H:i`, `d/m/Y H:i:s`, `Y-m-d\TH:i:sP`, `Ymd`, `d.m.y`, `j F Y`… |
| `$timezone` | `string` | `'UTC'` | Fuseau horaire des valeurs sans décalage explicite. |
| `$outputTimezone` | `?string` | `null` | Fuseau horaire vers lequel le résultat est converti. |
| `$time` | `TimeOfDay` | `TimeOfDay::Keep` | Forcer l'heure : `keep`, `start_of_day`, `end_of_day`, `noon`, ou `fixed` (avec `$fixedTime`). |
| `$fixedTime` | `?string` | `null` | L'heure `HH:MM[:SS]`, obligatoire avec `TimeOfDay::Fixed` et seulement avec lui. |
| `$strict` | `bool` | `true` | Refuser les dates débordantes (`31/02/2024`, `15/13/2024`). |
| `$replacements` | `array<string, string>` | `[]` | Remplacements insensibles à la casse appliqués d'abord, par exemple les mois en français `{"janvier": "January"}`. |
| `$nativeFallback` | `bool` | `false` | Essayer en dernier l'analyse libre de PHP (`"2024-01-15 10:00"`, `"next monday"`). |
| `$spreadsheetSerial` | `?SpreadsheetSystem` | `null` | Lire les nombres comme des numéros de série de tableur : `1900` (Excel par défaut) ou `1904` (anciens classeurs Mac). La partie décimale est l'heure. Sous 1 (1900) ou 0 (1904), une valeur n'est qu'une heure : rejetée. |
| `$min`, `$max` | `?string` | `null` | Bornes, toute date comprise par PHP (`"1900-01-01"`, `"+10 years"`). |
| `$output` | `DateOutput` | `DateOutput::DateTime` | `datetime` (`DateTimeImmutable`), `string` ou `timestamp`. |
| `$outputFormat` | `string` | `\DateTimeInterface::ATOM` | Format de la sortie `string`. |

Bon à savoir :

- Les valeurs sont nettoyées avant l'analyse : octets UTF-8 invalides, espaces Unicode et caractères invisibles, tirets
  typographiques, espaces répétés, espaces autour des séparateurs entre chiffres (`15 / 01 / 2024`).
- Les parties absentes d'un format sont **remises à zéro** : `15/01/2024` avec `d/m/Y` donne `2024-01-15 00:00:00`, jamais
  l'heure courante.
- Les entiers sont lus comme des chaînes (`20240115` avec `Ymd`), sauf si `$spreadsheetSerial` est renseigné.
- Les valeurs `DateTimeInterface` sont utilisées telles quelles (utile quand un lecteur de tableur renvoie déjà des dates).
- `time` est appliqué après la conversion vers `$outputTimezone`.

Une valeur vide donne null. Erreurs : `invalid_date` (avec les formats attendus `expected`, `min` ou `max` dans les détails).

```php
// "15/01/2024" ou "15/01/2024 14:30", heure de Paris
new DateNormalizer(formats: ['d/m/Y H:i', 'd/m/Y'], timezone: 'Europe/Paris');
// cellule Excel exportée en nombre : 45306.75 → 2024-01-15 18:00
new DateNormalizer(spreadsheetSerial: SpreadsheetSystem::Windows);
```


## EmailNormalizer

Retire les décorations (`mailto:`, nom affiché `John Doe <john@example.com>`, chevrons, guillemets, ponctuation, espaces
Unicode) et valide selon les RFC avec egulias/email-validator, sans avertissement : les parties locales entre guillemets,
les adresses IP et les domaines sans point (`john@localhost`) sont rejetés. Aucune vérification DNS : un appel réseau par
valeur n'a pas sa place dans une normalisation de masse.

| Paramètre | Type | Défaut | Description |
|---|---|---|---|
| `$lowercase` | `EmailLowercase` | `EmailLowercase::All` | `all`, `domain` (la partie locale est conservée) ou `none`. |
| `$allowUnicode` | `bool` | `true` | Accepter les adresses internationalisées (`élodie@exämple.fr`). |
| `$multiple` | `Multiple` | `Multiple::Error` | Plusieurs adresses dans une valeur : `error`, `first` ou `list` (renvoie une liste). |
| `$separators` | `list<string>` | `[';', ',', ' ', '|']` | Séparateurs entre plusieurs adresses. |
| `$onInvalid` | `OnInvalid` | `OnInvalid::Error` | `error`, `null` ou `pass` (la valeur nettoyée). |

Erreurs : `invalid_email`.

## IbanNormalizer

Nettoie (espaces, tirets, points, préfixe `IBAN`, casse) et valide selon le registre IBAN de SWIFT maintenu par
globalcitizen/php-iban : le pays, la longueur et le format de chaque pays, et la clé de contrôle.

| Paramètre | Type | Défaut | Description |
|---|---|---|---|
| `$countries` | `list<string>` | `[]` | Pays acceptés (tous par défaut). |
| `$format` | `IbanFormat` | `IbanFormat::Compact` | `compact` ou `print` (groupes de quatre caractères). |
| `$onInvalid` | `OnInvalid` | `OnInvalid::Error` | `error`, `null` ou `pass` (la valeur nettoyée). |

Erreurs : `invalid_iban`, avec le `country` et le motif `reason` dans les détails : `structure`, `unknown_country`,
`country_not_accepted`, `registry` (longueur ou format du pays) ou `check_digits`. Pour les deux derniers, `suggestions`
liste les IBAN qu'un caractère mal saisi donnerait (par exemple une lettre `O` pour un zéro), pour aider à corriger la valeur.

## BicNormalizer

Nettoie (espaces, préfixe `BIC` / `SWIFT`, casse) et valide (ISO 9362, 8 ou 11 caractères).

| Paramètre | Type | Défaut | Description |
|---|---|---|---|
| `$countries` | `list<string>` | `[]` | Pays acceptés. |
| `$length` | `BicLength` | `BicLength::Keep` | `keep`, `8` (l'agence `XXX` du siège est retirée) ou `11` (complété par `XXX`). |
| `$onInvalid` | `OnInvalid` | `OnInvalid::Error` | `error`, `null` ou `pass`. |

Erreurs : `invalid_bic`, avec le motif (`reason` : `structure` ou `country_not_accepted`) dans les détails.

## UrlNormalizer

| Paramètre | Type | Défaut | Description |
|---|---|---|---|
| `$defaultScheme` | `?string` | `'https'` | Protocole ajouté à une valeur qui n'en a pas (null pour l'exiger). |
| `$schemes` | `list<string>` | `['http', 'https']` | Protocoles acceptés. |
| `$lowercaseHost` | `bool` | `true` | Mettre le protocole et l'hôte en minuscules (jamais le chemin). |
| `$onInvalid` | `OnInvalid` | `OnInvalid::Error` | `error`, `null` ou `pass`. |

Erreurs : `invalid_url`.

## UuidNormalizer

Accepte les UUID avec ou sans tirets, accolades ou préfixe `urn:uuid:`, et renvoie la forme canonique.

| Paramètre | Type | Défaut | Description |
|---|---|---|---|
| `$case` | `UuidCase` | `UuidCase::Lower` | `lower` ou `upper`. |
| `$versions` | `list<int>` | `[]` | Versions acceptées (toutes par défaut). |
| `$onInvalid` | `OnInvalid` | `OnInvalid::Error` | `error`, `null` ou `pass`. |

Erreurs : `invalid_uuid`.

## SplitNormalizer

| Paramètre | Type | Défaut | Description |
|---|---|---|---|
| `$separators` | `list<string>` | `[',', ';', '|']` | Séparateurs. |
| `$pattern` | `?string` | `null` | Expression régulière, à la place des séparateurs. |
| `$trim` | `bool` | `true` | Retirer les espaces des parties. |
| `$removeEmpty` | `bool` | `true` | Retirer les parties vides. |
| `$index` | `?int` | `null` | Ne renvoyer qu'une partie (0 : la première, -1 : la dernière ; null si absente) ; sinon la liste. |


## TruncateNormalizer

| Paramètre | Type | Défaut | Description |
|---|---|---|---|
| `$maxLength` | `int` | *obligatoire* | Longueur maximale, en caractères. |
| `$ellipsis` | `string` | `''` | Ajouté à une valeur tronquée, compté dans la longueur. |
| `$wordBoundary` | `bool` | `false` | Couper à la fin du dernier mot entier. |

## PadNormalizer

Complète une valeur jusqu'à une longueur minimale, par exemple les codes dont un tableur a perdu les zéros de tête
(`1000` → `01000`). Une valeur plus longue n'est jamais tronquée.

| Paramètre | Type | Défaut | Description |
|---|---|---|---|
| `$length` | `int` | *obligatoire* | Longueur minimale. |
| `$character` | `string` | `'0'` | Caractère de complément. |
| `$side` | `PadSide` | `PadSide::Left` | `left` ou `right`. |

## ReplaceNormalizer

Remplace des sous-chaînes, dans l'ordre, sans expression régulière (`RegexReplaceNormalizer` pour des motifs, `MapNormalizer` pour des
valeurs entières).

| Paramètre | Type | Défaut | Description |
|---|---|---|---|
| `$replacements` | `array<string, string>` | *obligatoire* | Par exemple `{"Av.": "Avenue"}`. |
| `$caseSensitive` | `bool` | `true` | Recherche sensible à la casse. |

## AsciiNormalizer

Translittère en ASCII avec symfony/string (`Élodie Œuvre` → `Elodie OEuvre`, `ß` → `ss`, `€` → `EUR`), ponctuation
typographique normalisée. Avec ext-intl, les écritures non latines sont aussi translittérées (`Москва` → `Moskva`).

Les caractères sans translittération sont remplacés par `$replacement` (`?`) par défaut, pour que la perte reste
visible : `RemainingCharacters::Remove` les supprime sans trace, `Keep` les laisse.

| Paramètre | Type | Défaut | Description |
|---|---|---|---|
| `$remaining` | `RemainingCharacters` | `RemainingCharacters::Replace` | Caractères toujours hors ASCII (emojis, écritures non latines sans ext-intl) : `replace` (perte visible), `remove` ou `keep`. |
| `$replacement` | `string` | `'?'` | Remplacement des caractères restants. |

## KeepCharactersNormalizer

| Paramètre | Type | Défaut | Description |
|---|---|---|---|
| `$keep` | `CharacterSet` | *obligatoire* | `digits` (chiffres ASCII), `letters` (tout alphabet, avec leurs signes diacritiques combinants) ou `alphanumeric`. |
| `$extra` | `string` | `''` | Autres caractères à garder, par exemple `+` ou `-`. |
| `$emptyToNull` | `bool` | `true` | Renvoyer null quand rien n'est gardé. |

## JsonNormalizer

| Paramètre | Type | Défaut | Description |
|---|---|---|---|
| `$mode` | `JsonMode` | `JsonMode::Decode` | `decode` ou `encode`. |
| `$path` | `?string` | `null` | Au décodage, la valeur à extraire (`address.city` ; null si absente). |
| `$onInvalid` | `OnInvalid` | `OnInvalid::Error` | `error`, `null` ou `pass`. |

Erreurs : `invalid_json`.

## HashNormalizer

| Paramètre | Type | Défaut | Description |
|---|---|---|---|
| `$algorithm` | `string` | `'sha256'` | N'importe quel algorithme de `hash_algos()`, ou de `hash_hmac_algos()` avec une `$key`. |
| `$key` | `?string` | `null` | Clé HMAC : recommandée pour pseudonymiser, un hash simple d'une valeur devinable peut être inversé. |

## Autres normaliseurs

Ce qui nécessite des bibliothèques plus lourdes ou des données qui évoluent est fourni par des paquets séparés :

| Paquet                               | Fournit                                                                         |
|--------------------------------------|---------------------------------------------------------------------------------|
| `ang3/php-intl-normalizer`           | Pays, devises et langues : noms, symboles et codes (symfony/intl)               |
| `ang3/php-phone-normalizer`          | Numéros de téléphone (libphonenumber)                                           |
| `ang3/php-money-normalizer`          | Montants avec leur devise, fiduciaire ou crypto (moneyphp/money)                |
| `ang3/php-person-name-normalizer`    | Noms de personnes : civilité, prénom, nom (dictionnaires de noms)               |

Les normaliseurs **nettoient et normalisent** ; valider selon d'autres référentiels (ISBN, numéros de carte, règles
métier…) est le rôle d'un validateur comme symfony/validator.

## Données sales

Les valeurs venant de tiers sont rarement propres. Les normaliseurs sont conçus pour cela :

- **Encodages** : `CleanNormalizer` convertit les valeurs qui ne sont pas en UTF-8 valide (Windows-1252 par défaut) ; `NumberNormalizer` et
  `DateNormalizer` les lisent aussi.
- **Caractères invisibles** : les espaces de largeur nulle, les BOM et les traits d'union conditionnels sont retirés ; les
  espaces Unicode (insécable, fine…) deviennent des espaces simples — partout, pas seulement dans `CleanNormalizer`.
- **Typographie** : les signes moins, tirets et apostrophes typographiques sont compris par `NumberNormalizer` et `DateNormalizer` ; `CleanNormalizer`
  peut les normaliser (`$normalizePunctuation`).
- **Décorations** : les espaces et les caractères donnés à `$stripCharacters` (signes pourcentage, unités) sont retirés
  des nombres, mais une valeur faite uniquement de ces caractères est signalée invalide au lieu de devenir null en
  silence. Les devises ne le sont pas : les montants sont normalisés par `ang3/php-money-normalizer`.
- **Tableurs** : dates en numéro de série (`DateNormalizer`, `$spreadsheetSerial`), marqueurs de texte (`CleanNormalizer`,
  `$stripLeadingApostrophe`).
- **Casse, accents et espacement** : `MapNormalizer` et `BooleanNormalizer` comparent des valeurs sans espaces superflus, espaces internes
  réduits, sans tenir compte de la casse, et des accents sur demande (`$ignoreAccents`).
- **Marqueurs de vide** : `CleanNormalizer` transforme `N/A`, `NULL`, `-`… en null (`$nullValues`).

Suite : [Normaliseurs sur mesure](custom-normalizers.md)
