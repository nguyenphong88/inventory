<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WarrantyCase extends Model
{
    protected $fillable = ['code','serial_number_id','product_id','customer_id','original_customer_id','sale_document_id','created_by','assigned_to','external_partner_id','provider_outcome','provider_compensation_amount','provider_note','replacement_serial_id','service_type','eligibility','status','resolution','customer_name','customer_phone','serial_text','received_date','warranty_expires_at','expected_return_date','expected_return_days','completed_at','symptoms','physical_condition','accessories','shipping_method','shipping_cost','diagnosis','denial_reason','resolution_note','service_estimate','service_cost','refund_amount'];
    protected $casts = ['received_date'=>'date','warranty_expires_at'=>'date','expected_return_date'=>'date','expected_return_days'=>'int','completed_at'=>'datetime','shipping_cost'=>'int','service_estimate'=>'int','service_cost'=>'int','refund_amount'=>'int','provider_compensation_amount'=>'int'];
    public function serialNumber(): BelongsTo { return $this->belongsTo(SerialNumber::class); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function customer(): BelongsTo { return $this->belongsTo(Partner::class, 'customer_id'); }
    public function originalCustomer(): BelongsTo { return $this->belongsTo(Partner::class, 'original_customer_id'); }
    public function saleDocument(): BelongsTo { return $this->belongsTo(InventoryDocument::class, 'sale_document_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function assignee(): BelongsTo { return $this->belongsTo(User::class, 'assigned_to'); }
    public function externalPartner(): BelongsTo { return $this->belongsTo(Partner::class, 'external_partner_id'); }
    public function replacementSerial(): BelongsTo { return $this->belongsTo(SerialNumber::class, 'replacement_serial_id'); }
    public function events(): HasMany { return $this->hasMany(WarrantyCaseEvent::class); }
    public function attachments(): HasMany { return $this->hasMany(WarrantyAttachment::class); }
    public function shipments(): HasMany { return $this->hasMany(Shipment::class); }
    public function items(): HasMany { return $this->hasMany(WarrantyCaseItem::class)->orderBy('position'); }
}
