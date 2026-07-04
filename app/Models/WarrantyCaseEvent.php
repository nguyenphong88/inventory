<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class WarrantyCaseEvent extends Model {
    protected $fillable=['warranty_case_id','user_id','from_status','to_status','action','note','metadata'];
    protected $casts=['metadata'=>'array'];
    public function warrantyCase(): BelongsTo{return $this->belongsTo(WarrantyCase::class);}
    public function user(): BelongsTo{return $this->belongsTo(User::class);}
}
