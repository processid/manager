<?php

    namespace processid\manager\exception;

    /**
     * Écriture refusée par un index unique (SQLSTATE 23000, code 1062).
     *
     * Permet à l'appelant de distinguer un doublon (nouvel essai avec une autre valeur) de toute autre erreur SQL.
     */
    class DuplicateKeyException extends QueryException
    {
        public const SQL_STATE = '23000';

        public const DRIVER_CODE = 1062;

        /**
         * Indique si un couple SQLSTATE / code du serveur correspond à un doublon. SQLSTATE 23000 seul ne suffit pas : une
         * colonne NOT NULL ou une clé étrangère le produisent aussi.
         */
        public static function matches(string $sqlState, ?int $driverCode): bool
        {
            return $sqlState === self::SQL_STATE && $driverCode === self::DRIVER_CODE;
        }
    }
