# Changelog

Tous les changements notables de ce projet seront documentés dans ce fichier.

Le format est basé sur [Keep a Changelog](https://keepachangelog.com/fr/1.0.0/),
et ce projet adhère au [Versioning Sémantique](https://semver.org/lang/fr/spec/v2.0.0.html).

## [3.3.0] - 2026-12-05

### 🚀 Ajouté

#### Cache des métadonnées par classe (toujours actif, transparent)

- `Manager::__construct()` ne refait plus, à chaque `new`, la lecture par réflexion des attributs du
  Manager et de son modèle (`#[DbFactory]`, `#[ClassName]`, `#[Table]`, `#[Field]`, `#[ID]`,
  `#[Encrypted]`), l'instanciation du modèle et le contrôle des champs : ce travail est fait au
  **premier** `new` de chaque classe dans le processus, puis son résultat (`dbFactoryName`, `className`,
  `tableName`, `tableIdField`, `fields`, `_encryptedFields`) est réaffecté aux `new` suivants.
- La **connexion** est toujours demandée à `ConnectionManager::get()` à chaque construction : aucun
  objet de connexion n'est mis en cache (comportement inchangé après un `ConnectionManager::clear()`,
  une reconnexion ou dans un processus forké).
- Si l'initialisation lève une exception, rien n'est mis en cache (le `new` suivant la relève à nouveau).
- Si une classe fille renseigne une de ces propriétés **avant** `parent::__construct()` avec une valeur
  différente de celle de la première instance (par exemple une table choisie par instance),
  l'initialisation complète est rejouée pour cette instance : le cache ne l'écrase jamais.
- Nouvelle méthode **`Manager::clearMetadataCache()`** : vide ce cache et la liste des colonnes
  mémorisée dans le processus (`fieldsList()`), utile aux tests et aux processus longs après un
  changement de schéma.

#### Cache APCu optionnel des colonnes (désactivé par défaut)

- La lecture des colonnes dans `information_schema.columns` (`recordFields()`, utilisée par
  `fieldExists()`, `fieldsList()`, …) peut être partagée entre les processus via APCu :
  `Manager::enableColumnCache(int $ttl = 300, string $prefix = ''): bool`,
  `Manager::disableColumnCache()`, `Manager::isColumnCacheEnabled()`, `Manager::clearColumnCache()`.
- **Sans appel à `enableColumnCache()`, aucun appel APCu n'est fait** : comportement strictement
  identique à la version précédente.
- Clé = préfixe applicatif + hôte + utilisateur + base (de la configuration de la connexion) + table, chaque
  partie étant encodée (un `|` ne peut pas se confondre avec le séparateur). L'utilisateur en fait partie car
  `information_schema` ne renvoie que les colonnes qu'il peut voir. Seul un résultat non vide est stocké
  (une table absente n'est pas mémorisée hors du processus).
- Sans base configurée pour la connexion, le cache n'est pas utilisé (la lecture porte sur `DATABASE()`, que
  la clé ne peut pas refléter). Un `USE` sur une connexion n'est pas compatible avec le cache.
- `clearColumnCache()` ne retourne `true` que dans un SAPI web : en CLI (avec `apc.enable_cli=1`), il vide la
  mémoire APCu du processus mais retourne `false`, le cache du serveur web n'étant pas vidé.
- Repli silencieux : si APCu est absent ou désactivé (`apcu_enabled()` faux, cas par défaut en CLI),
  `enableColumnCache()` retourne `false` et le cache reste désactivé.
- `DbConnect` expose trois accesseurs en lecture : `host()`, `user()` et `database()`.
- **Invalidation au déploiement** : le paquet ne détecte pas un changement de schéma. Passer à `enableColumnCache()` un
  **préfixe unique par déploiement** (identifiant de build ou de déploiement, pas un simple numéro de version), lu sans coût à
  chaque requête et qui change **après** la fin des migrations : les clés changent, aucune purge n'est à lancer (y compris depuis
  un script de déploiement en CLI) et les anciennes entrées expirent avec le TTL. Ne pas combiner `ttl: 0` avec un préfixe qui
  change à chaque déploiement.

#### Erreurs SQL typées (`processid\manager\exception`)

- **`QueryException`** (hérite de `RuntimeException`) : toute requête en échec, à la préparation ou à
  l'exécution, avec PDO en `ERRMODE_WARNING` (réglage de `DbConnect` ; en `ERRMODE_EXCEPTION`, la `PDOException`
  d'origine remonte). Non concernées : `encrypt_column()`, `decrypt_column()` et `create_encrypted_fields_sortable()`,
  inchangées. Accesseurs `getSqlState()`, `getDriverCode()`, `getDriverMessage()` (texte complet du serveur) et
  `getQuery()` (requête avec ses marqueurs, sans les valeurs liées). `getCode()` vaut toujours 0. Le message et
  `errorTxt()` masquent les valeurs citées par le serveur (`Duplicate entry '***' for key …`, `Incorrect … value: '***'
  …`). L'avertissement PHP que PDO émet en `ERRMODE_WARNING` contient toujours la valeur brute.
- **`DuplicateKeyException`** (hérite de `QueryException`) : écriture refusée par un index unique (SQLSTATE `23000`
  **et** code `1062` ; une colonne NOT NULL ou une clé étrangère donnent aussi `23000`, avec un autre code). Levée par
  `persist()` (insertion et mise à jour), `updateBy()` / `QueryBuilder::update()` et `insertMultiple()`.
- **`RecordNotFoundException`** (hérite d'`Exception`) : `findById()` sans ligne, message inchangé (« Aucun résultat
  pour l'ID : … »). Une erreur SQL lève une `QueryException`, distincte de ce cas.
- Toutes héritent d'`Exception` : un `catch (Exception)` existant les attrape comme avant.

### 🐛 Corrigé

- Erreur à l'exécution d'une requête (`persist()`, `updateBy()`, `deleteBy()`, `delete()`, `findBy()`, `countBy()`) :
  le message était construit avec `PDO::errorInfo()`, l'état de la **connexion** (`00000`), au
  lieu de l'erreur de la **requête** (`PDOStatement::errorInfo()`, ex. `23000` / `1062`). Un doublon ne pouvait pas
  être distingué d'une autre erreur.
- `findById()`, `findByIds()`, `findAll()` et `countAll()` ne contrôlaient pas l'exécution : une erreur SQL donnait
  « Aucun résultat pour l'ID », une liste vide ou 0. Elles lèvent une `QueryException`.
- `insertMultiple()` :
  - un échec d'exécution annulait la transaction sans lever d'exception ;
  - appelée dans une transaction ouverte par l'appelant, son `beginTransaction()` levait une `PDOException`
    (« There is already an active transaction ») et l'annulation qui suivait défaisait le travail de l'appelant.
    Elle s'exécute désormais dans la transaction de l'appelant, sans la valider ni l'annuler ;
  - l'exception d'origine est relancée (avant : `new Exception($e->getMessage())`, type perdu).
- `recordFields()` : une erreur SQL à la lecture des colonnes lève une `QueryException`. Avant : à l'exécution, la
  liste des colonnes restait vide (contrôle sur la mauvaise variable) et l'erreur apparaissait plus loin sous la forme
  « Le champ … n'existe pas » ; à la préparation (ex. connexion perdue), erreur fatale `E_USER_ERROR`.
- `QueryBuilder` : un Manager de jointure ou de champ qui ne peut pas être construit (ex. lecture des colonnes en
  échec) lève toujours `ManagerNotFoundException`, avec désormais l'erreur d'origine en `previous`.
- Tests : espace de noms des classes de test `Orders` et `OrdersManager` (déclarées hors de
  `processid\manager\unit\src`, donc introuvables).

### 📋 Note de mise à jour

- Aucune signature modifiée ; le gain du cache par classe est automatique. Seul le comportement en cas d'erreur SQL
  change (ci-dessous) : les appelants qui attrapent `Exception` ne sont pas touchés.
- Erreurs SQL, ce qui change pour l'appelant :
  - `insertMultiple()` lève une exception en cas d'échec (avant : retour silencieux, rien d'inséré) ;
  - une lecture en échec lève une `QueryException` au lieu de rendre une liste vide, 0 ou « Aucun résultat » ;
  - le message porte le SQLSTATE, le code et le texte de l'erreur, au même format qu'avant (`Erreur dans
    add():execute() - 23000 - 1062 - Duplicate entry '***' for key 'email' - INSERT …`), valeurs masquées ; il contient
    toujours la requête (noms de tables et de colonnes) : ne pas le renvoyer tel quel à un client ;
  - `persist(…, ignore: true)` sans ligne insérée lève toujours `Exception('Aucune ligne ajoutée')`.
- Effet observable déjà connu (identique au cache statique des colonnes existant) : un changement de
  schéma n'est vu qu'au processus suivant, ou après `Manager::clearMetadataCache()`.
- Le modèle n'est plus instancié par le constructeur du Manager aux `new` suivants d'une même classe
  (il ne servait qu'à la réflexion) : un constructeur de modèle à effet de bord n'est donc plus appelé
  qu'au premier `new` du Manager dans le processus.
- Cache APCu : il vit dans la mémoire partagée du processus maître PHP (php-fpm ou SAPI web) et est
  partagé par toutes les applications de ce maître (d'où le préfixe et la clé hôte + utilisateur + base + table). Après
  un changement de schéma : changement de préfixe (recommandé, voir « Invalidation au déploiement »),
  redémarrage complet du service PHP (ne pas compter sur un simple *reload*), `Manager::clearColumnCache()`
  exécuté **dans le SAPI web** (en CLI, la mémoire APCu est distincte ; il ne vide que le préfixe configuré
  et que le serveur qui l'exécute), ou attente du TTL.
- Livraison : les migrations doivent être compatibles avec la version précédente du code (ajouter une colonne
  dans un déploiement, ne la supprimer, la renommer ou en changer le type que dans le suivant) et se terminer
  **avant** le changement de préfixe. Un cache périmé n'est pas toujours visible : une colonne ajoutée est
  ignorée sans erreur par les lectures et écritures par défaut (exception seulement si un modèle la déclare
  avec `#[Field]`), une colonne supprimée ou renommée provoque des erreurs SQL, un type modifié des binds ou
  des contrôles obsolètes.
- Les processus CLI de longue durée (démons, workers) ne bénéficient pas du cache APCu (`apc.enable_cli=0` par
  défaut) et gardent la liste des colonnes de leur processus : les redémarrer après une migration.

#### composer.json

- Version : `3.2.0` → `3.3.0`

## [3.2.0] - 2026-06-25

### 🚀 Ajouté

#### Jeu de caractères de connexion configurable

- Nouvelle clé de configuration **`charset`** prise en compte par `DbConnect` (via
  `ConnectionManager::setConfig()` ou le tableau passé au constructeur). Elle permet d'ouvrir
  la connexion dans un autre jeu de caractères que le défaut, par exemple
  `'charset' => 'utf8mb4'` pour les caractères 4 octets (emojis, etc.).
- Le `charset` est appliqué au DSN **et** à la commande d'initialisation
  `SET NAMES … COLLATE …_unicode_ci`. La collation `{charset}_unicode_ci` doit exister pour le
  charset choisi (cas de `utf8mb4`).
- **Défaut inchangé** : sans la clé, la connexion reste ouverte en `utf8`. Aucune configuration
  existante n'est impactée.

### 🐛 Corrigé

#### Construction sans chiffrement (`TypeError`) et cohérence des clés

- Construire un `DbConnect` sans fournir **les trois** clés de chiffrement
  (`key_aes256` / `key_hash512` / `method`) provoquait une **`TypeError`** dès le constructeur
  (propriétés `null` exposées par des accesseurs typés `string`). Le chiffrement était donc
  *de facto* obligatoire.
- **Correctif** : ces propriétés sont initialisées à la chaîne vide et `encrypt()` applique une
  règle explicite **« tout ou rien »** :
  - **aucune** clé → chiffrement désactivé proprement (opt-out, plus de `TypeError`) ;
  - **les trois** clés → chiffrement activé (comportement inchangé) ;
  - **jeu partiel** (1 ou 2 clés) → `\RuntimeException` explicite signalant une configuration
    incohérente, au lieu de l'ancien `TypeError`.

### 🔧 Changements de comportement

#### Échec de connexion : exception au lieu de `die()`

- En cas d'échec d'ouverture de la connexion, `DbConnect::connect()` ne fait plus `die()`
  (qui arrêtait le processus avec un **code retour `0`** — un faux « succès » pour un superviseur
  ou la CI — et affichait le message d'erreur PDO brut). Elle **lève désormais une
  `\RuntimeException`**, le détail PDO d'origine restant accessible via `getPrevious()` (chaînage)
  sans être affiché.
- L'appelant peut donc traiter l'échec (page d'erreur, sonde de disponibilité, retry…) ; le
  `@throws RuntimeException` documenté par `ConnectionManager::get()` devient effectif. **Si votre
  code s'appuyait sur l'arrêt implicite du script**, entourez désormais la création de la connexion
  (ou `ConnectionManager::get()`) d'un `try { … } catch (\RuntimeException $e) { … }`.
- Le mode d'erreur PDO reste **inchangé** (`PDO::ERRMODE_WARNING`) : la gestion des erreurs des
  requêtes (post-connexion) n'est pas modifiée par cette version.

### 📋 Note de mise à jour

- Changements **rétro-compatibles** côté API publique : aucune signature modifiée, valeurs par
  défaut conservées. Les seuls comportements observables qui changent concernent des chemins qui,
  auparavant, **interrompaient** déjà l'exécution : l'échec de connexion (désormais une exception
  rattrapable au lieu d'un `die()`) et une configuration de chiffrement partielle (désormais une
  `\RuntimeException` claire au lieu d'un `TypeError`).

#### composer.json

- Version : `3.1.0` → `3.2.0`

## [3.1.0] - 2026-06-21

### 🐛 Corrigé

#### Valeurs par défaut des colonnes non appliquées

- **`persist()` (création et mise à jour)** : lorsqu'une propriété de modèle n'était pas
  renseignée, le Manager réutilisait la valeur lue dans
  `INFORMATION_SCHEMA.COLUMNS.COLUMN_DEFAULT`. Or, sous **MariaDB (≥ 10.2)**, cette colonne
  contient la *représentation SQL* du défaut (`NULL`, `'pending'`, `''`, … guillemets inclus)
  et non la valeur : ces littéraux étaient insérés tels quels, corrompant tout champ à défaut
  littéral ou nullable laissé vide (par ex. `SQLSTATE[23000] 1062 Duplicate entry 'NULL'` sur
  un index `UNIQUE` nullable). Les défauts de type **expression** (`CURRENT_TIMESTAMP`, …)
  étaient également mal gérés, y compris sous MySQL.
- **`insertMultiple()`** : bindait `NULL` pour les champs non renseignés, ce qui empêchait
  l'application du `DEFAULT` de la colonne.
- **Correctif** : les champs non renseignés ne sont plus envoyés avec une valeur forcée. Pour
  `persist()`, ils sont omis de la requête ; pour `insertMultiple()`, le mot-clé SQL `DEFAULT`
  est émis par cellule. Dans les deux cas, la base applique elle-même la valeur par défaut de
  la colonne (NULL, chaîne vide, littéral **ou** expression), quel que soit le moteur. La
  lecture de `COLUMN_DEFAULT` n'est plus utilisée pour construire les valeurs persistées.

#### Chiffrement non appliqué par `insertMultiple()`

- `insertMultiple()` n'appliquait **pas** le chiffrement aux champs marqués `#[Encrypted]`
  (contrairement à `persist()`) : la valeur était stockée **en clair**, donc illisible à la
  relecture (qui déchiffre systématiquement). `insertMultiple()` chiffre désormais ces champs
  comme `persist()`.

#### Colonnes `TIME` corrompues par `persist()`

- `_bind_query()` rangeait le type `time` avec les entiers et appliquait `(int)$value` : une
  valeur `'12:30:00'` était stockée comme `12` secondes (`'00:00:12'`). Le type `time` est
  désormais lié comme une chaîne (au même titre que `date`/`datetime`), donc inséré correctement.

### 🔧 Changements de comportement

- **`persist()` (mise à jour)** : un champ non renseigné (`null`) n'est plus réécrit avec la
  valeur par défaut de la colonne — il est **laissé inchangé** en base. Comportement cohérent
  avec le modèle, où `null` signifie « non renseigné » (le setter ignore les `null`).

### 📋 Note de mise à jour

- Le correctif n'agit que sur les **nouvelles** écritures. Les bases ayant tourné sous MariaDB
  avec une version 3.0.x peuvent contenir des lignes où une chaîne littérale (`NULL`, `''`,
  `'x'`) a été stockée à la place de la valeur : un nettoyage ponctuel peut être nécessaire.
- Les enregistrements écrits via `insertMultiple()` avec un champ `#[Encrypted]` sous une
  version ≤ 3.0.x ont été stockés **en clair** : ré-insérer ces données après mise à jour.

### ✅ Tests

- Ajout de tests de non-régression : application des défauts (`DEFAULT 'pending'`,
  `DEFAULT CURRENT_TIMESTAMP`) via `persist()` et `insertMultiple()`, chiffrement
  round-trip d'un champ `#[Encrypted]` via `insertMultiple()`, et stockage correct
  d'une colonne `TIME`.
- Suite validée sous **MariaDB 10.3** (moteur où les bugs se manifestaient).

#### composer.json

- Version : `3.0.2` → `3.1.0`

## [3.0.0] - 2026-02-27

### 🚀 Ajouté

#### Nouveaux fichiers et classes

- **ConnectionManager.php** : Nouvelle classe pour gérer de manière centralisée les connexions à la base de données
  - Support de multiples profils de connexion (main, read_only, etc.)
  - Gestion du singleton pour les connexions
  - Méthode `setConfig()` pour définir les configurations
  - Méthode `setDefaultProfile()` pour définir le profil par défaut
  - Méthode `get()` pour récupérer une connexion
  - Méthode `clear()` pour nettoyer les connexions (utile pour les tests)

- **QueryBuilder.php** : Nouvelle classe pour construire des requêtes SQL de manière fluide
  - Méthodes chainables pour construire des requêtes complexes
  - Support des jointures, conditions WHERE, GROUP BY, ORDER BY
  - Gestion des sous-requêtes
  - Support des fonctions d'agrégation (AVG, COUNT, DISTINCT, MAX, MIN, SUM)

- **StandardModel.php** : Nouvelle classe de modèle standardisé
  - Implémentation de base pour les modèles standards

#### Nouveaux attributs PHP 8.0

- **attributes/ClassName.php** : Attribut de classe pour définir le nom de la classe modèle associée au manager
- **attributes/DbFactory.php** : Attribut de classe pour définir le nom du factory de connexion
- **attributes/Encrypted.php** : Attribut de propriété pour marquer un champ comme chiffré
- **attributes/Field.php** : Attribut de propriété pour mapper une propriété à un champ de table
- **attributes/ID.php** : Attribut de propriété pour marquer un champ comme clé primaire
- **attributes/Table.php** : Attribut de classe pour définir le nom de la table associée au manager

#### Nouvelles énumérations

- **enum/QueryFunction.php** : Énumération des fonctions SQL supportées (AVG, COUNT, DISTINCT, MAX, MIN, SUM)
- **enum/QueryOperator.php** : Énumération des opérateurs de requête supportés
- **enum/QuerySequenceType.php** : Énumération des types de séquence (AND, OR)

#### Nouvelles exceptions

- **exception/ManagerNotFoundException.php** : Exception levée lorsqu'un manager n'est pas trouvé
- **exception/ModelMethodNotFoundException.php** : Exception levée lorsqu'une méthode de modèle n'existe pas

#### Tests unitaires

- **unit** : Ajout de Tests unitaires pour
  - Le Manager
  - Le Modèle
  - Le QueryBuilder

### ♻️ Modifié

#### DbConnect.php

- Suppression du paramètre `$options_connexion` du constructeur
- Suppression de la constante `DEFAULT_CHARSET`
- Ajout de types de retour stricts sur toutes les méthodes
- Amélioration de la visibilité des méthodes (ajout de `public`, `private`, `protected`)
- Refactorisation de la méthode `connect()` pour supprimer la gestion du charset personnalisé
- Ajout de types de retour : `string`, `PDO`, `EncryptOpenSSL`, `void`, `bool`
- Amélioration du formatage du code et de l'organisation des imports
- Documentation améliorée avec des annotations `@return`

#### Manager.php

**Changements majeurs d'architecture :**

- Passage de classe concrète à classe **abstraite**
- Suppression de la méthode `setDb()` - la connexion est maintenant gérée automatiquement via `ConnectionManager`
- Suppression des méthodes `setTableName()`, `setClassName()`, `setTableIdField()` - remplacées par des attributs PHP 8.0
- Utilisation d'attributs PHP 8.0 pour la configuration (#[Table], #[ClassName], #[DbFactory], etc.)
- Ajout du constructeur `__construct()` qui initialise les attributs automatiquement

**Nouvelles méthodes :**

- `persist()` : Remplace et unifie `add()` et `update()` - détecte automatiquement s'il faut créer ou modifier
- `findById()` : Remplace `get()` - nom plus explicite
- `findByIds()` : Remplace `getList()` - nom plus explicite
- `findBy()` : Nouvelle méthode pour rechercher selon des critères
- `findAll()` : Récupère tous les éléments de la table
- `updateBy()` : Met à jour plusieurs enregistrements selon des critères
- `deleteBy()` : Supprime plusieurs enregistrements selon des critères
- `withConnexion()` : Permet d'exécuter une opération avec une connexion spécifique
- `_initAttributes()` : Initialise les attributs de classe (Table, ID, ClassName, DbFactory)
- `_initDb()` : Initialise la connexion à la base de données via ConnectionManager
- `_bindParamsStmt()` : Gère le binding des paramètres PDO

**Méthodes refactorisées :**

- `search()` : Refactorisation complète avec amélioration de la gestion des erreurs
- `contruct_request()` : Amélioration de la construction des requêtes
- `recordFields()` : Utilisation de `information_schema.columns` pour récupérer les métadonnées des tables
- Amélioration de la gestion du chiffrement des colonnes

**Améliorations générales :**

- Ajout de types stricts sur tous les paramètres et retours de méthodes
- Meilleure gestion des erreurs avec des exceptions au lieu de `return false`
- Documentation PHPDoc complète avec annotations `@param`, `@return`, `@throws`
- Support du débogage amélioré
- Code plus moderne et conforme aux standards PSR

#### Model.php

**Changements majeurs :**

- Refactorisation complète pour utiliser les attributs PHP 8.0
- Utilisation de la réflexion pour générer dynamiquement les getters/setters
- Ajout de la méthode magique `__call()` pour gérer les appels aux getters/setters
- Méthode `createSettersGetters()` : Génère automatiquement les accesseurs basés sur les attributs #[Field]
- Méthode `asArray()` : Convertit l'objet en tableau associatif
- Support des types complexes (DateTime, Date, array, bool, int, float, string)
- Méthode `toCamelCase()` : Conversion snake_case vers camelCase
- Gestion automatique de la conversion de types dans les setters
- Support des getters avec préfixe `is` pour les booléens

**Améliorations :**

- Hydratation automatique depuis le constructeur
- Validation des types lors du set
- Support des valeurs nullables
- Documentation complète
- Meilleure gestion des erreurs avec exceptions personnalisées

#### README.md

- Mise à jour complète de la documentation
- Ajout d'exemples d'utilisation du ConnectionManager
- Documentation des attributs PHP 8.0
- Mise à jour des exemples de code
- Ajout d'exemples d'utilisation de `persist()`, `findById()`, `findByIds()`, etc.
- Documentation du QueryBuilder
- Mise à jour des instructions d'installation

#### composer.json

- Version mise à jour : `2.2.0` → `3.0.0`
- Requirement PHP mis à jour : `>=5.4` → `>=8.3`
- Suppression de la dépendance `processid/traits`
- Ajout de `phpunit/phpunit` version `^9` en dépendance de développement
- Configuration PSR-4 maintenue

### ⚠️ Supprimé (Breaking Changes)

#### Méthodes supprimées de Manager.php

- `setDb()` - Remplacée par l'initialisation automatique via ConnectionManager
- `setTableName()` - Remplacée par l'attribut #[Table]
- `setClassName()` - Remplacée par l'attribut #[ClassName]
- `setTableIdField()` - Remplacée par l'attribut #[ID] sur le modèle
- `add()` - Remplacée par `persist()`
- `update()` - Remplacée par `persist()`
- `get()` - Remplacée par `findById()`
- `getList()` - Remplacée par `findByIds()`
- `bind_query()` - Remplacée par une gestion interne du binding

#### Autres suppressions

- Support de PHP < 8.3
- Support de la configuration du charset dans le constructeur de DbConnect
- Dépendance à `processid/traits` (fonctionnalité intégrée directement)
- Méthodes et propriétés sans typage strict

### 🔧 Changements de comportement

- **Manager** : Le constructeur doit maintenant être appelé avec `parent::__construct()` dans les classes filles
- **DbConnect** : Le charset est maintenant fixé à `utf8` (anciennement configurable)
- **Model** : Les propriétés doivent être annotées avec #[Field] pour être persistées
- **Connexions** : Doivent être configurées via `ConnectionManager::setConfig()` au démarrage de l'application
- **Erreurs** : Les méthodes lancent maintenant des exceptions au lieu de retourner `false`

### 📋 Migration depuis la version 2.x

Pour migrer depuis la version 2.x vers 3.0.0 :

1. **Mettre à jour PHP** : Nécessite PHP 8.3 minimum
2. **Configurer ConnectionManager** : Appeler `ConnectionManager::setConfig()` au démarrage
3. **Mettre à jour les Managers** :
   - Retirer l'appel à `setDb()`, `setTableName()`, `setClassName()`
   - Ajouter les attributs #[Table], #[ClassName], #[DbFactory]
   - Appeler `parent::__construct()` dans le constructeur
4. **Mettre à jour les Models** :
   - Ajouter l'attribut #[Field] sur chaque propriété
   - Ajouter l'attribut #[ID] sur la clé primaire
   - Optionnel : Ajouter #[Encrypted] sur les champs chiffrés
5. **Mettre à jour les appels de méthodes** :
   - `add()` → `persist()`
   - `update()` → `persist()`
   - `get()` → `findById()`
   - `getList()` → `findByIds()`
6. **Gérer les exceptions** : Remplacer les vérifications `if ($result === false)` par des blocs try-catch

---

## [2.2.0] - Date antérieure

Version précédente (détails non disponibles dans ce changelog)

---

**Note** : Cette version 3.0.0 représente une refonte majeure avec des changements incompatibles (breaking changes). Veuillez consulter le guide de migration ci-dessus avant de mettre à jour.

