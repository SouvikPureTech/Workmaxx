<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Product;

class StockAudit extends Model
{
    protected $table = "stock_audits";
    protected $fillable = [
            'product_id', 'quantity', 'entry_date', 'godown_quantity', 'stock_barcode_uploaded_at'
        ];
    /**
     * Get the product that owns the StockAudit
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', 'id');
    }
}
