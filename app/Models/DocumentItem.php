<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;
class DocumentItem extends Model
{
    protected $fillable = ['document_id', 'product_id', 'warranty_id', 'quantity', 'gross_unit_price', 'net_unit_price', 'vat_tax_id', 'vat_name', 'vat_rate', 'tax_amount', 'line_total', 'condition', 'manufacturer_warranty_provider', 'manufacturer_warranty_until', 'show_manufacturer_warranty'];
    protected $casts = ['manufacturer_warranty_until' => 'date', 'show_manufacturer_warranty' => 'bool'];
    public function document(): BelongsTo { return $this->belongsTo(InventoryDocument::class, 'document_id'); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function warranty(): BelongsTo { return $this->belongsTo(Warranty::class); }
    public function vatTax(): BelongsTo { return $this->belongsTo(VatTax::class); }
    public function sourceSerials(): HasMany { return $this->hasMany(SerialNumber::class,'source_document_item_id'); }
    public function soldSerials(): HasMany { return $this->hasMany(SerialNumber::class,'sale_document_item_id'); }
    public function fulfillmentSerials(): HasMany
    {
        return $this->hasMany(WarehouseFulfillmentSerial::class, 'document_item_id')
            ->whereNotNull('active_serial_number_id');
    }
}
