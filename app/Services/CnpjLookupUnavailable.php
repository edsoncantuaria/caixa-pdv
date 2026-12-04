<?php

namespace App\Services;

use RuntimeException;

class CnpjLookupUnavailable extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('A consulta de CNPJ está indisponível no momento.');
    }
}
