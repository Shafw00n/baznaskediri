<?php

namespace App\Exceptions;

use Exception;

class InsufficientBalanceException extends Exception
{
    public function __construct(float $available)
    {
        parent::__construct(
            'Saldo tidak mencukupi. Saldo kas tersedia: Rp '.number_format($available, 0, ',', '.')
        );
    }
}