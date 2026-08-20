<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class StockMovement extends Model {
    protected $fillable=['product_id','warehouse_id','document_id','inventory_return_item_id','serial_state_transition_id','reversal_of_stock_movement_id','user_id','type','condition','quantity_delta','unit_cost','reference'];
    protected $casts=['quantity_delta'=>'int','unit_cost'=>'int'];
    public function document(): BelongsTo { return $this->belongsTo(InventoryDocument::class); }
    public function inventoryReturnItem(): BelongsTo { return $this->belongsTo(InventoryReturnItem::class); }
    public function serialStateTransition(): BelongsTo { return $this->belongsTo(SerialStateTransition::class); }
    public function reversedMovement(): BelongsTo { return $this->belongsTo(self::class, 'reversal_of_stock_movement_id'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
}
