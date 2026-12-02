<?php

    namespace processid\manager\unit\src;

    use processid\manager\Manager;
    use RuntimeException;

    /**
     * @Nota : pour test. Manager dont la construction échoue (comme une lecture des colonnes impossible).
     */
    class FailingConstructorManager extends Manager
    {
        public function __construct()
        {
            throw new RuntimeException('construction en échec (test)');
        }
    }
