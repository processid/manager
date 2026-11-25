# Manager
Système de gestion et de connexion de base de données.

## Installation :
Ajoutez à votre fichier composer.json dans la section require, "processid/manager": "3.0.0". Puis lancez la commande
composer update. Voici un exemple de fichier composer.json avec uniquement l'usage du Manager.
```json
{
    "require": {
        "processid/manager": "3.0.0"
    },
    "autoload": {
        "psr-4": {
            "src\\": "src/"
        }
    }
}
```

# Utilisation

## ConnectionManager :
Le `Manager` permet d’interagir avec la base de données via un objet `DbConnect`.  
Il ne contient aucune logique de récupération de configuration.

La gestion des connexions est entièrement déléguée à une classe centrale :  
`ConnectionManager`.

Cette architecture permet :

- d’isoler le Manager de toute source de configuration
- de rendre le package portable (compatible Composer)
- de gérer plusieurs connexions (main, read_only, etc.)
- de laisser l’application décider d’où provient la configuration (JSON, Config, .env, variables d’environnement, secrets manager, etc.)

Avant d’utiliser un `Manager`, l’application doit déclarer les configurations au démarrage (bootstrap, index.php, kernel, CLI, etc.).

## Exemple

```php
ConnectionManager::setConfig(['main' => [
    'type'        => 'mysql',
    'host'        => 'localhost',
    'database'    => 'dbname',
    'user'        => 'dbuser',
    'pass'        => 'dbpassword',
    'charset'     => 'utf8mb4',
    'key_aes256'  => '...',
    'key_hash512' => '...',
    'method'      => 'aes-256-cbc'
], 'read_only' => [
    'type'        => 'mysql',
    'host'        => 'localhost',
    'database'    => 'dbnamero',
    'user'        => 'dbuserro',
    'pass'        => 'dbpasswordro',
    'charset'     => 'utf8mb4',
    'key_aes256'  => '...',
    'key_hash512' => '...',
    'method'      => 'aes-256-cbc'
]);
```

> **`charset`** est optionnel (défaut `utf8`). Utilisez `utf8mb4` pour prendre en charge les
> caractères 4 octets (emojis, etc.). La collation `{charset}_unicode_ci` doit exister pour le
> charset choisi.
>
> Les clés de chiffrement **`key_aes256`**, **`key_hash512`** et **`method`** vont **ensemble** :
> fournissez-les **toutes les trois** pour activer le chiffrement transparent des champs
> `#[Encrypted]`, ou **aucune** pour le désactiver. Un jeu partiel lève une exception.

## Héritage de la classe Manager

`Manager.php` est une classe abstraite qui doit être héritée par autant de classes filles que de tables que vous souhaitez interroger avec le Manager.
On utilise des attributs de classe PHP 8.0 pour configurer un manager.

### Attributs de classe
#### DbFactory :
Attribut qui s'applique au class et qui permet de définir la factory de connexion à la base de données pour la class manager fille.
Cette attribute est optionnel, s'il n'est pas défini, la première factory dans le fichier de configuration sera utilisée.

#### ClassName :
Attribut qui s'applique au class et qui permet de définir le nom de la classe (modèle) qui gère l'objet fourni au manager.

#### Table :
Attribut qui s'applique au class et qui permet de définir le nom de la table représentée par la class manager fille.

Voici un exemple de classe fille de `Manager.php` avec les différents attributs de classe :
Il est à noter que les attributes utilisé doit être importé (avec le __use__) dans la class ou on les utilise.

```php
<?php
    
    use processid\manager\attributes\DbFactory;
    use processid\manager\attributes\ClassName;
    use processid\manager\attributes\Table;
    use processid\manager\Manager;
    
    #[DbFactory('main')]
    #[ClassName('\src\model\Test')]
    #[Table('nom_table')]
    class TestManager extends Manager
    {
        public function __construct()
        {
            parent::__construct();
        }
    }
?>
```

## Model

On utilise des attributs de classe PHP 8.0 pour configurer un modèle.

### Attributs
#### Field :
Attribut qui s'applique aux propriétés de la class et qui permet de définir le nom du champ de la table représentée par la propriété.
Si le nom du champ n'est pas spécifié, le nom de la propriété sera utilisé.

#### ID :
Attribut qui s'applique aux propriétés de la class et qui permet de définir la propriété comme étant la clé primaire de la table.

#### Encrypted :
Attribut qui s'applique aux propriétés de la class et qui permet de définir la propriété comme étant chiffrée.

__Note__ : Pour les attributs `ID` et `Encrypted`, l'attribute `Field` est obligatoire avant.

```php
<?php
    namespace src\model;
    
    use processid\manager\attributes\Field;
    use processid\manager\attributes\ID;
    use processid\manager\attributes\Encrypted;
    use processid\manager\Manager;
    use processid\manager\Model;
    
    class Test extends Model
    {
        #[Field('test_id')]
        #[ID]
        private $idTest;
        
        #[Field('name')]
        private $name;
        
        #[Field('encrypted')]
        #[Encrypted]
        private $encrypted;
    }
?>
```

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

### Create et update, ajout et modification d'un enregistrement

`persist()` ajoute un nouvel enregistrement dans la table si l'id de l'objet n'est pas spécifié sinon modifie l'enregistrement correspondant.
`$object` est une instance de la classe modèle avec les données à insérer ou à modifier.
`$fields` Seulement pour l'action modifiée. C'est un tableau correspondant aux noms des champs à modifier. Si non spécifié, tous les champs sont pris en compte.
`$ignore` Seulement pour l'action ajoutée. La requête devient `INSERT IGNORE` et lève une exception si la requête n'a pas inséré d'enregistrement.
En cas d'erreur, la fonction lève une exception.
En cas de succès, la fonction retourne l'ojet passé en paramètre avec son ID d'enregistrement.
```php
$this->persist(\src\model\Clients $object, [$ignore = FALSE]);
```

### Read, lecture d'un enregistrement
`findById()` retourne une instance de \src\model\Clients avec les données de l'enregistrement dont l'ID est passé en paramètre.
`$ID` est la valeur recherchée de `IDclients` dans la table `clients`.
Par défaut, la fonction récupère tous les champs de la table. Il est possible de préciser lesquels récupérer grâce au paramètre optionnel `$champs`.
Ce dernier peut être une chaine de caractères correspondant au nom du champ ou un tableau de chaines de caractères correspondant aux noms des champs.
```php
$this->findById($ID, $champs);
```

### Read, lecture de plusieurs enregistrements
`findByIds()` retourne un tableau d'instances de \src\model\Clients avec les données des enregistrements dont les ID sont passés en paramètre.
`$IDs` est un tableau de valeurs recherchées de `IDclients` dans la table `clients`.
Par défaut, la fonction récupère tous les champs de la table. Il est possible de préciser lesquels récupérer grâce au paramètre optionnel `$champs`.
Ce dernier peut être une chaine de caractères correspondant au nom du champ ou un tableau de chaines de caractères correspondant aux noms des champs.
```php
$this->findByIds($IDs, $champs);
```

### Delete, suppression d'un enregistrement
`delete()` supprime un enregistrement dans la table.
`$ID` est la valeur recherchée de `IDclients` dans la table `clients`.
```php
$this->delete($ID);
```

### findBy, recherche d'enregistrements
`findBy()` retourne un tableau d'objet et par rapport aux champs demandés dans fields[].
Par défaut l'objet du modèle est retourné suivant les fields demander (si non spécifié, on retourne l'intégralité de l'objet).
Sinon, on peut passer en 2ème paramètre le nom de la class à retourner Pour hydrater l'objet, il se base sur les setters de la class qui seront en rapport avec les fields demandés (l'alias en utilisé en priorité).
Si `fields[]` est vide, on retourne un tableau d'objet avec toutes les données de la table.
`$arg` est un tableau associatif facultatif. Il peut contenir les clés suivantes :
- `fields` : tableau de tableaux des champs à retourner : `'table'=><Nom de la table>, 'field'=><Nom du champ>, (Optionnel)'alias'=><Alias du champ>`
- `beforeWhere` : Chaîne à insérer avant WHERE (INNER JOIN...)
- `afterWhere` : Chaîne à insérer après WHERE (GROUP BY...)
- `start` : Premier enregistrement retourné
- `limit` : Nombre d'enregistrements retournés. Si `start `> 0, alors `limit` > 0. `limit` = 0 retourne tous les enregistrements.
- `search` : tableau de tableaux : `'table'=><Nom de la table>, 'field'=><Nom du champ>, 'operator'=>" < | > | <= | >= | = | != | in_array | not_in_array | fulltext | %fulltext | %fulltext% | fulltext% | like | not_like | %like | %not_like | %like% | %not_like% | like% | not_like% | is_null | is_not_null ", 'value'=><Valeur recherchée>`
- `sequence` : Chaine de séquence des WHERE. Par défaut, toutes les clauses 'search' du WHERE sont séquencées avec des AND, mais il est possible de renseigner la chaine 'sequence' pour personnaliser. Par exemple : '((WHERE1 AND WHERE2) OR (WHERE3 AND WHERE4))' Les clauses Where sont numérotées de 1 à n et sont dans l'ordre du tableau 'search'. Si 'sequence' est fourni, il faut y renseigner toutes les clauses 'search' du WHERE. 'sequence' ne doit comporter que les chaînes et caractères suivants en plus des WHEREn : '(', ')', ' ', 'OR', 'AND'
- `sort` : tableau de tableaux : `'table'=><Nom de la table>, 'field'=><Nom du champ>, 'reverse'=><true | false>)`. Si `reverse` n'est pas renseigné, il est considéré comme `false`.

Exemple de recherche des 10 premiers clients de France triés par nom de famille
```php
$arg = ['start' => 0, 'limit' => 10, 'fields' => [], 'search' => [], 'sort' = []];

$arg['fields'][] = ['table' => 'clients', 'field' => 'IDclients']
$arg['fields'][] = ['table' => 'clients', 'field' => 'nom']

$arg['search'][] = ['table' => 'clients', 'field' => 'pays', 'operator' => '=', 'value' => 'France'];

$arg['sort'][] = ['table' => 'clients', 'field' => 'nom', 'reverse' => false];

// Retourner un tableau d'objet model Clients
$taClients = $clientsManager->findBy($arg);

// Retourner un tableau d'objet quelquonque
$taClients = $clientsManager->findBy($arg, '\src\Obj\ClientsCustom');
```

### countBy, nombre d'enregistrements
`countBy()` retourne le nombre d'enregistrements de la table.
Elle repose sur le même principe qu'un `findBy()` mais ne retourne que le nombre d'enregistrements.

```php
$arg = ['start' => 0, 'limit' => 10, 'fields' => [], 'search' => [], 'sort' = []];

$arg['fields'][] = ['table' => 'clients', 'field' => 'IDclients']
$arg['fields'][] = ['table' => 'clients', 'field' => 'nom']

$arg['search'][] = ['table' => 'clients', 'field' => 'pays', 'operator' => '=', 'value' => 'France'];

$arg['sort'][] = ['table' => 'clients', 'field' => 'nom', 'reverse' => false];

$nbItems = $clientsManager->countBy($arg);
```

### findAll, tous les enregistrements
`findAll()` retourne un tableau d'objet et par rapport aux champs demandés dans fields[]. Un tri peut être effectué sur les données.

```php
/**
 * format sort : nom_colonne => constante du class Manager SORT_ASC ou SORT_DESC
 */
$this->persist($fields, [$sort = array()]);
```

### countAll, nombre d'enregistrements
`countAll()` retourne le nombre d'enregistrements de la table.

```php
$this->countAll();
```

## Débogage
`$this->debugTxt()` contient la dernière requête et les éventuelles valeurs des binds.

## Caches des métadonnées

### Cache par classe (automatique)
Les métadonnées d'un Manager (attributs de classe, champs `#[Field]`, `#[ID]`, `#[Encrypted]` du modèle) ne dépendent que
de sa classe : elles sont calculées au premier `new` de chaque classe dans le processus, puis réutilisées par les `new`
suivants. Aucune configuration n'est nécessaire. La connexion est toujours demandée à `ConnectionManager::get()` à chaque
construction (elle n'est jamais mise en cache), et une initialisation en erreur n'est pas mémorisée.

Comme la liste des colonnes lue dans `information_schema`, ces métadonnées sont figées pour la durée du processus : un
changement de schéma est vu au processus suivant. Dans un processus long (démon, worker) ou dans des tests, après un
changement de schéma :

```php
Manager::clearMetadataCache(); // vide le cache par classe et la liste des colonnes du processus
```

### Cache APCu des colonnes (optionnel, désactivé par défaut)
En web, chaque requête est un nouveau processus : la lecture des colonnes dans `information_schema.columns` est refaite à
chaque requête pour chaque table utilisée. Elle peut être partagée entre les processus via APCu, en l'activant au démarrage
de l'application (au même endroit que `ConnectionManager::setConfig()`) :

```php
// $ttl : durée de vie en secondes (0 = sans expiration, à éviter avec un préfixe versionné) ; $prefix : distingue les applications
// partageant APCu et invalide le cache au déploiement (voir « Invalidation au déploiement » ci-dessous).
Manager::enableColumnCache(ttl: 300, prefix: 'mon_application'); // retourne false si APCu est indisponible
```

- Sans cet appel, aucun appel APCu n'est fait : comportement identique à l'absence de cache.
- Si APCu est absent ou désactivé (`apcu_enabled()` faux, cas par défaut en CLI où `apc.enable_cli=0`),
  `enableColumnCache()` retourne `false` et rien ne change.
- Clé : préfixe + hôte + base (configurés pour la connexion) + table. Une table absente (aucune colonne) n'est pas mémorisée.
  Le préfixe ne doit pas contenir le caractère `|`. La clé ne contient pas l'utilisateur : deux profils de connexion qui
  partagent hôte et base partagent la même entrée.
- Le cache vit dans la mémoire partagée du processus maître PHP (php-fpm ou SAPI web) : il est partagé par toutes les
  applications de ce maître et survit d'une requête à l'autre jusqu'à son invalidation (voir la puce suivante).
- Après un changement de schéma : changer le préfixe (recommandé, voir « Invalidation au déploiement » ci-dessous), redémarrer
  complètement le service PHP (ne pas compter sur un simple *reload*), appeler `Manager::clearColumnCache()` **depuis le SAPI
  web** (la mémoire APCu de la CLI est distincte ; il ne vide que le préfixe configuré et que le serveur qui l'exécute), ou
  attendre l'expiration du TTL.
- `Manager::disableColumnCache()` désactive le cache, `Manager::isColumnCacheEnabled()` indique s'il est actif.

#### Invalidation au déploiement
Le paquet ne détecte pas qu'un schéma a changé : tant qu'une entrée APCu existe, elle est servie telle quelle. Effets d'un
cache périmé après une migration :

- colonne **ajoutée** : ignorée sans erreur par les lectures par défaut (`SELECT` sans liste de champs) et par les écritures ;
  si un modèle déclare un `#[Field]` sur cette colonne, le `new` du Manager lève l'exception « Le champ … n'existe pas dans
  la table … » ;
- colonne **supprimée ou renommée** : erreurs SQL « Unknown column » pour tout le trafic qui lit l'entrée périmée ;
- type, longueur, nullabilité ou valeur par défaut **modifiés** : aucune erreur, mais des types de bind ou des contrôles
  obsolètes.

Recette recommandée : passer à `enableColumnCache()` un **préfixe unique par déploiement** (identifiant de build ou de
déploiement, par exemple un SHA ou un horodatage ; pas un simple numéro de version qu'un correctif de schéma ne ferait pas
changer). Toutes les clés changent alors : aucune purge n'est à lancer, y compris depuis un script de déploiement en CLI, et
les entrées des déploiements précédents expirent avec le TTL.

```php
Manager::enableColumnCache(ttl: 300, prefix: 'mon_application-' . $deploymentId);
```

Règles de livraison :

- Le préfixe doit être lu sans coût à chaque requête (variable d'environnement ou paramètre généré au déploiement), jamais
  calculé ni lu sur disque à chaque requête.
- Il doit changer **après la fin des migrations** : générer la nouvelle valeur dans l'étape de purge des caches, exécutée après
  les scripts de migration, puis basculer le trafic. Si le préfixe change avant la fin d'une migration, les colonnes lues avant
  celle-ci restent en cache sous le nouveau préfixe jusqu'à l'expiration du TTL (300 s par défaut) ; symptôme typique :
  l'exception « Le champ … n'existe pas dans la table … ». Si la base est lue sur un réplica, attendre la fin de la
  réplication avant de changer le préfixe.
- Une migration jouée en dehors d'un déploiement (script manuel, correctif) ne change pas le préfixe : changer le préfixe, ou
  attendre l'expiration du TTL.
- Les migrations doivent rester **compatibles avec la version précédente du code** (expand/contract) : l'ancien code sert encore
  du trafic pendant la bascule. Ajouter une colonne dans le déploiement N ; ne supprimer, renommer ou changer le type d'une
  colonne que dans le déploiement N+1, quand plus aucun processus du déploiement N ne sert de trafic.
- Retour arrière du code : ne pas compter sur les entrées de l'ancien préfixe (elles peuvent décrire un schéma antérieur à une
  migration déjà appliquée) ; utiliser un nouveau préfixe.
- Changement de serveur ou de moteur derrière un même hôte (par exemple MariaDB vers MySQL ou Aurora) : changer le préfixe.
- Le TTL est un filet de sécurité, pas le mécanisme d'invalidation. Ne pas utiliser `ttl: 0` avec un préfixe qui change à chaque
  déploiement : les entrées des anciens préfixes ne seraient jamais libérées.
- APCu est local à chaque serveur ou pool PHP : `Manager::clearColumnCache()` n'agit que sur celui qui l'exécute et que sur le
  préfixe configuré. Sur plusieurs serveurs, seul le changement de préfixe est fiable.
- Les processus CLI de longue durée (démons, workers) ne bénéficient pas d'APCu (`apc.enable_cli=0` par défaut) et gardent la
  liste des colonnes de leur processus : les redémarrer après une migration, ou appeler `Manager::clearMetadataCache()`. Dans un
  script de migration, appeler `Manager::clearMetadataCache()` après un `ALTER TABLE` pour que la nouvelle colonne soit vue par
  le même processus ; si ce script s'exécute avec le cache APCu actif (SAPI web), appeler aussi `Manager::clearColumnCache()`,
  sinon l'entrée APCu périmée est relue.

Mémoire : une entrée contient les lignes `information_schema` d'une table (de l'ordre de quelques centaines d'octets par colonne,
soit plusieurs Ko à quelques dizaines de Ko pour une table large). `apc.shm_size` (32 Mo par défaut, partagé avec les autres
usages d'APCu du même service PHP) doit être dimensionné en conséquence ; sa modification demande un redémarrage complet du
service. Si APCu est plein, la lecture retombe sur `information_schema` sans erreur ; surveiller les expulsions avec
`apcu_sma_info()` et `apcu_cache_info()`.

## QueryBuilder

La classe QueryBuilder permet de construire des arguments de requêtes complexes pour les fonctions findBy, countBy, updateBy et deleteBy d'un
objet Manager. Elle fournit une interface fluide pour gérer la sélection de champs, les conditions de recherche, les tris, les jointures,
les regroupements, et bien plus, tout en respectant les contraintes des tables associées au Manager.

### Utilisation
Pour utiliser QueryBuilder, vous devez d'abord disposer d'une instance de Manager.

Dans cette exemple on va chercher le tableau d'agrument pour avoir les 10 premiers enregistrements de la table `nom_table` avec les champs `id` et `name` triés par `created_at` en ordre décroissant, et où le champ `name` contient la chaîne `test` ou champ `id` est entre 1 à 20 :
```php
use processid\manager\QueryBuilder;
use processid\manager\enum\QueryOperator;

$manager = new SomeManager(); // Une instance de Manager
$queryBuilder = new QueryBuilder($manager);

$args = $queryBuilder
    ->field('id')
    ->field('name',)
    ->search('name', 'test', QueryOperator::LIKE_BOTH)
    ->orSearch('id', range(1, 20), QueryOperator::IN_ARRAY)
    ->sort('created_at', true)
    ->limit(10, 0)
    ->build();
```

### Action final du queryBuilder
Avec le queryBuilder, vous pouvez effectuer les actions finales suivantes :
- **build** : Construit les arguments de requête
- **run** : Exécute la requête et retourne le résultat
- **update** : Avec un paramètre tableau de champs à modifier, exécute la requête en faisant un update des resultats par rapport au critère en paramètre et retourne le nombre de lignes affectées
- **delete** : Exécute la requête en suppriment les résultats et retourne le nombre de lignes affectées

exemple :

```php
$qb = $queryBuilder
    ->field('id')
    ->field('name',)
    ->search('name', 'test', QueryOperator::LIKE_BOTH)
    ->orSearch('id', range(1, 20), QueryOperator::IN_ARRAY)
    ->sort('created_at', true)
    ->limit(10, 0);

// Construit les arguments de requête
$args = $qb->build();

// Exécute la requête et retourne le résultat
$result = $qb->run();

// update des resultats par rapport au critère en paramètre et retourne le nombre de lignes affectées
$nbElementAffecte = $qb->update(['name' => 'test update']);

// Exécute la requête en suppriment les résultats et retourne le nombre de lignes affectées
$nbElementAffecte = $qb->delete();
```