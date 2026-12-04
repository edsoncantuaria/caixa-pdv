<?php

namespace App\Drivers\Contracts;

use App\Models\Product;
use App\Models\Sale;

interface ErpConnector
{
    public function name(): string;

    /**
     * Ponto de extensão para ERPs externos (ex.: Bling API v3, Tiny/Olist, Nuvemshop).
     *
     * @return array{synced:bool, message:string, external_id:?string}
     */
    public function pushSale(Sale $sale): array;

    /**
     * @return array{synced:bool, message:string}
     */
    public function syncStock(Product $product): array;
}
