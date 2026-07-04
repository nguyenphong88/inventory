<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class EquipmentUsage extends Model {
    protected $fillable=['product_id','serial_number_id','assigned_to','warehouse_out_id','warehouse_return_id','created_by','borrowed_at','expected_return_at','returned_at','status','note'];
    protected $casts=['borrowed_at'=>'date','expected_return_at'=>'date','returned_at'=>'date'];
    public function product(): BelongsTo{return $this->belongsTo(Product::class);}
    public function serialNumber(): BelongsTo{return $this->belongsTo(SerialNumber::class);}
    public function assignee(): BelongsTo{return $this->belongsTo(User::class,'assigned_to');}
    public function warehouseOut(): BelongsTo{return $this->belongsTo(Warehouse::class,'warehouse_out_id');}
    public function warehouseReturn(): BelongsTo{return $this->belongsTo(Warehouse::class,'warehouse_return_id');}
}
