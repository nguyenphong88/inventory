<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class WarrantyAttachment extends Model {
    protected $fillable=['warranty_case_id','uploaded_by','stage','storage_provider','original_name','path','mime_type','size'];
    protected $casts=['size'=>'int'];
    public function warrantyCase(): BelongsTo{return $this->belongsTo(WarrantyCase::class);}
    public function uploader(): BelongsTo{return $this->belongsTo(User::class,'uploaded_by');}
}
