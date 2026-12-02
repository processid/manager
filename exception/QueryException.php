<?php

    namespace processid\manager\exception;

    use PDO;
    use PDOStatement;
    use RuntimeException;
    use Throwable;

    /**
     * Requête SQL en échec, à la préparation ou à l'exécution.
     *
     * Porte l'état SQL (SQLSTATE), le code et le texte d'erreur du serveur, ainsi que la requête. getCode() vaut toujours 0 :
     * le code du serveur se lit par getDriverCode().
     */
    class QueryException extends RuntimeException
    {
        private string $sqlState;

        private ?int $driverCode;

        private string $driverMessage;

        private string $query;

        public function __construct(string $message, string $sqlState = '', ?int $driverCode = null, string $driverMessage = '', string $query = '', ?Throwable $previous = null)
        {
            parent::__construct($message, 0, $previous);
            $this->sqlState = $sqlState;
            $this->driverCode = $driverCode;
            $this->driverMessage = $driverMessage;
            $this->query = $query;
        }

        /**
         * Exception d'une requête dont l'exécution a échoué : l'erreur est lue sur la requête, ou sur la connexion si la
         * requête n'en porte pas.
         *
         * @param string $context Méthode en échec, reprise dans le message (ex. « add():execute() »).
         * @param PDOStatement $statement
         * @param PDO $pdo Connexion de la requête.
         * @param string $query
         * @param string $detail Texte ajouté à la fin du message (ex. l'identifiant demandé).
         *
         * @return QueryException DuplicateKeyException pour un doublon.
         */
        public static function fromStatement(string $context, PDOStatement $statement, PDO $pdo, string $query, string $detail = ''): QueryException
        {
            $errorInfo = $statement->errorInfo();
            if (in_array((string)($errorInfo[0] ?? ''), ['', '00000'], true)) {
                $errorInfo = $pdo->errorInfo();
            }

            return self::fromErrorInfo($context, $errorInfo, $query, $detail);
        }

        /**
         * Exception d'une opération en échec sur la connexion (préparation, validation de transaction).
         *
         * @param string $context
         * @param PDO $pdo
         * @param string $query
         * @param string $detail
         *
         * @return QueryException DuplicateKeyException pour un doublon.
         */
        public static function fromConnection(string $context, PDO $pdo, string $query, string $detail = ''): QueryException
        {
            return self::fromErrorInfo($context, $pdo->errorInfo(), $query, $detail);
        }

        /**
         * Exception construite depuis un tableau errorInfo() de PDO : [SQLSTATE, code du serveur, texte].
         *
         * @param string $context
         * @param array<int, mixed> $errorInfo
         * @param string $query
         * @param string $detail
         *
         * @return QueryException DuplicateKeyException pour un doublon.
         */
        public static function fromErrorInfo(string $context, array $errorInfo, string $query, string $detail = ''): QueryException
        {
            $sqlState = isset($errorInfo[0]) && is_scalar($errorInfo[0]) ? (string)$errorInfo[0] : '';
            $driverCode = isset($errorInfo[1]) && is_numeric($errorInfo[1]) ? (int)$errorInfo[1] : null;
            $driverMessage = isset($errorInfo[2]) && is_scalar($errorInfo[2]) ? (string)$errorInfo[2] : '';
            $message = 'Erreur dans ' . $context . ' - ' . $sqlState . ' - ' . ($driverCode ?? '') . ' - ' . self::maskValues($driverMessage) . ' - ' . $query . $detail;

            if (DuplicateKeyException::matches($sqlState, $driverCode)) {
                return new DuplicateKeyException($message, $sqlState, $driverCode, $driverMessage, $query);
            }

            return new QueryException($message, $sqlState, $driverCode, $driverMessage, $query);
        }

        /**
         * Texte du serveur sans les valeurs qu'il cite (doublon, valeur incorrecte) : le message est journalisé ou affiché, et
         * la valeur peut être une donnée personnelle ou une clé. Le texte complet reste dans getDriverMessage().
         *
         * @param string $text
         *
         * @return string
         */
        public static function maskValues(string $text): string
        {
            return preg_replace(
                [
                    "/^(Duplicate entry ').*(' for key ')/s",
                    "/(value: ').*(' for (?:column|function) )/s",
                    "/^(Truncated incorrect [^']* value: ').*(')/s",
                    "/^(Incorrect [^']* value: ').*(')$/s",
                    "/^(Invalid [^']* character string: ').*(')$/s",
                    "/(, record ').*(' would lead to a duplicate entry)/s",
                ],
                ['$1***$2', '$1***$2', '$1***$2', '$1***$2', '$1***$2', '$1***$2'],
                $text
            ) ?? $text;
        }

        /**
         * SQLSTATE de l'erreur (ex. « 23000 »), vide s'il est inconnu.
         */
        public function getSqlState(): string
        {
            return $this->sqlState;
        }

        /**
         * Code d'erreur du serveur (ex. 1062), null s'il est inconnu.
         */
        public function getDriverCode(): ?int
        {
            return $this->driverCode;
        }

        /**
         * Texte complet de l'erreur renvoyé par le serveur, valeurs citées comprises (absentes de getMessage()).
         */
        public function getDriverMessage(): string
        {
            return $this->driverMessage;
        }

        /**
         * Requête en échec, avec ses marqueurs (sans les valeurs liées).
         */
        public function getQuery(): string
        {
            return $this->query;
        }
    }
