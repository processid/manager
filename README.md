# Manager

Système de gestion et de connexion de base de données.


# Installation

Ajoutez à votre fichier `composer.json` dans la section `require`, `"processid/manager": "2.1.3"`. Puis lancez la commande `composer update`.
Voici un exemple de fichier `composer.json` avec uniquement l'usage du Manager.
```json
{
    "require": {
        "processid/manager": "2.2.1"
    }
}
```

# Utilisation

## Héritage de la classe Manager

`Manager.php` est une classe qui doit être héritée par autant de classes filles que de tables que vous souhaitez interroger avec le Manager.
Voici un exemple de classe fille de `Manager.php` :

```php
<?php
    class Client extends \ProcessID\Manager\Manager {

        // Il est possible d'utiliser des colonnes chiffrées
        $this->setEncryptedFields(['nom'=>true, 'email'=>true, 'tel'=>true, 'siret'=>true]);

        // Si malgré le chiffrement, certains champs doivent rester triables
        // il faut utiliser le daemon pour renseigner les colonnes de tri
        $this->setEncryptedFieldsSortable(['nom'=>true, 'email'=>true]);
        
        public function __construct(\ProcessID\Manager\DbConnect $db; ['charset' = 'utf8mb4']) {
            $this->setDb($db)
            $this->setTableName('clients'); // Nom de la table
            $this->setPrimaryKey('IDclients'); // Nom du champ ID de la table
            $this->setClassName('\src\model\Clients'); // Nom de la classe gérant l'objet fourni au manager
        }

    }
?>
```

## Exemples

### Encodage d'une colonne
Il est possible de chiffrer toute une colonne.
Attention cette opération peut prendre beaucoup de temps suivant le nombre d'enregistrements.
La colonne doit être suffisamment grande pour accueillir le chiffrement.
```php
$this->encrypt_column($champ);
```

### Décodage d'une colonne
L'opération inverse est également possible.
```php
$this->decrypt_column($champ);
```

### Create, ajout d'un enregistrement
`add()` ajoute un nouvel enregistrement dans la table.
Le nouvel ID est enregistré dans l'attribut `IDclients` de l'objet passé en paramètre.  
En cas d'erreur, la fonction d'ajout retourne `false`.
En cas de succès, la fonction d'ajout retourne l'ID de l'enregistrement ajouté.
Si on positionne `$ignore` à `true`, la requête devient `INSERT IGNORE et `0` est retourné si la requête n'a pas inséré d'enregistrement.
```php
$this->add(\src\model\Clients $obj, [$ignore = FALSE]);
```

### Read, lecture d'un enregistrement
`get()` retourne une instance de \src\model\Clients avec les données de l'enregistrement dont l'ID est passé en paramètre.
`$ID` est la valeur recherchée de `IDclients` dans la table `clients`.
Par défaut, la fonction récupère tous les champs de la table. Il est possible de préciser lesquels récupérer grâce au paramètre optionnel `$champs`.
Ce dernier peut être une chaine de caractères correspondant au nom du champ ou un tableau de chaines de caractères correspondant aux noms des champs.
```php
$this->get($ID, $champs);
```

### Read, lecture de plusieurs enregistrements
`getList()` retourne un tableau d'instances de \src\model\Clients avec les données des enregistrements dont les ID sont passés en paramètre.
`$IDs` est un tableau de valeurs recherchées de `IDclients` dans la table `clients`.
Par défaut, la fonction récupère tous les champs de la table. Il est possible de préciser lesquels récupérer grâce au paramètre optionnel `$champs`.
Ce dernier peut être une chaine de caractères correspondant au nom du champ ou un tableau de chaines de caractères correspondant aux noms des champs.
```php
$this->getList($IDs, $champs);
```

### Update, modification d'un enregistrement
`update()` modifie un enregistrement dans la table.
`$object` est une instance de \src\model\Clients avec les données à mettre à jour.
Cette fonction retourne le nombre d'enregistrements modifiés en cas de succès, `false` en cas d'erreur.
```php
$this->update($object, $champs);
```

### Delete, suppression d'un enregistrement
`delete()` supprime un enregistrement dans la table.
`$ID` est la valeur recherchée de `IDclients` dans la table `clients`.
```php
$this->delete($ID);
```

### Search, recherche d'enregistrements
`search()` retourne un tableau associatif des champs demandés dans fields[]
Si `fields[]` est vide, search retourne un tableau d'IDs qu'il est possible de passer directement à `getList()`.
`$arg` est un tableau associatif facultatif. Il peut contenir les clés suivantes :
- `fields` : tableau de tableaux des champs à retourner : `'table'=><Nom de la table>, 'field'=><Nom du champ>, (Optionnel)'alias'=><Alias du champ>, (Optionnel)'function'=><avg | count | distinct | max | min | sum>`
- `special` : chaîne 'count', `$this->_nbResults` sera mis à jour avec le nombre de résultats de la requête, sans limit ni offset et sans sort. `$this->_nbResults` sera également retourné
- `join` : tableau de tableaux : `'type'=><inner | left | right | full>, 'table'=><Nom de la table>, 'on'=>['table1'=><Nom de la table>, 'field1'=><Nom du champ>, 'table2'=><Nom de la table>, 'field2'=><Nom du champ>]`
- `beforeWhere` : Chaîne à insérer avant WHERE (INNER JOIN...)
- `afterWhere` : Chaîne à insérer après WHERE (GROUP BY...)
- `start` : Premier enregistrement retourné
- `limit` : Nombre d'enregistrements retournés. Si `start `> 0, alors `limit` > 0. `limit` = 0 retourne tous les enregistrements.
- `search` : tableau de tableaux : `'table'=><Nom de la table>, 'field'=><Nom du champ>, 'operator'=>" < | > | <= | >= | = | != | in_array | not_in_array | fulltext | %fulltext | %fulltext% | fulltext% | like | not_like | %like | %not_like | %like% | %not_like% | like% | not_like% | is_null | is_not_null ", 'value'=><Valeur recherchée>`
- `subRequest` : tableau associatif : `'table"=><Nom de la table>, 'field'=><Nom du champ>, 'operator'=>' < | > | <= | >= | = | != | in | not_in ', 'subRequest'=><Nom de la sous requête (clef)>, 'fromTable'=><Nom de la table FROM de la sous requête>`
- `subRequests` : tableau associatif de tableaux ex.: `$arg['subRequests']['subRequest1']['search'][] = ...` Les sous-requêtes sont construites comme des requêtes de search classiques. 'subRequest1' est le nom de la sous-requête. Il est possible de faire des sous-requêtes imbriquées.
- `sequence` : Chaine de séquence des WHERE. Par défaut, toutes les clauses 'search' du WHERE sont séquencées avec des AND, mais il est possible de renseigner la chaine 'sequence' pour personnaliser. Par exemple : '((WHERE1 AND WHERE2) OR (WHERE3 AND WHERE4))' Les clauses Where sont numérotées de 1 à n et sont dans l'ordre du tableau 'search'. Si 'sequence' est fourni, il faut y renseigner toutes les clauses 'search' du WHERE. 'sequence' ne doit comporter que les chaînes et caractères suivants en plus des WHEREn : '(', ')', ' ', 'OR', 'AND'
- `sort` : tableau de tableaux : `'table'=><Nom de la table>, 'field'=><Nom du champ>, 'reverse'=><true | false>)`. Si `reverse` n'est pas renseigné, il est considéré comme `false`.
  Si `reverse` n'est pas précisé, il est considéré comme false

Exemple de recherche des 10 premiers clients de France triés par nom de famille
```php
$arg = ['start' => 0, 'limit' => 10, 'fields' => [], 'search' => [], 'sort' = []];

$arg['fields'][] = ['table' => 'clients', 'field' => 'IDclients']
$arg['fields'][] = ['table' => 'clients', 'field' => 'nom']

$arg['search'][] = ['table' => 'clients', 'field' => 'pays', 'operator' => '=', 'value' => 'France'];

$arg['sort'][] = ['table' => 'clients', 'field' => 'nom', 'reverse' => false];

$taClients = $clientsManager->search($arg);
```


## Cache APCu des colonnes (optionnel)

Le Manager lit la structure de chaque table utilisée dans `information_schema.columns`, une fois par table et par processus, donc à chaque requête HTTP. Depuis la version 2.3.0, un cache APCu peut partager cette lecture entre les requêtes.
Il est désactivé par défaut : sans appel à `enableColumnCache()`, APCu n'est pas sollicité et le comportement est inchangé.

### Activation au démarrage
Activer le cache une fois, au démarrage de l'application, avant le premier accès aux tables :
```php
// Retourne false si APCu est indisponible (cas par défaut en CLI) : le comportement est alors celui sans cache.
\processid\manager\Manager::enableColumnCache(300, 'mon_application-' . $deploymentId);
```
- Premier paramètre : durée de vie des entrées, en secondes (300 par défaut). Garder une durée **finie** : avec `0` (sans expiration), les entrées des anciens préfixes ne seraient jamais libérées.
- Second paramètre : préfixe des clés (voir « Invalidation au déploiement »).
- Clé : préfixe + hôte + utilisateur + base + table. La mémoire APCu est partagée par toutes les applications d'un même serveur PHP (php-fpm), d'où le préfixe et ces éléments de clé.
- Sans base configurée pour la connexion (`database`), le cache n'est pas utilisé ; un `USE` sur une connexion n'est pas compatible avec le cache.
- Seule une liste de colonnes non vide est stockée : une table absente n'est pas mémorisée.
- `Manager::disableColumnCache()` désactive le cache, `Manager::isColumnCacheEnabled()` indique s'il est actif.

### Invalidation au déploiement
Le cache ne détecte pas les changements de schéma. Utiliser un **préfixe unique par déploiement** (identifiant de build ou de déploiement, SHA, horodatage, pas un simple numéro de version), lu sans coût à chaque requête et qui change **après la fin des migrations** : les anciennes entrées ne sont plus lues et expirent avec leur durée de vie. Aucune purge n'est à lancer.
- Migration jouée hors déploiement : changer le préfixe, ou attendre la durée de vie.
- Ne supprimer, renommer ou changer le type d'une colonne qu'au déploiement suivant : l'ancien code sert encore du trafic pendant la bascule.
- Un cache périmé n'est pas toujours visible : une colonne ajoutée est ignorée sans erreur par `add()` et `update()`, une colonne supprimée ou renommée provoque des erreurs SQL.

### CLI et `clearColumnCache()`
- APCu est désactivé par défaut en CLI (`apc.enable_cli=0`) : dans les scripts et les tâches planifiées, `enableColumnCache()` retourne `false` et les colonnes sont lues dans `information_schema`, comme sans cache.
- Avec `apc.enable_cli=1`, la mémoire APCu d'un processus CLI lui est propre : elle n'est partagée ni avec le serveur web ni avec les autres scripts.
- `Manager::clearColumnCache()` supprime les entrées du préfixe configuré, uniquement dans la mémoire APCu du processus qui l'exécute. Pour vider le cache du serveur web, il faut l'appeler **depuis le serveur web** ; en CLI, il retourne `false`. La liste des colonnes déjà lue par le processus courant n'est pas concernée.
- Après un changement de schéma, les autres moyens d'invalider le cache sont le changement de préfixe (recommandé) et le redémarrage complet du service PHP (un simple *reload* ne suffit pas toujours).


## Débogage
Il est possible d'activer ou de désactiver le débogage avec `$this->setDebug(TRUE | FALSE)`.
Quand il est actif, `$this->debugTxt()` contient la dernière requête et les éventuelles valeurs des binds.
Le buffer de débogage est vidé lors de sa lecture : `$this->debugTxt()`, ou lors de son initialisation : `$this->setDebug(TRUE | FALSE)`.
