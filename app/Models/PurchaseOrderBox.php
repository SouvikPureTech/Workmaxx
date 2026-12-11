<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\PurchaseOrder;
use App\Models\Product;

class PurchaseOrderBox extends Model
{
    
    protected $fillable = [
            'po_uniquie_id', 'purchase_order_id', 'product_id', 'pcs', 'barcode_no', 'code_html', 'code_base64_img', 'is_scanned', 'scan_no', 'is_bulk_scanned', 'is_goods_in', 'is_new', 'po_weight_val', 'scanned_weight_val', 'is_archived'
        ];
    protected $table = "purchase_order_boxes";

    /**
     * Get the purchase_orders that owns the PurchaseOrderBox
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function purchase_orders(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id', 'id');
    }

    

    /**
     * Get the product that owns the PurchaseOrderBox
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', 'id');
    }
}
