<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class SerialBatch extends Model {
    protected $fillable=['product_id','created_by','label_type','label_size','quantity','assigned_to_stock','serials'];
    protected $casts=['serials'=>'array','assigned_to_stock'=>'bool','quantity'=>'int'];
    public function product(): BelongsTo{return $this->belongsTo(Product::class);}
    public function creator(): BelongsTo{return $this->belongsTo(User::class,'created_by');}

    public function scopeAssigned($query)
    {
        return $query->where('assigned_to_stock', true);
    }

    public function scopePending($query)
    {
        return $query->where('assigned_to_stock', false);
    }
}
