<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarrantyCaseItem extends Model
{
    protected $fillable = ['position','serial_number_id','product_id','product_category_id','original_customer_id','sale_document_id','replacement_serial_id','serial_text','eligibility','warranty_name','sold_at','warranty_expires_at','manufacturer_warranty_provider','manufacturer_warranty_until','symptoms','physical_condition','accessories','diagnosis','resolution','resolution_note'];
    protected $casts = ['position'=>'int','sold_at'=>'date','warranty_expires_at'=>'date','manufacturer_warranty_until'=>'date'];

    public function warrantyCase(): BelongsTo { return $this->belongsTo(WarrantyCase::class); }
    public function serialNumber(): BelongsTo { return $this->belongsTo(SerialNumber::class); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function category(): BelongsTo { return $this->belongsTo(ProductCategory::class, 'product_category_id'); }
    public function originalCustomer(): BelongsTo { return $this->belongsTo(Partner::class, 'original_customer_id'); }
    public function saleDocument(): BelongsTo { return $this->belongsTo(InventoryDocument::class, 'sale_document_id'); }
    public function replacementSerial(): BelongsTo { return $this->belongsTo(SerialNumber::class, 'replacement_serial_id'); }
}
