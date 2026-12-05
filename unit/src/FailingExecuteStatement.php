<?php

    namespace processid\manager\unit\src;

    use PDOStatement;

    /**
     * @Nota : pour test. Requête préparée dont execute() échoue sans exception, comme en PDO::ERRMODE_WARNING
     * (à installer avec PDO::ATTR_STATEMENT_CLASS).
     */
    class FailingExecuteStatement extends PDOStatement
    {
        protected function __construct()
        {
        }

        public function execute(?array $params = null): bool
        {
            return false;
        }
    }
