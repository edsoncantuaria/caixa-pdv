<?php

namespace App\Drivers\Erp;

use App\Drivers\Contracts\ErpConnector;
use App\Models\Product;
use App\Models\Sale;

class NullErpConnector implements ErpConnector
{
    public function name(): string
    {
        return 'none';
    }

    public function pushSale(Sale $sale): array
    {
        return [
            'synced' => false,
            'message' => 'Nenhum conector ERP ativo. Use Webhooks ou a API /api/v1 para integrar com Bling ou loja virtual.',
            'external_id' => null,
        ];
    }

    public function syncStock(Product $product): array
    {
        return [
            'synced' => false,
            'message' => 'Nenhum conector ERP ativo.',
        ];
    }
}
