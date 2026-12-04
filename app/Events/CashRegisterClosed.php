<?php

namespace App\Events;

use App\Models\CashRegister;
use Illuminate\Foundation\Events\Dispatchable;

class CashRegisterClosed
{
    use Dispatchable;

    public function __construct(public readonly CashRegister $cashRegister) {}
}
