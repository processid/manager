<?php

    namespace processid\manager\unit\src;

    use PDO;
    use RuntimeException;

    /**
     * @Nota : pour test. Connexion PDO dont la validation de transaction peut échouer (commit() rend false, comme en
     * ERRMODE_WARNING) et dont l'annulation peut lever une exception après avoir annulé.
     */
    class TransactionFaultPdo extends PDO
    {
        public bool $failCommit = false;

        public bool $failRollBack = false;

        public function commit(): bool
        {
            return $this->failCommit ? false : parent::commit();
        }

        public function rollBack(): bool
        {
            $done = parent::rollBack();
            if ($this->failRollBack) {
                throw new RuntimeException('rollBack en échec (test)');
            }

            return $done;
        }
    }
