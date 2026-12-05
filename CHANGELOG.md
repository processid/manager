# Changelog

Tous les changements notables de la branche 2.x de ce projet seront documentés dans ce fichier.

Le format est basé sur [Keep a Changelog](https://keepachangelog.com/fr/1.0.0/),
et ce projet adhère au [Versioning Sémantique](https://semver.org/lang/fr/spec/v2.0.0.html).

## [2.3.0] - 2026-12-05

### 🐛 Corrigé

- `contruct_request()`, utilisée par `search()`, relisait `information_schema.columns` avant chaque `search()` et pour
  chaque sous-requête : sa garde testait une variable locale encore non définie, donc la condition était toujours vraie.
  Elle teste désormais la liste des colonnes mémorisée par le processus (correctif de la 3.0.0) : les colonnes d'une
  table ne sont plus lues qu'une fois par processus.
- Le retour d'`execute()` n'était pas contrôlé : le test portait sur l'objet requête, qui n'est jamais `false` à cet
  endroit. Comme `DbConnect` ouvre la connexion en `PDO::ERRMODE_WARNING`, une requête en échec émettait un
  avertissement PHP et le code poursuivait comme si elle avait réussi. Le contrôle porte maintenant sur le retour
  d'`execute()` dans `recordFields()`, `update()`, `add()`, `get()`, `getList()`, `delete()` et `search()`, ainsi que
  dans `encrypt_column()`, `decrypt_column()` et `create_encrypted_fields_sortable()`. Le message d'erreur reprend
  l'erreur de la requête (SQLSTATE, code et texte du serveur), sans les valeurs que cite le serveur, comme en 3.x.
- `recordFields()` : la clé `Precision` de `fieldsList()` recevait l'échelle (`NUMERIC_SCALE`) à la place de la
  précision. `Precision` contient la précision (`NUMERIC_PRECISION`) et l'échelle passe dans `NumericScale`, comme en 3.x.

### ⚠️ Changements de comportement

Les correctifs ci-dessus changent le comportement **en cas d'erreur SQL**. Valeurs retournées quand l'exécution d'une
requête échoue (`PDO::ERRMODE_WARNING`, donc sans exception) :

| Méthode | Avant (2.2.2) | Après (2.3.0) |
|---|---|---|
| `add()` | L'identifiant du dernier INSERT **réussi** sur la connexion (`lastInsertId()`), éventuellement d'une autre table, affecté à l'objet ; 0 s'il n'y en a pas | `false`, objet inchangé |
| `update()` | `rowCount()`, soit 0 | `false` |
| `delete()` | `null`, comme en cas de succès | `false` |
| `get()` | `false` | `false` (inchangé) |
| `getList()` | `[]` | `false` |
| `search()` | `[]` en mode liste ; `false` en mode comptage (`special = count`) | `false` dans les deux modes |
| `recordFields()` | Liste de colonnes **vide** mise en cache pour le reste du processus | `E_USER_ERROR`, comme en cas d'échec du `prepare()` |
| `encrypt_column()`, `decrypt_column()` | `null` ; une ligne en échec est ignorée | `false` ; les lignes suivantes sont toujours traitées |
| `create_encrypted_fields_sortable()` | `null` ; l'index est tenté même si la colonne de tri n'a pas été créée | `false` ; l'index d'une colonne non créée n'est pas tenté |

- Dans ces cas, `errorTxt()` contient désormais un message (pour `recordFields()`, il accompagne l'`E_USER_ERROR`), par exemple
  `Erreur dans add():execute() - 23000 - 1062 - Duplicate entry '***' for key 'email' - INSERT INTO …`. Comme en 3.x,
  les valeurs citées par le serveur (doublon, valeur incorrecte) y sont masquées ; le texte complet reste dans
  l'avertissement PHP émis par PDO. Le message contient la requête (noms de tables et de colonnes) : le journaliser, ne
  pas le renvoyer tel quel à un client.
- En cas de succès, le retour ne change pas : `delete()`, `encrypt_column()`, `decrypt_column()` et
  `create_encrypted_fields_sortable()` retournent toujours `null`. Pour détecter un échec, tester `=== false`.
- Le correctif rend vrai le contrat de la 2.x (`false` et un message dans `errorTxt()`) sans le changer : il n'introduit
  pas d'exception. Une erreur devient **détectable** ; elle n'est fatale que si l'appelant fait du retour un usage
  incompatible avec `false`, par exemple `count(false)` sous PHP 8. Un appelant qui ne teste pas le retour garde le même
  comportement, si ce n'est que `errorTxt()` est renseigné.
- Les flux qui fonctionnaient « par chance » le montreront : un `add()` qui compte sur un index unique pour dédoublonner,
  et qui teste le retour, voit désormais un échec là où il voyait un succès accompagné d'un faux identifiant. Dans ce
  cas, `add($objet, true)` (`INSERT IGNORE`) est l'écriture prévue.
- `recordFields()` : avec le gestionnaire d'erreurs par défaut de PHP, `E_USER_ERROR` arrête le script. Avant, la liste
  de colonnes vide restait en cache et l'erreur apparaissait plus loin, sous une autre forme (champ introuvable, requête
  construite sans colonne).
- `encrypt_column()`, `decrypt_column()` et `create_encrypted_fields_sortable()` suivent le même contrat : `false` et
  un message dans `errorTxt()`. Le `print_r()` de l'erreur que prévoyait leur code n'est pas repris : une bibliothèque
  n'écrit pas dans la sortie. Une ligne en échec n'interrompt pas `encrypt_column()` ni `decrypt_column()` : comme
  avant, les lignes suivantes sont traitées, et `errorTxt()` indique l'ID de la dernière ligne en échec. Une colonne
  partiellement chiffrée ne peut pas être traitée une seconde fois sans précaution : les lignes déjà chiffrées le
  seraient deux fois.
- La clé `Precision` de `fieldsList()` contient la précision, et non plus l'échelle ; l'échelle est dans `NumericScale`.
- `composer.json` déclare **`"php": ">=7.2"`** au lieu de `>=5.4` : la 2.2.2 utilisait déjà des types de paramètres
  scalaires et le type `object` (`add()`, `update()`), disponible depuis PHP 7.2. Aucun code ne change pour cette
  contrainte, qui décrit l'existant.
- Avec une contrainte `^2.2`, cette version arrive au prochain `composer update` : à vérifier sur un environnement de
  recette avant la production.

### 🚀 Ajouté

#### Cache APCu optionnel des colonnes (désactivé par défaut)

Report du cache APCu des colonnes de la 3.3.0. Le cache des métadonnées par classe de la 3.3.0 n'est pas reporté : la
2.x ne lit pas d'attributs par réflexion à la construction d'un Manager.

- La lecture des colonnes dans `information_schema.columns` (`recordFields()`, utilisée par `fieldsList()`,
  `fieldExists()`, `search()`, `add()`, `update()`, …) peut être partagée entre les processus via APCu :
  `Manager::enableColumnCache($ttl = 300, $prefix = '')`, `Manager::disableColumnCache()`,
  `Manager::isColumnCacheEnabled()`, `Manager::clearColumnCache()`.
- **Sans appel à `enableColumnCache()`, aucun appel APCu n'est fait** : comportement strictement identique.
- Repli silencieux : si APCu est absent ou désactivé (`apcu_enabled()` faux, cas par défaut en CLI),
  `enableColumnCache()` retourne `false` et le cache reste désactivé.
- Clé = préfixe applicatif + hôte + utilisateur + base (de la configuration de la connexion) + table, chaque partie étant
  encodée (`rawurlencode()`) : un `|` ne peut pas se confondre avec le séparateur. L'utilisateur en fait partie car
  `information_schema` ne renvoie que les colonnes qu'il peut voir. Seul un résultat non vide est stocké (une table
  absente n'est pas mémorisée hors du processus). Les valeurs dérivées (`Encrypted`, `EncryptedSortable`,
  `auto_increment`) restent calculées par chaque Manager.
- Sans base configurée pour la connexion, le cache n'est pas utilisé (la lecture porte sur `DATABASE()`, que la clé ne
  peut pas refléter). Un `USE` sur une connexion n'est pas compatible avec le cache.
- Même format de clé et même requête sur `information_schema` que la 3.3.0.
- `clearColumnCache()` supprime les entrées du préfixe configuré. Il ne retourne `true` que dans un SAPI web : en CLI
  (avec `apc.enable_cli=1`), il vide la mémoire APCu du processus mais retourne `false`, le cache du serveur web n'étant
  pas vidé.
- `DbConnect` expose trois accesseurs en lecture : `host()`, `user()` et `database()`.
- Exploitation (activation, préfixe par déploiement, durée de vie, CLI) : voir la section « Cache APCu des colonnes » du
  README.
