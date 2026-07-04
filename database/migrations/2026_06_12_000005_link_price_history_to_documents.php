<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void
    {
        DB::table('product_prices')->whereNull('document_item_id')->orderBy('id')->each(function ($price): void {
            $item = DB::table('document_items')->join('documents','documents.id','=','document_items.document_id')
                ->where('document_items.product_id',$price->product_id)->where('documents.type',$price->type)
                ->where('document_items.gross_unit_price',$price->price)
                ->orderByRaw('ABS(TIMESTAMPDIFF(SECOND, document_items.created_at, ?))',[$price->effective_at])->first(['document_items.id']);
            if ($item) DB::table('product_prices')->where('id',$price->id)->update(['document_item_id'=>$item->id]);
        });
    }
    public function down(): void { DB::table('product_prices')->update(['document_item_id'=>null]); }
};
