<?php

    namespace processid\manager\unit;

    // Require des fichiers requis
    require_once __DIR__ . '/TestUnit.php';

    use Closure;
    use Exception;
    use PDO;
    use PDOStatement;
    use processid\manager\ConnectionManager;
    use processid\manager\DbConnect;
    use processid\manager\exception\DuplicateKeyException;
    use processid\manager\exception\ManagerNotFoundException;
    use processid\manager\exception\QueryException;
    use processid\manager\exception\RecordNotFoundException;
    use processid\manager\Manager;
    use processid\manager\QueryBuilder;
    use processid\manager\unit\src\FailingConstructorManager;
    use processid\manager\unit\src\FailingExecuteStatement;
    use processid\manager\unit\src\Orders;
    use processid\manager\unit\src\TransactionFaultPdo;
    use processid\manager\unit\src\OrdersManager;
    use processid\manager\unit\src\Users;
    use processid\manager\unit\src\UsersManager;
    use ReflectionProperty;
    use RuntimeException;
    use Throwable;

    /**
     * Erreurs SQL du Manager : QueryException (état SQL, code et texte de la requête en échec), DuplicateKeyException pour un
     * doublon, RecordNotFoundException pour findById() sans ligne, et transaction de insertMultiple().
     *
     * DbConnect est en ERRMODE_WARNING : chaque requête en échec émet un avertissement PHP, capturé par capture().
     */
    class ManagerExceptionTest extends TestUnit
    {
        /** @var array Configuration des connexions, conservée pour la reconfigurer après ConnectionManager::clear(). */
        private static array $dbConfigData = [];

        /** @var string[] Avertissements PHP émis pendant le dernier appel capturé. */
        private array $warnings = [];

        /**
         * Initialisation de la base de données.
         *
         * @return void
         */
        public static function setUpBeforeClass(): void
        {
            $dbConfigFile = __DIR__ . '/config/DbConfiguration.json';
            if (!file_exists($dbConfigFile)) {
                throw new Exception('Le fichier de configuration de la base de données est introuvable : ' . $dbConfigFile);
            }

            $dbConfigData = json_decode(file_get_contents($dbConfigFile), true);
            if ($dbConfigData === null) {
                throw new RuntimeException('Erreur lors de la lecture de la configuration de la base de données : ' . json_last_error_msg());
            }

            self::$dbConfigData = $dbConfigData;
            self::configureConnections();
            ConnectionManager::get()->pdo()->exec(file_get_contents(__DIR__ . '/config/test.sql'));
        }

        protected function setUp(): void
        {
            Manager::disableColumnCache();
            Manager::clearMetadataCache();
            $this->warnings = [];
        }

        protected function tearDown(): void
        {
            $pdo = ConnectionManager::get()->pdo();
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Manager::clearMetadataCache();
        }

        // ------------------------------------------------------------------------------------------------------------
        // Doublons
        // ------------------------------------------------------------------------------------------------------------

        /**
         * Critère d'acceptation : un INSERT en doublon lève une DuplicateKeyException qui porte l'erreur de la requête.
         *
         * @return void
         */
        public function testInsertDuplicateThrowsDuplicateKeyException(): void
        {
            $manager = new UsersManager();
            $e = $this->capture(fn() => $manager->persist(new Users(['name' => 'Dup', 'email' => 'alice@example.com'])));

            $this->assertInstanceOf(DuplicateKeyException::class, $e);
            $this->assertInstanceOf(QueryException::class, $e);
            $this->assertInstanceOf(RuntimeException::class, $e);
            $this->assertSame('23000', $e->getSqlState());
            $this->assertSame(1062, $e->getDriverCode());
            $this->assertStringContainsString('Duplicate entry', $e->getDriverMessage());
            $this->assertStringStartsWith('INSERT INTO users_tests', $e->getQuery());
            $this->assertStringStartsWith("Erreur dans add():execute() - 23000 - 1062 - Duplicate entry '***' for key", $e->getMessage());
            $this->assertStringEndsWith(' - ' . $e->getQuery(), $e->getMessage());
            $this->assertStringNotContainsString('alice@example.com', $e->getMessage(), 'Valeur en doublon dans le message');
            $this->assertStringContainsString('alice@example.com', $e->getDriverMessage());
            $this->assertSame(0, $e->getCode(), 'getCode() doit rester 0 (le code du serveur se lit par getDriverCode())');
            $this->assertSame($e->getMessage(), $manager->errorTxt());
        }

        /**
         * Critère d'acceptation : un UPDATE en doublon, avec ou sans liste de champs.
         *
         * @return void
         */
        public function testUpdateDuplicateThrowsDuplicateKeyException(): void
        {
            $manager = new UsersManager();

            $bob = $manager->findById(2);
            $bob->setEmail('alice@example.com');
            $e = $this->capture(fn() => $manager->persist($bob, ['email']));
            $this->assertInstanceOf(DuplicateKeyException::class, $e);
            $this->assertStringStartsWith('Erreur dans update():execute() - 23000 - 1062', $e->getMessage());

            $charlie = $manager->findById(3);
            $charlie->setEmail('alice@example.com');
            $e = $this->capture(fn() => $manager->persist($charlie));
            $this->assertInstanceOf(DuplicateKeyException::class, $e);

            $this->assertSame('bob@example.com', $manager->findById(2)->email());
        }

        /**
         * updateBy() (QueryBuilder::update()) en doublon.
         *
         * @return void
         */
        public function testUpdateByDuplicateThrowsDuplicateKeyException(): void
        {
            $manager = new UsersManager();
            $e = $this->capture(fn() => (new QueryBuilder($manager))->search('id', 2)->update(['email' => 'alice@example.com']));

            $this->assertInstanceOf(DuplicateKeyException::class, $e);
            $this->assertStringStartsWith('Erreur dans updateBy():execute() - 23000 - 1062', $e->getMessage());
        }

        /**
         * insertMultiple() en doublon (contre une ligne existante, puis à l'intérieur du lot) : exception, rien d'inséré,
         * aucune transaction laissée ouverte.
         *
         * @return void
         */
        public function testInsertMultipleDuplicateThrowsAndInsertsNothing(): void
        {
            $manager = new UsersManager();
            $pdo = ConnectionManager::get()->pdo();
            $before = $manager->countAll();

            foreach ([
                'contre une ligne existante' => [['Multi1', 'multi1@example.com'], ['Multi2', 'bob@example.com']],
                'dans le lot' => [['Multi3', 'multi3@example.com'], ['Multi4', 'multi3@example.com']],
            ] as $case => $rows) {
                $e = $this->capture(fn() => $manager->insertMultiple(array_map(fn($r) => new Users(['name' => $r[0], 'email' => $r[1]]), $rows)));
                $this->assertInstanceOf(DuplicateKeyException::class, $e, $case);
                $this->assertStringStartsWith('Erreur dans insertMultiple():execute() - 23000 - 1062', $e->getMessage(), $case);
                $this->assertFalse($pdo->inTransaction(), $case . ' : transaction restée ouverte');
                $this->assertSame($before, $manager->countAll(), $case . ' : lot partiellement inséré');
            }
        }

        /**
         * insertMultiple(ignore: true) : un doublon est ignoré sans exception, les autres lignes sont insérées.
         *
         * @return void
         */
        public function testInsertMultipleIgnoreSkipsDuplicatesSilently(): void
        {
            $manager = new UsersManager();
            $e = $this->capture(fn() => $manager->insertMultiple([
                new Users(['name' => 'Ignore1', 'email' => 'alice@example.com']),
                new Users(['name' => 'Ignore2', 'email' => 'ignore2@example.com']),
            ], true));

            $this->assertNull($e);
            $this->assertSame(1, $manager->countBy((new QueryBuilder($manager))->search('email', 'ignore2@example.com')->build()));
            $this->assertSame('Alice', $manager->findById(1)->name());
        }

        /**
         * persist(ignore: true) sans ligne insérée : Exception « Aucune ligne ajoutée » inchangée, ce n'est pas une erreur SQL.
         *
         * @return void
         */
        public function testIgnoredInsertWithoutRowKeepsPlainException(): void
        {
            $e = $this->capture(fn() => (new UsersManager())->persist(new Users(['name' => 'Dup', 'email' => 'alice@example.com']), '', true));

            $this->assertInstanceOf(Exception::class, $e);
            $this->assertNotInstanceOf(QueryException::class, $e);
            $this->assertSame('Aucune ligne ajoutée', $e->getMessage());
        }

        // ------------------------------------------------------------------------------------------------------------
        // Autres erreurs SQL
        // ------------------------------------------------------------------------------------------------------------

        /**
         * Critère d'acceptation : une autre erreur SQL n'est pas un doublon, même avec le même SQLSTATE 23000 (clé étrangère).
         *
         * @return void
         */
        public function testForeignKeyViolationIsNotDuplicate(): void
        {
            $e = $this->capture(fn() => (new OrdersManager())->persist(new Orders(['user_id' => 999999, 'total' => 10])));

            $this->assertInstanceOf(QueryException::class, $e);
            $this->assertNotInstanceOf(DuplicateKeyException::class, $e);
            $this->assertSame('23000', $e->getSqlState());
            $this->assertSame(1452, $e->getDriverCode());
            $this->assertStringStartsWith('Erreur dans add():execute() - 23000 - 1452', $e->getMessage());
        }

        /**
         * Critère d'acceptation : une colonne inconnue échoue à la préparation (requêtes préparées côté serveur) et lève une
         * QueryException portant l'erreur de la connexion.
         *
         * @return void
         */
        public function testUnknownColumnAtPrepareThrowsQueryException(): void
        {
            $pdo = ConnectionManager::get()->pdo();
            // Colonne connue du cache des métadonnées puis retirée de la table (schéma changé sous un processus en cours).
            $pdo->exec('ALTER TABLE users_tests ADD COLUMN tmp_dropped VARCHAR(10) NULL');
            try {
                $manager = new UsersManager();
                $manager->fieldsList();
                $pdo->exec('ALTER TABLE users_tests DROP COLUMN tmp_dropped');
                $e = $this->capture(fn() => $manager->findAll(['id', 'tmp_dropped']));
            } finally {
                if ($pdo->query("SHOW COLUMNS FROM users_tests LIKE 'tmp_dropped'")->fetch()) {
                    $pdo->exec('ALTER TABLE users_tests DROP COLUMN tmp_dropped');
                }
            }

            $this->assertInstanceOf(QueryException::class, $e);
            $this->assertNotInstanceOf(DuplicateKeyException::class, $e);
            $this->assertSame('42S22', $e->getSqlState());
            $this->assertSame(1054, $e->getDriverCode());
            $this->assertStringStartsWith('Erreur dans findAll():prepare() - 42S22 - 1054', $e->getMessage());
        }

        /**
         * Une requête en échec à l'exécution lève une QueryException portant l'erreur de la requête (avant : 00000 de la
         * connexion, ou liste vide pour les lectures). max_join_size=1 fait échouer ces requêtes à l'exécution sur MySQL 8
         * et MariaDB (les COUNT ne le sont que sur MariaDB : non retenus).
         *
         * @dataProvider statementErrorCallProvider
         *
         * @param Closure $call
         * @param string $context
         *
         * @return void
         */
        public function testExecuteFailureCarriesStatementError(Closure $call, string $context): void
        {
            $db = $this->newConnection();
            $db->pdo()->exec('SET SESSION sql_big_selects = 0, max_join_size = 1');
            $manager = new UsersManager();

            $e = $this->capture(fn() => $call($manager, $db));

            $this->assertInstanceOf(QueryException::class, $e, $context);
            $this->assertSame('42000', $e->getSqlState(), $e->getMessage());
            $this->assertSame(1104, $e->getDriverCode());
            $this->assertStringStartsWith('Erreur dans ' . $context . ' - 42000 - 1104', $e->getMessage());
            $this->assertSame($e->getMessage(), $manager->errorTxt());
        }

        /**
         * @return array<string, array{0: Closure, 1: string}>
         */
        public static function statementErrorCallProvider(): array
        {
            $arg = fn(Manager $m) => (new QueryBuilder($m))->search('status', 'aucun')->build();

            return [
                'findByIds' => [fn(UsersManager $m, DbConnect $db) => $m->findByIds([1, 2, 3, 4], '*', $db), 'findByIds():execute()'],
                'findBy' => [fn(UsersManager $m, DbConnect $db) => $m->findBy([], null, $db), 'search():execute()'],
                'findAll' => [fn(UsersManager $m, DbConnect $db) => $m->findAll('*', [], $db), 'findAll():execute()'],
                'updateBy' => [fn(UsersManager $m, DbConnect $db) => $m->updateBy($arg($m), ['name' => 'X'], $db), 'updateBy():execute()'],
                'deleteBy' => [fn(UsersManager $m, DbConnect $db) => $m->deleteBy($arg($m), $db), 'deleteBy():execute()'],
            ];
        }

        /**
         * Chaque exécution est contrôlée : une requête dont execute() rend false lève une QueryException, pour toutes les
         * méthodes qui interrogent la base.
         *
         * @dataProvider executeCallProvider
         *
         * @param Closure $call Appel testé, reçoit le manager et la connexion en échec.
         * @param string $context
         *
         * @return void
         */
        public function testEveryExecuteFailureIsReported(Closure $call, string $context): void
        {
            $manager = new UsersManager();
            $alice = $manager->findById(1);
            $db = $this->newConnection();
            $db->pdo()->setAttribute(PDO::ATTR_STATEMENT_CLASS, [FailingExecuteStatement::class]);

            $e = $this->capture(fn() => $call($manager, $db, $alice));

            $this->assertInstanceOf(QueryException::class, $e, $context);
            $this->assertStringStartsWith('Erreur dans ' . $context . ' - 00000 - ', $e->getMessage(), 'Repli sur la connexion (aucune erreur sur la requête)');
            $this->assertFalse($db->pdo()->inTransaction(), $context . ' : transaction restée ouverte');
        }

        /**
         * @return array<string, array{0: Closure, 1: string}>
         */
        public static function executeCallProvider(): array
        {
            $arg = fn(Manager $m) => (new QueryBuilder($m))->search('id', 1)->build();

            return [
                'findById' => [fn(UsersManager $m, DbConnect $db) => $m->findById(1, '*', $db), 'findById():execute()'],
                'findByIds' => [fn(UsersManager $m, DbConnect $db) => $m->findByIds([1, 2], '*', $db), 'findByIds():execute()'],
                'findBy' => [fn(UsersManager $m, DbConnect $db) => $m->findBy([], null, $db), 'search():execute()'],
                'countBy' => [fn(UsersManager $m, DbConnect $db) => $m->countBy([], $db), 'countBy():execute()'],
                'findAll' => [fn(UsersManager $m, DbConnect $db) => $m->findAll('*', [], $db), 'findAll():execute()'],
                'countAll' => [fn(UsersManager $m, DbConnect $db) => $m->countAll($db), 'countAll():execute()'],
                'updateBy' => [fn(UsersManager $m, DbConnect $db) => $m->updateBy($arg($m), ['name' => 'X'], $db), 'updateBy():execute()'],
                'deleteBy' => [fn(UsersManager $m, DbConnect $db) => $m->deleteBy($arg($m), $db), 'deleteBy():execute()'],
                'delete' => [fn(UsersManager $m, DbConnect $db) => $m->delete(999999, $db), 'delete():execute()'],
                'persist (insertion)' => [fn(UsersManager $m, DbConnect $db) => $m->persist(new Users(['name' => 'Exe', 'email' => 'exe@example.com']), '', false, $db), 'add():execute()'],
                'persist (mise à jour)' => [fn(UsersManager $m, DbConnect $db, Users $alice) => $m->persist($alice, ['name'], false, $db), 'update():execute()'],
                'insertMultiple' => [fn(UsersManager $m, DbConnect $db) => $m->insertMultiple([new Users(['name' => 'Exe', 'email' => 'exe@example.com'])], false, $db), 'insertMultiple():execute()'],
            ];
        }

        /**
         * Écritures refusées à la préparation (transaction en lecture seule) : QueryException avec l'erreur de la connexion.
         *
         * @dataProvider writeCallProvider
         *
         * @param Closure $call
         * @param string $context
         *
         * @return void
         */
        public function testWritePrepareFailureCarriesConnectionError(Closure $call, string $context): void
        {
            $manager = new UsersManager();
            $alice = $manager->findById(1);
            $db = $this->newConnection();
            $db->pdo()->exec('SET SESSION TRANSACTION READ ONLY');
            $db->pdo()->beginTransaction();

            try {
                $e = $this->capture(fn() => $call($manager, $db, $alice));
            } finally {
                $db->pdo()->rollBack();
            }

            $this->assertInstanceOf(QueryException::class, $e, $context);
            $this->assertSame('25006', $e->getSqlState(), $e->getMessage());
            $this->assertSame(1792, $e->getDriverCode());
            $this->assertStringStartsWith('Erreur dans ' . $context . ' - 25006 - 1792', $e->getMessage());
            $this->assertSame($e->getMessage(), $manager->errorTxt(), 'errorTxt() après un échec de préparation');
        }

        /**
         * @return array<string, array{0: Closure, 1: string}>
         */
        public static function writeCallProvider(): array
        {
            $arg = fn(Manager $m) => (new QueryBuilder($m))->search('id', 1)->build();

            return [
                'persist (insertion)' => [fn(UsersManager $m, DbConnect $db) => $m->persist(new Users(['name' => 'Ro', 'email' => 'ro@example.com']), '', false, $db), 'add():prepare()'],
                'persist (mise à jour)' => [fn(UsersManager $m, DbConnect $db, Users $alice) => $m->persist($alice, ['name'], false, $db), 'update():prepare()'],
                'updateBy' => [fn(UsersManager $m, DbConnect $db) => $m->updateBy($arg($m), ['name' => 'X'], $db), 'updateBy():prepare()'],
                'deleteBy' => [fn(UsersManager $m, DbConnect $db) => $m->deleteBy($arg($m), $db), 'deleteBy():prepare()'],
                'delete' => [fn(UsersManager $m, DbConnect $db) => $m->delete(999999, $db), 'delete():prepare()'],
                'insertMultiple' => [fn(UsersManager $m, DbConnect $db) => $m->insertMultiple([new Users(['name' => 'Ro', 'email' => 'ro@example.com'])], false, $db), 'insertMultiple():prepare()'],
            ];
        }

        /**
         * Lectures sur une connexion perdue : QueryException à la préparation, avec le code du client (2006 ou 2013).
         *
         * @dataProvider readCallProvider
         *
         * @param Closure $call
         * @param string $context
         *
         * @return void
         */
        public function testReadOnLostConnectionThrowsQueryException(Closure $call, string $context): void
        {
            $manager = new UsersManager();
            $db = $this->newLostConnection();

            $e = $this->capture(fn() => $call($manager, $db));

            $this->assertInstanceOf(QueryException::class, $e, $context);
            $this->assertContains($e->getDriverCode(), [2006, 2013], $e->getMessage());
            $this->assertStringStartsWith('Erreur dans ' . $context . ' - HY000 - ', $e->getMessage());
        }

        /**
         * @return array<string, array{0: Closure, 1: string}>
         */
        public static function readCallProvider(): array
        {
            return [
                'findById' => [fn(UsersManager $m, DbConnect $db) => $m->findById(1, '*', $db), 'findById():prepare()'],
                'findByIds' => [fn(UsersManager $m, DbConnect $db) => $m->findByIds([1, 2], '*', $db), 'findByIds():prepare()'],
                'findBy' => [fn(UsersManager $m, DbConnect $db) => $m->findBy([], null, $db), 'search():prepare()'],
                'countBy' => [fn(UsersManager $m, DbConnect $db) => $m->countBy([], $db), 'countBy():prepare()'],
                'findAll' => [fn(UsersManager $m, DbConnect $db) => $m->findAll('*', [], $db), 'findAll():prepare()'],
                'countAll' => [fn(UsersManager $m, DbConnect $db) => $m->countAll($db), 'countAll():prepare()'],
            ];
        }

        /**
         * insertMultiple() sur une connexion perdue : l'échec du début de transaction est signalé (aucune insertion hors
         * transaction).
         *
         * @return void
         */
        public function testInsertMultipleOnLostConnectionThrows(): void
        {
            $manager = new UsersManager();
            $db = $this->newLostConnection();

            $e = $this->capture(fn() => $manager->insertMultiple([new Users(['name' => 'Lost', 'email' => 'lost@example.com'])], false, $db));

            $this->assertInstanceOf(QueryException::class, $e, 'insertMultiple() sur une connexion perdue : ' . ($e ? get_class($e) : 'aucune exception'));
            $this->assertStringStartsWith('Erreur dans insertMultiple():beginTransaction() - HY000 - ', $e->getMessage());
            $this->assertContains($e->getDriverCode(), [2006, 2013]);
            $this->assertSame(0, $manager->countBy((new QueryBuilder($manager))->search('email', 'lost@example.com')->build()));
        }

        /**
         * recordFields() : une préparation en échec lève une QueryException (avant : erreur fatale E_USER_ERROR).
         *
         * @return void
         */
        public function testColumnReadPrepareFailureThrowsQueryException(): void
        {
            $victim = ConnectionManager::get();
            $id = (int)$victim->pdo()->query('SELECT CONNECTION_ID()')->fetchColumn();
            $this->newConnection()->pdo()->exec('KILL ' . $id);

            try {
                $e = $this->capture(fn() => new UsersManager());
            } finally {
                // Nouvelle connexion par défaut pour les tests suivants.
                ConnectionManager::clear();
                self::configureConnections();
            }

            $this->assertInstanceOf(QueryException::class, $e);
            $this->assertStringStartsWith('Erreur dans recordFields():prepare() - HY000 - ', $e->getMessage());
        }

        // ------------------------------------------------------------------------------------------------------------
        // Transaction de l'appelant
        // ------------------------------------------------------------------------------------------------------------

        /**
         * insertMultiple() dans une transaction de l'appelant ne la valide pas : l'appelant garde la main (annulation ici).
         *
         * @return void
         */
        public function testInsertMultipleDoesNotCommitCallerTransaction(): void
        {
            $manager = new UsersManager();
            $pdo = ConnectionManager::get()->pdo();

            $pdo->beginTransaction();
            $manager->insertMultiple([new Users(['name' => 'Tx', 'email' => 'tx@example.com'])]);
            $this->assertTrue($pdo->inTransaction(), 'insertMultiple() a fermé la transaction de l\'appelant');
            $pdo->rollBack();

            $this->assertSame(0, $manager->countBy((new QueryBuilder($manager))->search('email', 'tx@example.com')->build()));
        }

        /**
         * insertMultiple() en échec dans une transaction de l'appelant : exception, transaction toujours ouverte, travail
         * antérieur de l'appelant gardé (avant : beginTransaction() imbriqué levait, et le rollBack() annulait l'appelant).
         *
         * @return void
         */
        public function testInsertMultipleFailureKeepsCallerWork(): void
        {
            $manager = new UsersManager();
            $pdo = ConnectionManager::get()->pdo();

            $pdo->beginTransaction();
            $manager->persist(new Users(['name' => 'Avant', 'email' => 'avant@example.com']));
            $e = $this->capture(fn() => $manager->insertMultiple([new Users(['name' => 'Lot', 'email' => 'alice@example.com'])]));
            $this->assertInstanceOf(DuplicateKeyException::class, $e);
            $this->assertTrue($pdo->inTransaction(), 'insertMultiple() a fermé la transaction de l\'appelant');
            $pdo->commit();

            $this->assertSame(1, $manager->countBy((new QueryBuilder($manager))->search('email', 'avant@example.com')->build()));
        }

        /**
         * insertMultiple() dans sa propre transaction : si la validation échoue, l'insertion est annulée (la ligne n'existe
         * pas) et l'erreur est levée ; si l'annulation lève à son tour, l'erreur d'origine prime.
         *
         * @return void
         */
        public function testInsertMultipleRollsBackOwnTransactionWhenCommitFails(): void
        {
            $manager = new UsersManager();

            foreach (['commit en échec' => false, 'commit puis rollBack en échec' => true] as $case => $failRollBack) {
                $email = 'commit-' . (int)$failRollBack . '@example.com';
                $db = $this->newConnection();
                $pdo = $this->replacePdo($db);
                $pdo->failCommit = true;
                $pdo->failRollBack = $failRollBack;

                $e = $this->capture(fn() => $manager->insertMultiple([new Users(['name' => 'Commit', 'email' => $email])], false, $db));

                $this->assertInstanceOf(QueryException::class, $e, $case . ' : ' . ($e ? get_class($e) . ' ' . $e->getMessage() : 'aucune exception'));
                $this->assertStringStartsWith('Erreur dans insertMultiple():commit() - ', $e->getMessage(), $case);
                $this->assertFalse($pdo->inTransaction(), $case . ' : transaction restée ouverte');
                // Compté sur la même connexion : sans annulation, la ligne non validée y serait visible.
                $this->assertSame(0, $manager->countBy((new QueryBuilder($manager))->search('email', $email)->build(), $db), $case . ' : insertion non annulée');
            }
        }

        // ------------------------------------------------------------------------------------------------------------
        // Ligne introuvable
        // ------------------------------------------------------------------------------------------------------------

        /**
         * findById() sans ligne : RecordNotFoundException, message inchangé, distincte d'une erreur SQL.
         *
         * @return void
         */
        public function testFindByIdWithoutRowThrowsRecordNotFound(): void
        {
            $e = $this->capture(fn() => (new UsersManager())->findById(999999));

            $this->assertInstanceOf(RecordNotFoundException::class, $e);
            $this->assertNotInstanceOf(QueryException::class, $e);
            $this->assertSame('Aucun résultat pour l\'ID : 999999 dans la table : users_tests', $e->getMessage());
            $this->assertSame([], $this->warnings);
        }

        /**
         * QueryBuilder : un Manager de jointure qui ne peut pas être construit lève ManagerNotFoundException (inchangé), avec
         * l'erreur d'origine en previous.
         *
         * @return void
         */
        public function testUnbuildableJoinManagerKeepsCause(): void
        {
            $e = $this->capture(fn() => (new QueryBuilder(new UsersManager()))->join('id', FailingConstructorManager::class, 'id'));

            $this->assertInstanceOf(ManagerNotFoundException::class, $e);
            $this->assertSame("La classe '" . FailingConstructorManager::class . "' n'est pas un Manager valide.", $e->getMessage());
            $this->assertInstanceOf(RuntimeException::class, $e->getPrevious());
            $this->assertSame('construction en échec (test)', $e->getPrevious()->getMessage());
        }

        // ------------------------------------------------------------------------------------------------------------
        // QueryException
        // ------------------------------------------------------------------------------------------------------------

        /**
         * Doublon = SQLSTATE 23000 et code 1062 (entier ou chaîne numérique) ; tout autre couple reste une QueryException.
         *
         * @return void
         */
        public function testFromErrorInfoRecognizesDuplicateOnly(): void
        {
            $this->assertInstanceOf(DuplicateKeyException::class, QueryException::fromErrorInfo('x()', ['23000', 1062, 'Duplicate entry'], 'Q'));
            $this->assertInstanceOf(DuplicateKeyException::class, QueryException::fromErrorInfo('x()', ['23000', '1062', 'Duplicate entry'], 'Q'));
            foreach ([['23000', 1048, 'cannot be null'], ['23000', 1452, 'foreign key'], ['HY000', 1062, ''], ['00000', null, null], []] as $info) {
                $e = QueryException::fromErrorInfo('x()', $info, 'Q');
                $this->assertNotInstanceOf(DuplicateKeyException::class, $e, json_encode($info));
                $this->assertSame(0, $e->getCode());
            }

            $e = QueryException::fromErrorInfo('add():execute()', ['00000', null, null], 'INSERT', ' - :id=3');
            $this->assertSame('Erreur dans add():execute() - 00000 -  -  - INSERT - :id=3', $e->getMessage());
            $this->assertNull($e->getDriverCode());
            $this->assertSame('INSERT', $e->getQuery());
        }

        /**
         * Le message masque les valeurs citées par le serveur (formats MySQL 8 et MariaDB) ; getDriverMessage() les garde.
         *
         * @return void
         */
        public function testMessageMasksQuotedValues(): void
        {
            $cases = [
                "Duplicate entry 'alice@example.com' for key 'users_tests.email'" => "Duplicate entry '***' for key 'users_tests.email'",
                "Duplicate entry 'o'brien-42' for key 'uk'" => "Duplicate entry '***' for key 'uk'",
                "Incorrect integer value: 'secret' for column 'n' at row 1" => "Incorrect integer value: '***' for column 'n' at row 1",
                "Incorrect integer value: 'secret' for column `db`.`t`.`n` at row 1" => "Incorrect integer value: '***' for column `db`.`t`.`n` at row 1",
                "Truncated incorrect DOUBLE value: 'secret'" => "Truncated incorrect DOUBLE value: '***'",
                "Incorrect DATETIME value: 'secret'" => "Incorrect DATETIME value: '***'",
                "Incorrect integer value: 'a' for column 'b' for column 'n' at row 1" => "Incorrect integer value: '***' for column 'n' at row 1",
                "Invalid utf8mb4 character string: 'F09F98'" => "Invalid utf8mb4 character string: '***'",
                "Incorrect datetime value: 'secret' for function str_to_date" => "Incorrect datetime value: '***' for function str_to_date",
                "Foreign key constraint for table 't', record 'secret' would lead to a duplicate entry in table 'u', key 'k'" => "Foreign key constraint for table 't', record '***' would lead to a duplicate entry in table 'u', key 'k'",
                "Foreign key constraint for table 't', record 'secret' would lead to a duplicate entry in a child table" => "Foreign key constraint for table 't', record '***' would lead to a duplicate entry in a child table",
                "Duplicate entry 'ligne1\nligne2 é' for key 'uk'" => "Duplicate entry '***' for key 'uk'",
                "Unknown column 'x' in 'field list'" => "Unknown column 'x' in 'field list'",
                "Column 'code' cannot be null" => "Column 'code' cannot be null",
            ];
            foreach ($cases as $text => $masked) {
                $this->assertSame($masked, QueryException::maskValues($text));
                $e = QueryException::fromErrorInfo('x()', ['23000', 1, $text], 'Q');
                $this->assertSame('Erreur dans x() - 23000 - 1 - ' . $masked . ' - Q', $e->getMessage());
                $this->assertSame($text, $e->getDriverMessage());
            }
        }

        /**
         * Exécution en échec sans erreur sur la requête : l'erreur de la connexion est reprise.
         *
         * @return void
         */
        public function testFromStatementFallsBackOnConnectionError(): void
        {
            $statement = $this->createMock(PDOStatement::class);
            $statement->method('errorInfo')->willReturn(['00000', null, null]);
            $pdo = $this->createMock(PDO::class);
            $pdo->method('errorInfo')->willReturn(['HY000', 2006, 'MySQL server has gone away']);

            $e = QueryException::fromStatement('add():execute()', $statement, $pdo, 'INSERT');
            $this->assertSame('HY000', $e->getSqlState());
            $this->assertSame(2006, $e->getDriverCode());

            $statement = $this->createMock(PDOStatement::class);
            $statement->method('errorInfo')->willReturn(['23000', 1062, 'Duplicate entry']);
            $this->assertInstanceOf(DuplicateKeyException::class, QueryException::fromStatement('add():execute()', $statement, $pdo, 'INSERT'));
        }

        // ------------------------------------------------------------------------------------------------------------
        // Outils
        // ------------------------------------------------------------------------------------------------------------

        /**
         * Exécute l'appel en gardant les avertissements de PDO (ERRMODE_WARNING) au lieu de les laisser convertir en erreur
         * de test ; rend l'exception levée, ou null. Tout autre message PHP (notice, avertissement hors PDO, dépréciation)
         * fait échouer le test.
         *
         * @param callable $call
         *
         * @return Throwable|null
         */
        private function capture(callable $call): ?Throwable
        {
            $unexpected = [];
            set_error_handler(function (int $errno, string $errstr) use (&$unexpected): bool {
                if ($errno === E_WARNING && preg_match('/^PDO(Statement)?::\w+\(\): /', $errstr)) {
                    $this->warnings[] = $errstr;
                } else {
                    $unexpected[] = $errno . ' ' . $errstr;
                }

                return true;
            });
            try {
                $call();
                $thrown = null;
            } catch (Throwable $e) {
                $thrown = $e;
            } finally {
                restore_error_handler();
            }
            $this->assertSame([], $unexpected, 'Message PHP inattendu pendant l\'appel');

            return $thrown;
        }

        /**
         * Connexion dédiée au test, sur le profil « test ».
         *
         * @return DbConnect
         */
        private function newConnection(): DbConnect
        {
            return new DbConnect(self::$dbConfigData['test']);
        }

        /**
         * Remplace la connexion PDO d'un DbConnect par une TransactionFaultPdo ouverte avec les mêmes réglages.
         *
         * @param DbConnect $db
         *
         * @return TransactionFaultPdo
         */
        private function replacePdo(DbConnect $db): TransactionFaultPdo
        {
            $config = self::$dbConfigData['test'];
            $pdo = new TransactionFaultPdo(
                $config['type'] . ':host=' . $config['host'] . ';dbname=' . $config['database'] . ';charset=utf8',
                $config['user'],
                $config['pass']
            );
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_WARNING);
            $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
            (new ReflectionProperty(DbConnect::class, '_pdo'))->setValue($db, $pdo);

            return $pdo;
        }

        /**
         * Connexion dédiée dont la session a été tuée côté serveur.
         *
         * @return DbConnect
         */
        private function newLostConnection(): DbConnect
        {
            $victim = $this->newConnection();
            $id = (int)$victim->pdo()->query('SELECT CONNECTION_ID()')->fetchColumn();
            ConnectionManager::get()->pdo()->exec('KILL ' . $id);

            return $victim;
        }

        /**
         * @return void
         */
        private static function configureConnections(): void
        {
            ConnectionManager::setConfig(self::$dbConfigData);
            ConnectionManager::setDefaultProfile('test');
        }
    }
