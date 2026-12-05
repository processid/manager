<?php

    namespace processid\manager\exception;

    use Exception;

    /**
     * Aucune ligne pour l'identifiant demandé (findById()). Une erreur SQL lève une QueryException.
     */
    class RecordNotFoundException extends Exception
    {
    }
