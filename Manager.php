<?php
/*
// Classe de connexion à la base de données
// Cette classe doit être héritée
// Voici un exemple de classe enfant:

class Clients extends \ProcessID\Manager\Manager {

    // Il est possible d'utiliser des colonnes chiffrées:
    $this->setEncryptedFields(array('nom'=>true,'email'=>true,'tel'=>true,'siret'=>true));

    // Si malgré le chiffrement, certains champs doivent rester triables:
    // Il faut utiliser le démon pour renseigner les colonnes de tri
    $this->setEncryptedFieldsSortable(array('nom'=>true,'email'=>true));

    public function __construct(\ProcessID\Manager\DbConnect $db) {
        $this->setDb($db);
        $this->setTableName('clients'); // Nom de la table de BD
        $this->setTableIdField('IDclients');  // Nom du champ ID de la table
        $this->setClassName('\src\model\Clients'); // Nom de la classe gérant l'objet fourni au manager
    }
}

// EXEMPLES D'UTILISATION:

// Il est possible de chiffrer toute une colonne:
// Attention, peut prendre beaucoup de temps suivant le nombre d'enregistrements
// La colonne doit être suffisamment large pour accueillir la chaîne chiffrée
$this->encrypt_column($champ);

// Et l'opération inverse:
$this->decrypt_column($champ);

// Le tri sur une colonne chiffrée se fait sur une colonne INT indexée qui porte le nom de la colonne chiffrée +'_tri'
// Il est possible de créer automatiquement les colonnes manquantes avec leurs index:
$this->create_encrypted_fields_sortable();

// En cas d'erreur SQL, encrypt_column(), decrypt_column() et create_encrypted_fields_sortable() retournent FALSE et renseignent errorTxt

// CREATE:
// Le nouvel ID est enregistré dans $this->IDclients()
// En cas d'erreur, retourne FALSE et renseigne errorTxt
// En cas de succès, retourne l'ID créé
// Si on positionne $ignore à TRUE, la requête devient "INSERT IGNORE" et 0 est retourné si la requête n'a pas inséré d'enregistrement
$this->add(\src\model\Clients $obj, [$ignore = FALSE]);

// READ:
// get() retourne une instance de \src\model\Clients
// $ID est la valeur recherchée de IDclients
// Paramètre optionnel : $champs est un champ ex: 'nom', un tableau de champs ex: array('nom','tel') ou '*'
// Par défaut, si $champs n'est pas fourni, tous les champs sont hydratés
$this->get($ID, $champs);

// getList() retourne un tableau d'instances de \src\model\Clients
// $ta_IDs est un tableau d'IDclients
// Paramètre optionnel : $champs est un champ ex: 'nom', un tableau de champs ex: array('nom','tel') ou '*'
// Par défaut, si $champs n'est pas fourni, tous les champs sont hydratés
$this->getList($ta_IDs, $champs);

// UPDATE
// Paramètre optionnel : $champs est un champ ex: 'nom' ou un tableau de champs ex: array('nom','tel')
// Par défaut, si $champs n'est pas fourni, tous les champs sont mis à jour
// Update retourne le nombre d'enregistrements modifiés
// En cas d'erreur, retourne FALSE et renseigne errorTxt
$this->update($object, [$champs]);

// DELETE
$this->delete($ID);

SEARCH:
// search() retourne un tableau associatif des champs demandés dans fields[]
// Si fields[] est vide, search retourne un tableau d'ID qu'il est possible de passer directement à getList()
// $arg : tableau associatif facultatif
// 'fields' => tableau de tableaux des champs à retourner : 'table'=><Nom de la table>, 'field'=><Nom du champ>, (Optionnel)'alias'=><Alias du champ>, (Optionnel)'function'=><avg | count | distinct | max | min | sum>
// 'special' chaîne : 'count' ,$this->_nbResults sera mis à jour avec le nombre de résultats de la requête, sans limit ni offset et sans sort. $this->_nbResults sera également retourné
// 'join' => tableau de tableaux : 'type'=><inner | left | right | full>, 'table'=><Nom de la table>, 'on'=>['table1'=><Nom de la table>, 'field1'=><Nom du champ>, 'table2'=><Nom de la table>, 'field2'=><Nom du champ>]
// 'beforeWhere' => <Chaîne à insérer avant WHERE (INNER JOIN...)>
// 'afterWhere' => <Chaîne à insérer après WHERE (GROUP BY...)>
// 'groupBy' => tableau de tableaux : 'table'=><Nom de la table>, 'field'=><Nom du champ>
// 'start' => <Premier enregistrement retourné>
// 'limit' => <Nb enregistrements retournés> défaut: tout est retourné (limit doit être > 0 si start est > 0)
// 'search' => tableau de tableaux : 'table'=><Nom de la table>, 'field'=><Nom du champ>, 'operator'=>" < | > | <= | >= | = | != | in_array | not_in_array | fulltext | %fulltext | %fulltext% | fulltext% | like | not_like | %like | %not_like | %like% | %not_like% | like% | not_like% | is_null | is_not_null ", 'value'=><Valeur recherchée>
// 'subRequest' => tableau associatif : 'table"=><Nom de la table>, 'field'=><Nom du champ>, 'operator'=>' < | > | <= | >= | = | != | in | not_in ', 'subRequest'=><Nom de la sous requête (clef)>, 'fromTable'=><Nom de la table FROM de la sous requête>
// 'subRequests' => tableau associatif de tableaux ex.: $arg['subRequests']['subRequest1']['search'][] = ... Les sous-requêtes sont construites comme des requêtes de search classiques. 'subRequest1' est le nom de la sous-requête. Il est possible de faire des sous-requêtes imbriquées.
// 'sequence' => <Chaîne de séquencement du WHERE>
//      Par défaut, toutes les clauses 'search' du WHERE sont séquencées avec des AND, mais il est possible de renseigner la chaine 'sequence' pour personnaliser
//      Par exemple : '((WHERE1 AND WHERE2) OR (WHERE3 AND WHERE4))' Les clauses Where sont numérotées de 1 à n et sont dans l'ordre du tableau 'search'. Si 'sequence' est fourni, il faut y renseigner toutes les clauses 'search' du WHERE.
//      'sequence' ne doit comporter que les chaînes et caractères suivants en plus des WHEREn : '(', ')', ' ', 'OR', 'AND'
// 'sort' => tableau de tableaux : 'table'=><Nom de la table>, 'field'=><Nom du champ>, 'reverse'=><true | false>)
// Si 'reverse' n'est pas précisé, il est considéré comme false

// exemple de recherche
$arg = array('start'=>0,'limit'=>0,'fields'=>array(),'search'=>array(),'sort'=>array());
$arg['start'] = 0;
$arg['limit'] = 10;
$arg['fields'][] = array('table'=>'clients','field'=>'IDclients');
$arg['fields'][] = array('table'=>'clients','field'=>'nom');
$arg['sort'][] = array('table'=>'clients','field'=>'nom','reverse'=>false);
search($arg);

Débogage:
Il est possible d'activer ou de désactiver le débogage avec $this->setDebug(TRUE | FALSE);
Quand il est actif, $this->debugTxt() contient la dernière requête et les éventuelles valeurs des binds
Le buffer de débogage est vidé lors de sa lecture : $this->debugTxt(), ou lors de son initialisation : $this->setDebug(TRUE | FALSE)

*/
namespace processid\manager;

/**
 * @version 2.2.0
 */

abstract class Manager {
    protected $db;
    protected $crypt;
    protected $tableName;
    protected $tableIdField;
    protected $className; // Nom de la classe des objets retournés par get() et getList()
    protected $errorTxt;
    protected $debug = false;
    protected $debugTxt = '';
    private $_nbResults;
    private $_encryptedFields = array();
    private $_encryptedFieldsSortable = array();
    private $_encryptedFieldsSortableCreate = false;
    private $_request = '';
    private $_ta_bind = array();
    private $_count_bind = 0;
    private $_ta_request_tables = array();

    // La liste des champs est partagée entre toutes les classes qui héritent de la classe Manager (<table>Manager)
    private static $_fieldsList = array();

    // Cache APCu optionnel des colonnes (information_schema.columns), partagé entre les processus : désactivé par défaut
    private const COLUMN_CACHE_NAMESPACE = 'processid.manager.columns'; // Préfixe commun des clés APCu
    private static $_columnCacheEnabled = false;
    private static $_columnCacheTtl = 300; // Durée de vie des entrées en secondes, 0 = sans expiration
    private static $_columnCachePrefix = ''; // Préfixe applicatif des clés

    public function setDb(\processid\manager\DbConnect $db) {
        $this->db = $db;
    }

    function tableName() { return $this->tableName; }
    function tableIdField() { return $this->tableIdField; }
    function className() { return $this->className; }
    function errorTxt() { return $this->errorTxt; }
    function encryptedFields() { return $this->_encryptedFields; }
    function encryptedFieldsSortable() { return $this->_encryptedFieldsSortable; }
    function encryptedFieldsSortableCreate() { return $this->_encryptedFieldsSortableCreate; }
    function nbResults() { return $this->_nbResults; }
    
    public function debug() { return $this->debug; }
    
    public function debugTxt() {
        $texte = $this->debugTxt;
        $this->debugTxt = '';
        return $texte;
    }
    
    public function setDebug($debug) {
        if (is_bool($debug)) {
            $this->debug = $debug;
            $this->debugTxt = '';
        }
    }
    
    private function setDebugTxt($texte) {
        if (strlen($this->debugTxt)) { $this->debugTxt .= "\n"; }
        $this->debugTxt .= $texte;
    }

    /**
     * Active le cache APCu des colonnes des tables (lecture de information_schema.columns), partagé entre les processus.
     *
     * Désactivé par défaut. Sans APCu (extension absente ou apcu_enabled() faux, cas habituel en CLI), le cache reste
     * désactivé et la méthode retourne false : le comportement est alors celui sans cache.
     *
     * @param int $ttl Durée de vie des entrées en secondes (0 = sans expiration, purge par clearColumnCache() ; à éviter avec un
     * préfixe qui change à chaque déploiement : les entrées des anciens préfixes ne seraient jamais libérées).
     * @param string $prefix Préfixe des clés, pour distinguer plusieurs applications partageant le même APCu et pour invalider le
     * cache au déploiement : le faire changer à chaque déploiement, après les migrations (voir README).
     * @return bool true si le cache est actif.
     */
    public static function enableColumnCache($ttl = 300, $prefix = '') {
        if (!function_exists('apcu_enabled') || !apcu_enabled()) {
            self::$_columnCacheEnabled = false;
            return false;
        }

        self::$_columnCacheTtl = max(0, (int) $ttl);
        self::$_columnCachePrefix = (string) $prefix;
        self::$_columnCacheEnabled = true;

        return true;
    }

    /**
     * Désactive le cache APCu des colonnes (les entrées déjà stockées ne sont pas supprimées : voir clearColumnCache()).
     */
    public static function disableColumnCache() {
        self::$_columnCacheEnabled = false;
    }

    /**
     * Indique si le cache APCu des colonnes est actif.
     *
     * @return bool
     */
    public static function isColumnCacheEnabled() {
        return self::$_columnCacheEnabled;
    }

    /**
     * Supprime de APCu les entrées du cache des colonnes portant le préfixe configuré (par exemple après un changement
     * de schéma). La liste des colonnes déjà lue par le processus courant (fieldsList()) n'est pas concernée.
     *
     * En CLI (avec apc.enable_cli=1), la mémoire APCu est propre au processus : ses entrées sont supprimées, mais le cache
     * du serveur web n'est pas vidé, d'où le retour false.
     *
     * @return bool true si les entrées ont été supprimées dans un SAPI web ; false si APCu n'est pas disponible ou en CLI.
     */
    public static function clearColumnCache() {
        if (!function_exists('apcu_enabled') || !apcu_enabled() || !class_exists('APCUIterator')) {
            return false;
        }

        $pattern = '/^' . preg_quote(self::COLUMN_CACHE_NAMESPACE . '|' . rawurlencode(self::$_columnCachePrefix) . '|', '/') . '/';
        apcu_delete(new \APCUIterator($pattern, APC_ITER_KEY));

        return !in_array(PHP_SAPI, array('cli', 'phpdbg'), true);
    }

    function fieldsList() {
        if (!isset(self::$_fieldsList[$this->tableName()]) || !is_array(self::$_fieldsList[$this->tableName()])) {
            $this->recordFields();
        }
        return self::$_fieldsList;
    }

    function setTableName($tableName) {
        $this->tableName = $tableName;
    }

    function setClassName($className) {
        $this->className = $className;
    }

    function setErrorTxt($errorTxt) {
        $this->errorTxt = $errorTxt;
    }

    function setTableIdField($tableIdField) {
        $this->tableIdField = $tableIdField;
    }

    function setEncryptedFields($encryptedFields) {;
        if (is_array($encryptedFields)) {
            $this->_encryptedFields = $encryptedFields;
        } else {
            $this->_encryptedFields = array();
        }
    }

    function setEncryptedFieldsSortable($encryptedFieldsSortable) {;
        if (is_array($encryptedFieldsSortable)) {
            $this->_encryptedFieldsSortable = $encryptedFieldsSortable;
        } else {
            $this->_encryptedFieldsSortable = array();
        }
    }

    function setEncryptedFieldsSortableCreate($encryptedFieldsSortableCreate) {;
        if ($encryptedFieldsSortableCreate) {
            $this->_encryptedFieldsSortableCreate = true;
        } else {
            $this->_encryptedFieldsSortableCreate = false;
        }
    }

    function setNbResults($nbResults) {
        $this->_nbResults = $nbResults;
    }

    function isEncrypted($field) {
        if (is_array($this->encryptedFields())) {
            return array_key_exists($field,$this->encryptedFields());
        }
    }

    function isEncryptedSortable($field) {
        if (is_array($this->encryptedFieldsSortable())) {
            return array_key_exists($field,$this->encryptedFieldsSortable());
        }
    }

    function fieldExists($field) {
        $list_fields = $this->fieldsList();

        if (!isset($list_fields[$this->tableName()]) || !is_array($list_fields[$this->tableName()])) {
            $this->recordFields();
            $list_fields = $this->fieldsList();
        }
        return array_key_exists($field,$list_fields[$this->tableName()]);
    }

    function recordFields() {
        $requete = 'SELECT COLUMN_NAME, COLUMN_DEFAULT, IS_NULLABLE, DATA_TYPE, CHARACTER_MAXIMUM_LENGTH, CHARACTER_OCTET_LENGTH, NUMERIC_PRECISION, NUMERIC_SCALE, COLUMN_KEY, EXTRA';
        $requete .= ' FROM information_schema.columns';
        $requete .= ' WHERE table_name=:tableName';
        $requete .= ' AND table_schema=DATABASE()';

        // Cache APCu des colonnes (désactivé par défaut : $cacheKey vaut alors null et APCu n'est pas sollicité)
        $cacheKey = $this->_columnCacheKey();
        $rows = null;
        if ($cacheKey !== null) {
            $cached = apcu_fetch($cacheKey, $success);
            if ($success && is_array($cached)) {
                $rows = $cached;
            }
        }

        if ($rows === null) {
            $query = $this->db->pdo()->prepare($requete);
            if ($query === false) {
                trigger_error('Erreur dans recordFields():prepare() - ' . implode(' - ', $this->db->pdo()->errorInfo()) . ' - ' . $requete,E_USER_ERROR);
                return false;
            }

            $query->bindValue(':tableName', $this->tableName(), \PDO::PARAM_STR);

            if ($query->execute() === false) {
                trigger_error('Erreur dans recordFields():execute() - ' . self::errorInfoText($query->errorInfo()) . ' - ' . $requete,E_USER_ERROR);
                return false;
            }

            $rows = array();
            while ($results = $query->fetch(\PDO::FETCH_ASSOC)) {
                $rows[] = $results;
            }

            // Seul un résultat non vide est partagé (une table absente n'est pas mémorisée hors du processus)
            if ($cacheKey !== null && count($rows)) {
                apcu_store($cacheKey, $rows, self::$_columnCacheTtl);
            }
        }

        self::$_fieldsList[$this->tableName()] = array();

        foreach ($rows as $results) {
            self::$_fieldsList[$this->tableName()][$results['COLUMN_NAME']] = array();
            self::$_fieldsList[$this->tableName()][$results['COLUMN_NAME']]['Field'] = $results['COLUMN_NAME'];                                         // Nom du champ
            self::$_fieldsList[$this->tableName()][$results['COLUMN_NAME']]['Type'] = strtolower($results['DATA_TYPE']);                                // Type de champs (bigint, varchar, int, date, decimal, ...)
            self::$_fieldsList[$this->tableName()][$results['COLUMN_NAME']]['Null'] = $results['IS_NULLABLE'];                                          // Peut être null (true | false)
            self::$_fieldsList[$this->tableName()][$results['COLUMN_NAME']]['Key'] = $results['COLUMN_KEY'];                                            // PRI, UNI, MUL
            self::$_fieldsList[$this->tableName()][$results['COLUMN_NAME']]['CharMaxLength'] = $results['CHARACTER_MAXIMUM_LENGTH'];                    // La taille max en caractères pour les chaînes
            self::$_fieldsList[$this->tableName()][$results['COLUMN_NAME']]['CharOctetLength'] = $results['CHARACTER_OCTET_LENGTH'];                    // La taille max en octets pour les chaînes
            self::$_fieldsList[$this->tableName()][$results['COLUMN_NAME']]['Precision'] = $results['NUMERIC_PRECISION'];                               // La précision pour les colonnes numériques
            self::$_fieldsList[$this->tableName()][$results['COLUMN_NAME']]['NumericScale'] = $results['NUMERIC_SCALE'];                                // L'échelle pour les colonnes numériques
            self::$_fieldsList[$this->tableName()][$results['COLUMN_NAME']]['Default'] = $results['COLUMN_DEFAULT'];                                    // Valeur par défaut
            self::$_fieldsList[$this->tableName()][$results['COLUMN_NAME']]['Extra'] = $results['EXTRA'];                                               // auto_increment, ...
            self::$_fieldsList[$this->tableName()][$results['COLUMN_NAME']]['Encrypted'] = $this->isEncrypted($results['COLUMN_NAME']);                 // true | false
            self::$_fieldsList[$this->tableName()][$results['COLUMN_NAME']]['EncryptedSortable'] = $this->isEncryptedSortable($results['COLUMN_NAME']); // true | false

            if (strstr(strtolower($results['EXTRA']),'auto_increment') === false) {
                self::$_fieldsList[$this->tableName()][$results['COLUMN_NAME']]['auto_increment'] = false;
            } else {
                self::$_fieldsList[$this->tableName()][$results['COLUMN_NAME']]['auto_increment'] = true;
            }
        }
    }

    /**
     * Clé APCu des colonnes de la table du manager, ou null si le cache des colonnes est désactivé ou si la connexion n'a
     * pas de base configurée (la lecture porte sur DATABASE(), que la clé ne pourrait pas refléter).
     *
     * @return string|null
     */
    private function _columnCacheKey() {
        if (!self::$_columnCacheEnabled) {
            return null;
        }

        $database = (string) $this->db->database();
        if ($database === '') {
            return null;
        }

        return self::columnCacheKey(self::$_columnCachePrefix, (string) $this->db->host(), (string) $this->db->user(), $database, (string) $this->tableName());
    }

    /**
     * Construit une clé du cache APCu des colonnes : préfixe applicatif + hôte + utilisateur + base + table, au même format
     * que la 3.x. L'utilisateur en fait partie car information_schema ne renvoie que les colonnes qu'il peut voir. Chaque
     * partie est encodée (rawurlencode) : un « | » dans une partie ne peut pas se confondre avec le séparateur.
     *
     * @return string
     */
    private static function columnCacheKey($prefix, $host, $user, $database, $table) {
        return self::COLUMN_CACHE_NAMESPACE . '|' . implode('|', array_map('rawurlencode', array((string) $prefix, (string) $host, (string) $user, (string) $database, (string) $table)));
    }

    public function update(object $object, $ta_fields='') {
        if (is_array($ta_fields)) {
            $nb_fields = count($ta_fields);
        } else {
            if (strlen($ta_fields)) {
                $nb_fields = 1;
                $ta_fields = array($ta_fields);
            } else {
                $nb_fields = 0;
            }
        }

        $requete = 'UPDATE ' . $this->tableName() . ' SET ';
        // Boucle sur les champs pour les variables de bind
        $count = 0;
        $ta_tables = $this->fieldsList();
        foreach ($ta_tables[$this->tableName()] as $infos_field) {
            if (!$nb_fields || in_array($infos_field['Field'],$ta_fields)) {
                if (!$infos_field['auto_increment']) {
                    if ($count > 0) { $requete .= ','; }
                    $count++;
                    $requete .= ' ' . $infos_field['Field'] . '=:' . $infos_field['Field'];
                }
            }
        }
        $requete .= ' WHERE ' . $this->tableIdField() . ' = :' . $this->tableIdField();
        
        if ($this->debug()) {
            $this->setDebugTxt($requete);
        }
        
        $query = $this->db->pdo()->prepare($requete);
        if ($query === false) {
            $this->setErrorTxt('Erreur dans update():prepare() - ' . implode(' - ', $this->db->pdo()->errorInfo()) . ' - ' . $requete);
            return false;
        }

        // Boucle sur les champs pour les bind
        foreach ($ta_tables[$this->tableName()] as $infos_field) {
            if (!$nb_fields || in_array($infos_field['Field'],$ta_fields)) {
                if (!$infos_field['auto_increment']) {
                    if ($infos_field['Encrypted']) {
                        $value = $this->db->dbCrypt()->encrypt_string($object->{$infos_field['Field']}());
                    } else {
                        $value = $object->{$infos_field['Field']}();
                    }
                    
                    if ($this->debug()) {
                        $this->setDebugTxt('bind:' . $infos_field['Field'] . ' = ' . var_export($value, true) . ' (' . $infos_field['Type'] . ', type=' . gettype($value) . ')');
                    }
                    
                    $this->bind_query($query, ':' . $infos_field['Field'], $infos_field['Type'], $value);
                }
            }
        }

        // Ajout du champ ID
        $field = $this->tableIdField();
        if ($this->debug()) {
            $this->setDebugTxt('bind:' . $this->tableIdField() . ' = ' . var_export($object->$field(), true) . ' (INTEGER, type=' . gettype($object->$field()) . ')');
        }
        $query->bindValue(':'.$this->tableIdField(), $object->$field(), \PDO::PARAM_INT);

        // Trouvé tous les champs?
        if ($nb_fields && $count != $nb_fields) {
            foreach ($ta_fields as $field) {
                if (!$this->fieldExists($field)) {
                    trigger_error('Le champ ' . $field . ' n\'existe pas dans la table ' . $this->tableName(),E_USER_ERROR);
                }
            }
        }

        if ($query->execute() === false) {
            $this->setErrorTxt('Erreur dans update():execute() - ' . self::errorInfoText($query->errorInfo()) . ' - ' . $requete);
            return false;
        }
        
        return $query->rowCount();
    }




    function bind_query($query, $bind, $type, $value) {
        if (in_array($type, array('bigint', 'int', 'tinyint', 'smallint', 'mediumint', 'time', 'year'))) {
            $query->bindValue($bind, (int) $value, \PDO::PARAM_INT);
        }
        elseif (in_array($type, array('date', 'datetime', 'timestamp', 'char', 'varchar'))) {
            $query->bindValue($bind, $value, \PDO::PARAM_STR);
        }
        elseif ($type == 'enum') {
            $query->bindValue($bind, $value, \PDO::PARAM_STR);
        }
        elseif (in_array($type, array('tinyblob', 'tinytext', 'blob', 'text', 'mediumblob', 'mediumtext', 'longblob', 'longtext'))) {
            $query->bindValue($bind, $value, \PDO::PARAM_LOB);
        }
        elseif ($type == 'float') {
            $query->bindValue($bind, (float) $value, \PDO::PARAM_STR);
        }
        elseif ($type == 'double') {
            $query->bindValue($bind, (double) $value, \PDO::PARAM_STR);
        }
        elseif ($type == 'decimal') {
            $query->bindValue($bind, $value, \PDO::PARAM_STR);
        }
        else {
            trigger_error('Champ de type inconnu : ' . $type . ' dans la classe : ' . $this->className(),E_USER_NOTICE);
            $query->bindValue($bind, $value);
        }
    }



    public function add(object $object, $ignore = false) {
        if ($ignore) {
            $requete = 'INSERT IGNORE INTO ';
        } else {
            $requete = 'INSERT INTO ';
        }
        $requete .= $this->tableName() . ' (';

        // Boucle sur les champs pour les noms des champs
        $count = 0;
        $ta_tables = $this->fieldsList();
        foreach ($ta_tables[$this->tableName()] as $infos_field) {
            if (!$infos_field['auto_increment']) {
                if ($count > 0) { $requete .= ','; }
                $count++;
                $requete .= $infos_field['Field'];
            }
        }
        $requete .= ') VALUES (';
        // Boucle sur les champs pour les variables de bind
        $count = 0;
        foreach ($ta_tables[$this->tableName()] as $infos_field) {
            if (!$infos_field['auto_increment']) {
                if ($count > 0) { $requete .= ','; }
                $count++;
                $requete .= ':' . $infos_field['Field'];
            }
        }
        $requete .= ')';
        
        if ($this->debug()) {
            $this->setDebugTxt($requete);
        }
        
        $query = $this->db->pdo()->prepare($requete);
        if ($query === false) {
            $this->setErrorTxt('Erreur dans add():prepare() - ' . implode(' - ', $this->db->pdo()->errorInfo()) . ' - ' . $requete);
            return false;
        }

        // Boucle sur les champs pour les bind
        foreach ($ta_tables[$this->tableName()] as $infos_field) {
            if (!$infos_field['auto_increment']) {
                if ($infos_field['Encrypted']) {
                    $value = $this->db->dbCrypt()->encrypt_string($object->{$infos_field['Field']}());
                } else {
                    $value = $object->{$infos_field['Field']}();
                }
                
                if ($this->debug()) {
                    $this->setDebugTxt('bind:' . $infos_field['Field'] . ' = ' . var_export($value, true) . ' (' . $infos_field['Type'] . ', type=' . gettype($value) . ')');
                }
                
                $this->bind_query($query, ':' . $infos_field['Field'], $infos_field['Type'], $value);

            }
        }

        if ($query->execute() === false) {
            $this->setErrorTxt('Erreur dans add():execute() - ' . self::errorInfoText($query->errorInfo()) . ' - ' . $requete);
            return false;
        }
        
        if ($ignore && !$query->rowCount()) {
            return 0;
        }
        
        $setterID = 'set' . ucfirst($this->tableIdField);
        $lastInsertId = intval($this->db->pdo()->lastInsertId());
        $object->$setterID($lastInsertId);
        return $lastInsertId;
    }



    public function get(int $ID, $ta_fields='*') {
        $ID = intval($ID);
        if ($ID) {
            $fields = '';
            if (is_array($ta_fields)) {
                foreach ($ta_fields as $field) {
                    if ($fields != '') { $fields .= ','; }
                    if ($this->fieldExists($field)) {
                        $fields .= $field;
                    } else {
                        trigger_error('Champ inconnu : ' . $field . ' dans la classe : ' . $this->className,E_USER_ERROR);
                    }
                }
            } else {
                if ($ta_fields == '*' || $this->fieldExists($ta_fields)) {
                    $fields .= $ta_fields;
                } else {
                    trigger_error('Champ inconnu : ' . $ta_fields . ' dans la classe : ' . $this->className,E_USER_ERROR);
                }
            }
            
            $requete = 'SELECT ' . $fields . ' FROM ' . $this->tableName() . ' WHERE ' . $this->tableIdField() . '=:'.$this->tableIdField();
            if ($this->debug()) {
                $this->setDebugTxt($requete);
            }
            $query = $this->db->pdo()->prepare($requete);
            if ($query === false) {
                $this->setErrorTxt('Erreur dans get():prepare() - ' . implode(' - ', $this->db->pdo()->errorInfo()) . ' - ' . $requete . ' - :id=' . $ID);
                return false;
            }
            
            if ($this->debug()) {
                $this->setDebugTxt('bind:' . $this->tableIdField() . ' = ' . var_export($ID, true) . ' (INTEGER, type=' . gettype($ID) . ')');
            }
            $query->bindValue(':'.$this->tableIdField(), $ID, \PDO::PARAM_INT);
            if ($query === false) {
                trigger_error(implode(' - ', $this->db->pdo()->errorInfo()) . ' - Error during bindValue() of ' . $requete . ' - :id=' . $ID,E_USER_ERROR);
            }
            
            if ($query->execute() === false) {
                $this->setErrorTxt('Erreur dans get():execute() - ' . self::errorInfoText($query->errorInfo()) . ' - ' . $requete . ' - :id=' . $ID);
                return false;
            }

            if ($results = $query->fetch(\PDO::FETCH_ASSOC)) {
                // Champs à déchiffrer
                $ta_fields_to_decrypt = array_intersect_key($results,$this->encryptedFields());
                foreach ($ta_fields_to_decrypt as $key=>$field_to_decrypt) {
                    $results[$key] = $this->db->dbCrypt()->decrypt_string($results[$key]);
                }
                return new $this->className($results);
            } else {
                return false;
            }
        } else {
            //error_reporting(-1);
            trigger_error('L\'ID doit etre un entier > 0',E_USER_ERROR);
        }
    }



    public function getList(array $ta_IDs, $ta_fields='*') {
        if (is_array($ta_IDs)) {
            $return = array();
            
            if (count($ta_IDs)) {
                $IDs = implode(",", array_map('intval', $ta_IDs));
                
                $fields = '';
                if (is_array($ta_fields)) {
                    foreach ($ta_fields as $field) {
                        if ($fields != '') { $fields .= ','; }
                        if ($this->fieldExists($field)) {
                            $fields .= $field;
                        } else {
                            trigger_error('Champ inconnu : ' . $field . ' dans la classe : ' . $this->className,E_USER_ERROR);
                        }
                    }
                } else {
                    if ($ta_fields == '*' || $this->fieldExists($ta_fields)) {
                        $fields .= $ta_fields;
                    } else {
                        trigger_error('Champ inconnu : ' . $ta_fields . ' dans la classe : ' . $this->className,E_USER_ERROR);
                    }
                }
                
                $requete = 'SELECT ' . $fields . ' FROM ' . $this->tableName() . ' WHERE ' . $this->tableIdField() . ' IN (' . $IDs . ') ORDER BY FIELD(' . $this->tableIdField() . ', ' . $IDs . ')';
                if ($this->debug()) {
                    $this->setDebugTxt($requete);
                }
                $query = $this->db->pdo()->prepare($requete);
                if ($query === false) {
                    $this->setErrorTxt('Erreur dans getList():prepare() - ' . implode(' - ', $this->db->pdo()->errorInfo()) . ' - ' . $requete);
                    return false;
                }

                if ($query->execute() === false) {
                    $this->setErrorTxt('Erreur dans getList():execute() - ' . self::errorInfoText($query->errorInfo()) . ' - ' . $requete);
                    return false;
                }

                while ($results = $query->fetch(\PDO::FETCH_ASSOC)) {
                    // Champs à déchiffrer
                    $ta_fields_to_decrypt = array_intersect_key($results,$this->encryptedFields());
                    foreach ($ta_fields_to_decrypt as $key=>$field_to_decrypt) {
                        $results[$key] = $this->db->dbCrypt()->decrypt_string($results[$key]);
                    }
                    $return[] = new $this->className($results);
                }
            }

            return $return;
        } else {
            trigger_error('$ta_ID doit etre un tableau d\'entiers',E_USER_ERROR);
        }
    }


    public function delete(int $ID) {
        $ID = intval($ID);
        if ($ID) {
            $requete = 'DELETE FROM ' . $this->tableName() . ' WHERE ' . $this->tableIdField() . ' = :'.$this->tableIdField();
            if ($this->debug()) {
                $this->setDebugTxt($requete);
            }
            $query = $this->db->pdo()->prepare($requete);
            if ($query === false) {
                $this->setErrorTxt('Erreur dans delete():prepare() - ' . implode(' - ', $this->db->pdo()->errorInfo()) . ' - ' . $requete . ' - ID:'.$ID);
                return false;
            }
            
            if ($this->debug()) {
                $this->setDebugTxt('bind:' . $this->tableIdField() . ' = ' . var_export($ID, true) . ' (INTEGER, type=' . gettype($ID) . ')');
            }
            $query->bindValue(':'.$this->tableIdField(), $ID, \PDO::PARAM_INT);

            if ($query->execute() === false) {
                $this->setErrorTxt('Erreur dans delete():execute() - ' . self::errorInfoText($query->errorInfo()) . ' - ' . $requete . ' - ID:'.$ID);
                return false;
            }
        } else {
            trigger_error('L\'ID doit etre un entier > 0',E_USER_ERROR);
        }
    }


    public function contruct_request(array $arg = array(), $subRequest = false) {
        if (!$subRequest) {
            $request = '';
            $this->_ta_bind = array();
            $this->_count_bind = 0;
            $this->_ta_request_tables = array();
        }

        // Tableau de la structure des tables
        $this->_ta_request_tables = $this->fieldsList();
        if (!isset(self::$_fieldsList[$this->tableName()]) || !is_array(self::$_fieldsList[$this->tableName()])) {
            $this->recordFields();
        }
        $ta_tables = $this->fieldsList();

        $flag_count = false;
        if (isset($arg['special'])) {
            if ($arg['special'] == 'count') {
                $flag_count = true;
            }
        }

        $fields = '';
        if (array_key_exists('fields',$arg) && is_array($arg['fields']) && count($arg['fields'])) {
            foreach ($arg['fields'] as $ta_field) {
                if ($fields != '') {
                    $fields .= ',';
                }
                if (!array_key_exists($ta_field['table'],$ta_tables)) {
                    $table = preg_replace('/ /','',ucwords(preg_replace('/_/',' ',$ta_field['table'])));
                    $classe = 'src\manager\\' . $table.'Manager';
                    $obj = new $classe($this->db);
                    $obj->recordFields();
                    $ta_tables = $this->fieldsList();
                    unset($obj);
                }
                if ($ta_field['field'] == '*') {
                    $fields .= '*';
                } elseif (!array_key_exists($ta_field['field'],$ta_tables[$ta_field['table']])) {
                    trigger_error('Le champ : ' . $ta_field['field'] . ' est introuvable dans la table : ' . $ta_field['table'],E_USER_ERROR);
                } else {
                    if (array_key_exists('function',$ta_field) && !empty($ta_field['function'])) {
                        if (!in_array($ta_field['function'],array('avg','count','distinct','max','min','sum'))) {
                            trigger_error('La fonction : ' . $ta_field['function'] . ' est inconnue',E_USER_ERROR);
                        }
                        $fields .= strtoupper($ta_field['function']) . '(' . $ta_field['table'] . '.' . $ta_field['field'] . ')';
                    } else {
                        $fields .= $ta_field['table'] . '.' . $ta_field['field'];
                    }

                    if (!empty($ta_field['alias'])) {
                        $fields .= ' AS ' . $ta_field['alias'];
                    }
                }
            }
        } else {
            $fields = $this->tableName() . '.' . $this->tableIdField();
        }

        $request = 'SELECT ' . $fields;
        $request .= ' FROM ' . $this->tableName() . ' ';

        // join
        if (array_key_exists('join',$arg) && is_array($arg['join']) && count($arg['join'])) {
            foreach ($arg['join'] as $ta_join) {
                if (!array_key_exists($ta_join['table'], $ta_tables)) {
                    $table = preg_replace('/ /', '', ucwords(preg_replace('/_/', ' ', $ta_join['table'])));
                    $classe = 'src\manager\\' . $table . 'Manager';
                    $obj = new $classe($this->db);
                    $obj->recordFields();
                    $ta_tables = $this->fieldsList();
                    unset($obj);
                }
                if (!array_key_exists($ta_join['on']['table1'], $ta_tables)) {
                    $table = preg_replace('/ /', '', ucwords(preg_replace('/_/', ' ', $ta_join['on']['table1'])));
                    $classe = 'src\manager\\' . $table . 'Manager';
                    $obj = new $classe($this->db);
                    $obj->recordFields();
                    $ta_tables = $this->fieldsList();
                    unset($obj);
                }
                if (!array_key_exists($ta_join['on']['table2'], $ta_tables)) {
                    $table = preg_replace('/ /', '', ucwords(preg_replace('/_/', ' ', $ta_join['on']['table2'])));
                    $classe = 'src\manager\\' . $table . 'Manager';
                    $obj = new $classe($this->db);
                    $obj->recordFields();
                    $ta_tables = $this->fieldsList();
                    unset($obj);
                }
                if (!array_key_exists($ta_join['on']['table1'], $ta_tables)) {
                    trigger_error('La table : ' . $ta_join['on']['table1'] . ' est introuvable', E_USER_ERROR);
                }
                if (!array_key_exists($ta_join['on']['table2'], $ta_tables)) {
                    trigger_error('La table : ' . $ta_join['on']['table2'] . ' est introuvable', E_USER_ERROR);
                }
                if (!array_key_exists($ta_join['on']['field1'], $ta_tables[$ta_join['on']['table1']])) {
                    trigger_error('Le champ : ' . $ta_join['on']['field1'] . ' est introuvable dans la table : ' . $ta_join['on']['table1'], E_USER_ERROR);
                }
                if (!array_key_exists($ta_join['on']['field2'], $ta_tables[$ta_join['on']['table2']])) {
                    trigger_error('Le champ : ' . $ta_join['on']['field2'] . ' est introuvable dans la table : ' . $ta_join['on']['table2'], E_USER_ERROR);
                }

                // Contrôle du type de jointure
                if (!array_key_exists('type',$ta_join) || !in_array($ta_join['type'],array('left','right','inner','full'))) {
                    $ta_join['type'] = 'inner';
                }

                $request .= ' ' . strtoupper($ta_join['type']) . ' JOIN ' . $ta_join['table'] . ' ON ' . $ta_join['on']['table1'] . '.' . $ta_join['on']['field1'] . '=' . $ta_join['on']['table2'] . '.' . $ta_join['on']['field2'];
            }
        }


        // beforeWhere
        if (array_key_exists('beforeWhere',$arg)) {
            $request .= $arg['beforeWhere'] . ' ';
        }

        // search
        if (!array_key_exists('search',$arg) || !is_array($arg['search'])) {
            $arg['search'] = array();
        }

        $ta_where = array();

        foreach ($arg['search'] as $ta_search) {
            if (!array_key_exists($ta_search['table'],$ta_tables)) {
                $table = preg_replace('/ /','',ucwords(preg_replace('/_/',' ',$ta_search['table'])));
                $classe = 'src\manager\\' . $table.'Manager';
                //$classe = 'src\manager\\' . $ta_search['table'].'Manager';
                $obj = new $classe($this->db);
                $obj->recordFields();
                $ta_tables = $this->fieldsList();
                unset($obj);
            }
            if (!array_key_exists($ta_search['field'],$ta_tables[$ta_search['table']])) {
                trigger_error('Le champ : ' . $ta_search['field'] . ' est introuvable dans la table : ' . $ta_search['table'],E_USER_ERROR);
            }
            if (!in_array($ta_search['operator'],array('<','>','<=','>=','=','!=','in_array','not_in_array','fulltext','%fulltext','%fulltext%','fulltext%','like','not_like','%like','%not_like','%like%','%not_like%','like%','not_like%','is_null','is_not_null'))) {
                trigger_error('Operateur inconnu : ' . $ta_search['operator'],E_USER_ERROR);
            }
            if (in_array($ta_search['operator'],array('fulltext','%fulltext','%fulltext%','fulltext%'))) {
                if (preg_match('#^id[0-9]{1,}$#', $ta_search['value'])) {
                    $this->_ta_bind[$this->_count_bind] = array();
                    $this->_ta_bind[$this->_count_bind]['table'] = $ta_search['table'];
                    $this->_ta_bind[$this->_count_bind]['field'] = $this->tableIdField();
                    $this->_ta_bind[$this->_count_bind]['value'] = (int) trim(substr($ta_search['value'], 2));
                    $ta_where[] = $ta_search['table'] . '.' . $this->tableIdField() . '=:bind' . $this->_count_bind++;
                } else {
                    $recStr = preg_replace("/[[:punct:]]/u", " ", $ta_search['value']);
                    $recStr = preg_replace("/[[:space:]]{2,}/u", " ", $recStr);
                    $array_rec = explode (" ", trim($recStr));
                    $countMots = 0;
                    $condition_tmp = ' (';
                    foreach ($array_rec as $mot) {
                        if ($countMots > 0) {
                            $condition_tmp .= ' AND ';
                        }
                        $this->_ta_bind[$this->_count_bind] = array();
                        $this->_ta_bind[$this->_count_bind]['table'] = $ta_search['table'];
                        $this->_ta_bind[$this->_count_bind]['field'] = $ta_search['field'];
                        if ($ta_search['operator'] == 'fulltext') { $this->_ta_bind[$this->_count_bind]['value'] = $mot; }
                        elseif ($ta_search['operator'] == '%fulltext') { $this->_ta_bind[$this->_count_bind]['value'] = '%' . $mot; }
                        elseif ($ta_search['operator'] == '%fulltext%') { $this->_ta_bind[$this->_count_bind]['value'] = '%' . $mot . '%'; }
                        elseif ($ta_search['operator'] == 'fulltext%') { $this->_ta_bind[$this->_count_bind]['value'] = $mot . '%'; }

                        $condition_tmp .= $ta_search['table'] . '.' . $ta_search['field'] . ' LIKE :bind' . $this->_count_bind++;
                        $countMots++;
                    }
                    $condition_tmp .= ' )';
                    $ta_where[] = $condition_tmp;
                }
            } elseif (in_array($ta_search['operator'],array('like','not_like','%like','%not_like','%like%','%not_like%','like%','not_like%'))) {
                $this->_ta_bind[$this->_count_bind] = array();
                $this->_ta_bind[$this->_count_bind]['table'] = $ta_search['table'];
                $this->_ta_bind[$this->_count_bind]['field'] = $ta_search['field'];
                if ($ta_search['operator'] == 'like') { $this->_ta_bind[$this->_count_bind]['value'] = $ta_search['value']; }
                elseif ($ta_search['operator'] == '%like') { $this->_ta_bind[$this->_count_bind]['value'] = '%' . $ta_search['value']; }
                elseif ($ta_search['operator'] == '%like%') { $this->_ta_bind[$this->_count_bind]['value'] = '%' . $ta_search['value'] . '%'; }
                elseif ($ta_search['operator'] == 'like%') { $this->_ta_bind[$this->_count_bind]['value'] = $ta_search['value'] . '%'; }
                $not = '';
                if (in_array($ta_search['operator'],array('not_like','%not_like','%not_like%','not_like%'))) {
                    $not = ' NOT';
                }
                $ta_where[] = $ta_search['table'] . '.' . $ta_search['field'] . $not . ' LIKE :bind' . $this->_count_bind++;
            } elseif (in_array($ta_search['operator'],array('in_array','not_in_array'))) {
                if (is_array($ta_search['value'])) {
                    $IDs = '';
                    if (count($ta_search['value'])) {
                        foreach ($ta_search['value'] as $value) {
                            $this->_ta_bind[$this->_count_bind] = array();
                            $this->_ta_bind[$this->_count_bind]['table'] = $ta_search['table'];
                            $this->_ta_bind[$this->_count_bind]['field'] = $ta_search['field'];
                            $this->_ta_bind[$this->_count_bind]['value'] = $value;
                            $IDs .= ':bind' . $this->_count_bind++ . ',';
                        }
                        $IDs = rtrim($IDs,",");
                    } else {
                        trigger_error('Attention, la valeur pour in_array ne devrait pas être vide : '.$ta_search['table'] . '.' . $ta_search['field'],E_USER_ERROR);
                    }
                    $not = '';
                    if ($ta_search['operator'] == 'not_in_array') {
                        $not = ' NOT';
                    }
                    $ta_where[] = $ta_search['table'] . '.' . $ta_search['field'] . $not . ' IN (' . $IDs . ')';
                }
            } elseif ($ta_search['operator'] == 'is_null') {
                $ta_where[] = $ta_search['table'] . '.' . $ta_search['field'] . ' IS NULL';
            } elseif ($ta_search['operator'] == 'is_not_null') {
                $ta_where[] = $ta_search['table'] . '.' . $ta_search['field'] . ' IS NOT NULL';
            } else {
                $this->_ta_bind[$this->_count_bind] = array();
                $this->_ta_bind[$this->_count_bind]['table'] = $ta_search['table'];
                $this->_ta_bind[$this->_count_bind]['field'] = $ta_search['field'];
                $this->_ta_bind[$this->_count_bind]['value'] = $ta_search['value'];
                $ta_where[] = $ta_search['table'] . '.' . $ta_search['field'] . ' ' . $ta_search['operator'] . ' :bind' . $this->_count_bind++;
            }
        }

        // Sous-requêtes
        if (array_key_exists('subRequest',$arg) && is_array($arg['subRequest']) && count($arg['subRequest'])) {
            foreach ($arg['subRequest'] as $ta_subRequest) {
                if (!array_key_exists($ta_subRequest['table'], $ta_tables)) {
                    $table = preg_replace('/ /', '', ucwords(preg_replace('/_/', ' ', $ta_subRequest['table'])));
                    $classe = 'src\manager\\' . $table . 'Manager';
                    //$classe = 'src\manager\\' . $ta_subRequest['table'].'Manager';
                    $obj = new $classe($this->db);
                    $obj->recordFields();
                    $ta_tables = $this->fieldsList();
                    unset($obj);
                }
                if (!array_key_exists($ta_subRequest['field'], $ta_tables[$ta_subRequest['table']])) {
                    trigger_error('Le champ : ' . $ta_subRequest['field'] . ' est introuvable dans la table : ' . $ta_subRequest['table'], E_USER_ERROR);
                }
                if (!in_array($ta_subRequest['operator'], array('<', '>', '<=', '>=', '=', '!=', 'in', 'not_in'))) {
                    trigger_error('Operateur inconnu : ' . $ta_subRequest['operator'], E_USER_ERROR);
                }
                if (!array_key_exists('subRequests',$arg) || !is_array($arg['subRequests']) || !array_key_exists($ta_subRequest['subRequest'],$arg['subRequests'])) {
                    trigger_error('Sous-requête inconnue', E_USER_ERROR);
                }

                // Operator
                $operator = str_replace('_',' ',$ta_subRequest['operator']);

                // On passe temporairement sur la table de la sous-requête
                $tmp_table = $this->tableName();
                $this->setTableName($ta_subRequest['fromTable']);
                $ta_where[] = $ta_subRequest['table'] . '.' . $ta_subRequest['field'] . ' ' . $operator . ' (' . $this->contruct_request($arg['subRequests'][$ta_subRequest['subRequest']],true) . ')';
                $this->setTableName($tmp_table);
            }
        }

        // Séquencement des clauses WHERE
        $count = 0;
        if (count($ta_where)) {
            $request .= ' WHERE ';
            if (!isset($arg['sequence']) || !strlen($arg['sequence'])) {
                foreach ($ta_where as $where) {
                    if ($count++) { $request .= ' AND '; }
                    $request .= $where;
                }
            } else {
                $chaine_where = $arg['sequence'];
                // Vérification des caractères de la séquence
                $verif_sequence = preg_replace('#WHERE[0-9]{1,}|[\(]|[\)]|[ ]|OR|AND#','',$chaine_where);
                if (strlen($verif_sequence)) {
                    trigger_error('Caractères indésirables dans la séquence de WHERE : ' . $verif_sequence,E_USER_ERROR);
                }
                foreach ($ta_where as $where) {
                    $count++;
                    $chaine_where = preg_replace('#WHERE' . $count . '\b#', $where, $chaine_where);
                }
                $request .= $chaine_where;
            }
        }

        // afterWhere
        if (array_key_exists('afterWhere',$arg)) {
            $request .= ' ' . $arg['afterWhere'] . ' ';
        }

        // Group by
        if (array_key_exists('groupBy',$arg) && is_array($arg['groupBy']) && count($arg['groupBy'])) {
            $request .= ' GROUP BY ';
            $count = 0;
            foreach ($arg['groupBy'] as $ta_groupBy) {
                if (!array_key_exists($ta_groupBy['table'],$ta_tables)) {
                    $table = preg_replace('/ /','',ucwords(preg_replace('/_/',' ',$ta_groupBy['table'])));
                    $classe = 'src\manager\\' . $table.'Manager';
                    //$classe = 'src\manager\\' . ucfirst($ta_groupBy['table']).'Manager';
                    $obj = new $classe($this->db);
                    $obj->recordFields();
                    $ta_tables = $this->fieldsList();
                    unset($obj);
                }
                if (!array_key_exists($ta_groupBy['field'],$ta_tables[$ta_groupBy['table']])) {
                    trigger_error('Le champ : ' . $ta_groupBy['field'] . ' est introuvable dans la table : ' . $ta_groupBy['table'],E_USER_ERROR);
                }
                if ($count++) { $request .= ', '; }
                $request .= $ta_groupBy['table'] . '.' . $ta_groupBy['field'];
            }
        }

        if (!$flag_count) {
            // Tris
            if (array_key_exists('sort',$arg)) {
                if (is_array($arg['sort'])) {
                    $count = 0;
                    foreach ($arg['sort'] as $ta_sort) {
                        if (!array_key_exists($ta_sort['table'],$ta_tables)) {
                            $table = preg_replace('/ /','',ucwords(preg_replace('/_/',' ',$ta_sort['table'])));
                            $classe = 'src\manager\\' . $table.'Manager';
                            //$classe = 'src\manager\\' . ucfirst($ta_sort['table']).'Manager';
                            $obj = new $classe($this->db);
                            $obj->recordFields();
                            $ta_tables = $this->fieldsList();
                            unset($obj);
                        }

                        // Si le champ est chiffré et qu'il a une colonne de tri, elle est utilisée
                        if ($this->isEncrypted($ta_sort['field']) && $this->isEncryptedSortable($ta_sort['field'])) {
                            $ta_sort['field'] = $ta_sort['field'] . '_tri';
                        }

                        if (!array_key_exists($ta_sort['field'],$ta_tables[$ta_sort['table']])) {
                            trigger_error('Le champ : ' . $ta_sort['field'] . ' est introuvable dans la table : ' . $ta_sort['table'],E_USER_ERROR);
                        }
                        if ($count++) { $request .= ', '; } else { $request .= ' ORDER BY '; }
                        $request .= $ta_sort['table'] . '.' . $ta_sort['field'];
                        if (array_key_exists('reverse',$ta_sort) && $ta_sort['reverse']) {
                            $request .= ' DESC';
                        }
                    }
                }
            }

            // Limites
            if (!array_key_exists('limit',$arg) || !$arg['limit']) {
                $arg['limit'] = 0;
            }

            if (!array_key_exists('start',$arg) || !$arg['start']) {
                $arg['start'] = 0;
            }

            // LIMIT doit être > 0 si OFFSET est utilisé
            if ($arg['limit'] == 0 && $arg['start'] > 0) {
                trigger_error('limit doit être > 0 si start est > 0',E_USER_ERROR);
            }

            if ($arg['limit']) {
                $request .= ' LIMIT ' . (int) $arg['limit'];
            }

            if ($arg['start']) {
                $request .= ' OFFSET ' . (int) $arg['start'];
            }
        }

        if ($flag_count) {
            $request = 'SELECT COUNT(1) FROM (' . addslashes($request) . ') x';
        }

        $this->_ta_request_tables = array_merge($ta_tables,$this->_ta_request_tables);

        return $request;
    }

    public function search(array $arg = array()) {
        $return = array();

        // Par défaut, on retourne un tableau d'ID, sauf si des champs sont demandés
        $flag_return_id = true;
        if (array_key_exists('fields',$arg) && is_array($arg['fields']) && count($arg['fields'])) {
            $flag_return_id = false;
        }

        $request = $this->contruct_request($arg, false);

        if ($this->debug()) {
            $this->setDebugTxt($request);
        }
        $query = $this->db->pdo()->prepare($request);
        if ($query === false) {
            $this->setErrorTxt('Erreur dans search():prepare() - ' . implode(' - ', $this->db->pdo()->errorInfo()) . ' - ' . $request);
            return false;
        }

        // Bind
        foreach ($this->_ta_bind as $key=>$infos_bind) {
            $type = $this->_ta_request_tables[$infos_bind['table']][$infos_bind['field']]['Type'];
            if ($this->debug()) {
                $this->setDebugTxt('bind:' . $key . ' = ' . var_export($infos_bind['value'], true) . ' (' . $type . ', type=' . gettype($infos_bind['value']) . ')');
            }
            $this->bind_query($query, ':bind' . $key, $type, $infos_bind['value']);
        }
        
        if ($query->execute() === false) {
            $this->setErrorTxt('Erreur dans search():execute() - ' . self::errorInfoText($query->errorInfo()) . ' - ' . $request);
            return false;
        }

        if (isset($arg['special']) && $arg['special'] == 'count') {
            $results = $query->fetchColumn();
            $this->setNbResults($results);
            return $this->nbResults();
        } else {
            while ($results = $query->fetch(\PDO::FETCH_ASSOC)) {
                
                if ($flag_return_id) {
                    $return[] = intval($results[$this->tableIdField()]);
                } else {
                    // Champs à déchiffrer
                    $ta_fields_to_decrypt = array_intersect_key($results,$this->encryptedFields());
                    foreach ($ta_fields_to_decrypt as $key=>$field_to_decrypt) {
                        $results[$key] = $this->db->dbCrypt()->decrypt_string($results[$key]);
                    }
                    //$return[] = new $this->className($results);
                    $return[] = $results;
                }
            }
        }
        
        return $return;
    }

    public function encrypt_column(string $field) {
        if (!$this->fieldExists($field)) {
            trigger_error('Le champ ' . $field . ' n\'existe pas dans la table ' . $this->tableName(),E_USER_ERROR);
        }

        // La colonne doit être en texte
        $list_fields = $this->fieldsList();
        $type = $list_fields[$this->tableName()][$field]['Type'];
        if ($type != 'char' && $type != 'varchar' && $type != 'tinyblob' && $type != 'tinytext' && $type != 'blob' && $type != 'text' && $type != 'mediumblob' && $type != 'mediumtext' && $type != 'longblob' && $type != 'longtext') {
            trigger_error('Le champ ' . $field . ' doit etre au format texte',E_USER_ERROR);
        }

        // On boucle sur tous les enregistrements pour chiffrer la colonne
        $requete = 'SELECT ' . $this->tableIdField() . ', ' . $list_fields[$this->tableName()][$field]['Field'] . ' FROM ' . $this->tableName() . ' ORDER BY ' . $this->tableIdField();
        $query2 = $this->db->pdo()->prepare($requete);
        if ($query2->execute() === false) {
            $this->setErrorTxt('Erreur dans encrypt_column():execute() - ' . self::errorInfoText($query2->errorInfo()) . ' - ' . $requete);
            return false;
        }

        $requete = 'UPDATE ' . $this->tableName() . ' SET ';
        $requete .= ' ' . $list_fields[$this->tableName()][$field]['Field'] . '=:value';
        $requete .= ' WHERE ' . $this->tableIdField() . ' = :'.$this->tableIdField();
        $query = $this->db->pdo()->prepare($requete);

        $erreur = false;
        while ($results = $query2->fetch(\PDO::FETCH_ASSOC)) {
            $value = $this->db->dbCrypt()->encrypt_string($results[$list_fields[$this->tableName()][$field]['Field']]);
            if (strlen($value) > $list_fields[$this->tableName()][$field]['CharOctetLength']) {
                trigger_error('Le champ ' . $field . ' est trop petit, la chaine sera tronquee : ' . strlen($value) . ' > ' . $list_fields[$this->tableName()][$field]['CharOctetLength'],E_USER_NOTICE);
            }

            $query->bindValue(':value', $value, \PDO::PARAM_STR);

            $query->bindValue(':'.$this->tableIdField(), (int) $results[$this->tableIdField()], \PDO::PARAM_INT);

            if ($query->execute() === false) {
                // Ligne non modifiée : les suivantes sont traitées, comme avant
                $this->setErrorTxt('Erreur dans encrypt_column():execute() - ' . self::errorInfoText($query->errorInfo()) . ' - ' . $requete . ' - ID:' . (int) $results[$this->tableIdField()]);
                $erreur = true;
            }
        }

        if ($erreur) {
            return false;
        }
    }

    public function decrypt_column(string $field) {
        if (!$this->fieldExists($field)) {
            trigger_error('Le champ ' . $field . ' n\'existe pas dans la table ' . $this->tableName(),E_USER_ERROR);
        }

        // La colonne doit être en texte
        $list_fields = $this->fieldsList();
        $type = $list_fields[$this->tableName()][$field]['Type'];
        if ($type != 'char' && $type != 'varchar' && $type != 'tinyblob' && $type != 'tinytext' && $type != 'blob' && $type != 'text' && $type != 'mediumblob' && $type != 'mediumtext' && $type != 'longblob' && $type != 'longtext') {
            trigger_error('Le champ ' . $field . ' doit etre au format texte',E_USER_ERROR);
        }

        // On boucle sur tous les enregistrements pour déchiffrer la colonne
        $requete = 'SELECT ' . $this->tableIdField() . ', ' . $list_fields[$this->tableName()][$field]['Field'] . ' FROM ' . $this->tableName() . ' ORDER BY ' . $this->tableIdField();
        $query2 = $this->db->pdo()->prepare($requete);
        if ($query2->execute() === false) {
            $this->setErrorTxt('Erreur dans decrypt_column():execute() - ' . self::errorInfoText($query2->errorInfo()) . ' - ' . $requete);
            return false;
        }

        $requete = 'UPDATE ' . $this->tableName() . ' SET ';
        $requete .= ' ' . $list_fields[$this->tableName()][$field]['Field'] . '=:value';
        $requete .= ' WHERE ' . $this->tableIdField() . ' = :'.$this->tableIdField();
        $query = $this->db->pdo()->prepare($requete);

        $erreur = false;
        while ($results = $query2->fetch(\PDO::FETCH_ASSOC)) {
            $value = $this->db->dbCrypt()->decrypt_string($results[$list_fields[$this->tableName()][$field]['Field']]);
            $query->bindValue(':value', $value, \PDO::PARAM_STR);

            $query->bindValue(':'.$this->tableIdField(), (int) $results[$this->tableIdField()], \PDO::PARAM_INT);

            if ($query->execute() === false) {
                // Ligne non modifiée : les suivantes sont traitées, comme avant
                $this->setErrorTxt('Erreur dans decrypt_column():execute() - ' . self::errorInfoText($query->errorInfo()) . ' - ' . $requete . ' - ID:' . (int) $results[$this->tableIdField()]);
                $erreur = true;
            }
        }

        if ($erreur) {
            return false;
        }
    }


    // Crée les champs de tri manquants des champs chiffrés
    public function create_encrypted_fields_sortable() {
        $erreur = false;
        foreach ($this->encryptedFieldsSortable() as $key=>$value) {
            if ($value) {
                if (!$this->fieldExists($key . '_tri')) {
                    $field = $key . '_tri';

                    trigger_error('Creation du champ de tri ' . $field . ' sur la table ' . $this->tableName(),E_USER_NOTICE);
                    $requete = 'ALTER TABLE ' . $this->tableName() . ' ADD ' . $field . ' BIGINT DEFAULT 0';
                    $query = $this->db->pdo()->prepare($requete);
                    if ($query->execute() === false) {
                        // Colonne non créée : l'index ne peut pas l'être non plus
                        $this->setErrorTxt('Erreur dans create_encrypted_fields_sortable():execute() - ' . self::errorInfoText($query->errorInfo()) . ' - ' . $requete);
                        $erreur = true;
                        continue;
                    }
                    $requete = 'CREATE INDEX `IDX_' . $key . '_tri` ON `' . $this->tableName() . '` (`' . $key . '_tri`);';
                    $query = $this->db->pdo()->prepare($requete);
                    if ($query->execute() === false) {
                        $this->setErrorTxt('Erreur dans create_encrypted_fields_sortable():execute() - ' . self::errorInfoText($query->errorInfo()) . ' - ' . $requete);
                        $erreur = true;
                    }
                }
            }
        }

        if ($erreur) {
            return false;
        }
    }

    /**
     * errorInfo() d'une requête en texte (SQLSTATE - code - message du serveur), sans les valeurs que cite le serveur.
     *
     * @param array $errorInfo
     * @return string
     */
    private static function errorInfoText(array $errorInfo) {
        if (isset($errorInfo[2]) && is_string($errorInfo[2])) {
            $errorInfo[2] = self::maskValues($errorInfo[2]);
        }
        return implode(' - ', $errorInfo);
    }

    /**
     * Texte du serveur sans les valeurs qu'il cite (doublon, valeur incorrecte) : errorTxt() est journalisé ou affiché, et la
     * valeur peut être une donnée personnelle ou une clé. Mêmes motifs que la 3.x. Le texte complet reste dans l'avertissement
     * PHP émis par PDO (PDO::ERRMODE_WARNING).
     *
     * @param string $text
     * @return string
     */
    private static function maskValues($text) {
        $masked = preg_replace(
            array(
                "/^(Duplicate entry ').*(' for key ')/s",
                "/(value: ').*(' for (?:column|function) )/s",
                "/^(Truncated incorrect [^']* value: ').*(')/s",
                "/^(Incorrect [^']* value: ').*(')$/s",
                "/^(Invalid [^']* character string: ').*(')$/s",
                "/(, record ').*(' would lead to a duplicate entry)/s",
            ),
            array('$1***$2', '$1***$2', '$1***$2', '$1***$2', '$1***$2', '$1***$2'),
            $text
        );
        return $masked === null ? $text : $masked;
    }

}
?>
