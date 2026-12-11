<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Product;

class StockBarcodeUpload extends Model
{
    protected $table = "stock_barcode_uploads";
     protected $fillable = [
            "product_id",
            "barcode_no",
            "entry_date"
        ];
    /**
     * Get the product that owns the StockBarcodeUpload
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', 'id');
    }
}
