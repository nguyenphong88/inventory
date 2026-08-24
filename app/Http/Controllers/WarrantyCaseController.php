<?php

namespace App\Http\Controllers;

use App\Models\Partner;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\SerialNumber;
use App\Models\Unit;
use App\Models\WarrantyCase;
use App\Models\WarrantyCaseItem;
use App\Models\ShippingMethod;
use App\Services\WarrantyAttachmentService;
use App\Services\WarrantyCaseService;
use App\Services\PdfRenderer;
use App\Services\ProductImageService;
use App\Services\ShipmentService;
use App\Services\FileSecurity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Illuminate\Support\Facades\File;
use App\Services\ActivityLogger;
use App\Services\Barcode39;
use App\Services\SerialIdentityService;
use App\Support\Pagination;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Throwable;

class WarrantyCaseController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureEnabled();
        $query=WarrantyCase::query()->with(['product','items.product','customer','assignee']);
        if($term=trim((string)$request->query('q')))$query->where(fn($q)=>$q->where('code','like',"%{$term}%")->orWhere('serial_text','like',"%{$term}%")->orWhereHas('items',fn($items)=>$items->where('serial_text','like',"%{$term}%")->orWhereHas('product',fn($products)=>$products->where('name','like',"%{$term}%")))->orWhere('customer_name','like',"%{$term}%")->orWhere('customer_phone','like',"%{$term}%"));
        if($request->filled('status'))$query->where('status',$request->query('status'));
        return view('warranty-cases.index',['cases'=>$query->latest('received_date')->paginate(Pagination::perPage($request))->withQueryString(),'statuses'=>$this->statuses()]);
    }
    public function create(): View{$this->ensureEnabled();return view('warranty-cases.form',$this->formData());}
    public function serial(Request $request,WarrantyCaseService $service): JsonResponse{$this->ensureEnabled();$data=$request->validate(['serial'=>['required','string','max:255'],'category_id'=>['required','exists:product_categories,id'],'product_id'=>['nullable','exists:products,id']]);return response()->json($service->serialInfo($data['serial'],(int)$data['category_id'],isset($data['product_id'])?(int)$data['product_id']:null));}
    public function quickProduct(Request $request, ProductImageService $productImages): JsonResponse
    {
        $this->ensureEnabled();
        $data=$request->validate(
            [
                'name'=>['required','string','max:255','unique:products,name'],
                'product_category_id'=>['required','exists:product_categories,id'],
                'unit_id'=>['required','exists:units,id'],
                'sku'=>['nullable','string','max:100','unique:products,sku'],
                'description'=>['nullable','string'],
                'serial_text'=>['required','string','max:255'],
                'eligibility'=>['required','in:eligible,expired,not_sold_here,user_damage,pending_inspection'],
                'service_type'=>['required','in:warranty,repair_service'],
                'image'=>$productImages->rules(),
            ],
            $productImages->messages()
        );
        $serialExists=SerialNumber::query()->where('serial',$data['serial_text'])->exists();
        $externalContext=$data['eligibility']==='not_sold_here'||$data['service_type']==='repair_service';
        if($serialExists||!$externalContext){
            throw ValidationException::withMessages([
                'context'=>'Chỉ được thêm nhanh sản phẩm cho serial ngoài hệ thống trong hồ sơ sửa dịch vụ.',
            ]);
        }
        unset($data['image'],$data['serial_text'],$data['eligibility'],$data['service_type']);
        $data['sku']=trim((string)($data['sku']??''));
        if($data['sku']===''){
            for($attempt=0;$attempt<20;$attempt++){
                $candidate='SP-'.now()->format('Ymd').'-'.random_int(1000,9999);
                if(!Product::query()->where('sku',$candidate)->exists()){
                    $data['sku']=$candidate;
                    break;
                }
            }
            if($data['sku']===''){
                throw ValidationException::withMessages(['sku'=>'Không thể tạo SKU duy nhất. Vui lòng thử lại.']);
            }
        }
        $imagePath=$productImages->store($request);
        if ($imagePath !== null) $data['image_path']=$imagePath;
        try {
            $product=Product::query()->create($data);
        } catch (Throwable $exception) {
            $productImages->deleteIfUnused($imagePath);
            if (! $exception instanceof QueryException) throw $exception;
            throw ValidationException::withMessages(['name'=>__('ui.products.save_failed')]);
        }
        return response()->json(['id'=>$product->id,'name'=>$product->name,'sku'=>$product->sku,'category_id'=>$product->product_category_id,'unit_id'=>$product->unit_id,...$productImages->responseData($product)],201);
    }
    public function store(Request $request,WarrantyCaseService $service,WarrantyAttachmentService $attachments): RedirectResponse
    {
        $this->ensureEnabled();
        if (! is_array($request->input('items')) && $request->filled('serial_text')) {
            $request->merge(['items'=>[collect($request->only(['serial_text','product_category_id','product_id','eligibility','symptoms','physical_condition','accessories']))->all()]]);
        }
        $request->validate([
            '_serial_reservation_token'=>['nullable','string','min:16','max:64','regex:/^[A-Za-z0-9_-]+$/'],
            'items'=>['required','array','min:1','max:50'],
            'items.*.serial_text'=>['nullable','string','max:255'],
            'items.*.product_category_id'=>['required','exists:product_categories,id'],
            'items.*.product_id'=>['nullable','exists:products,id'],
            'items.*.eligibility'=>['required','in:eligible,expired,not_sold_here,user_damage,pending_inspection'],
            'items.*.symptoms'=>['required','string'],
            'items.*.physical_condition'=>['nullable','string'],
            'items.*.accessories'=>['nullable','string'],
        ]);
        $request->merge([
            'serial_text'=>$request->input('items.0.serial_text'),
            'product_category_id'=>$request->input('items.0.product_category_id'),
            'product_id'=>$request->input('items.0.product_id'),
            'eligibility'=>$request->input('items.0.eligibility'),
            'symptoms'=>$request->input('items.0.symptoms'),
            'physical_condition'=>$request->input('items.0.physical_condition'),
            'accessories'=>$request->input('items.0.accessories'),
        ]);
        $data=$request->validate($this->intakeRules());
        $data['_serial_reservation_token']=$request->input('_serial_reservation_token');
        $data['items']=$request->input('items');
        $this->validateAttachments($request);
        if(!config('inventory.shipping_enabled')){
            $data['shipping_method']=null;$data['shipping_cost']=0;$data['shipments']=[];
        }else{
            $data['shipments']=app(ShipmentService::class)->normalize($data['shipments']??[]);
            $data['shipping_method']=collect($data['shipments'])->pluck('method_name')->filter()->join(', ')?:null;
            $data['shipping_cost']=app(ShipmentService::class)->chargeTotal($data['shipments']);
        }
        $case=$service->create($data,(int)$request->user()->id);
        app(ShipmentService::class)->replaceForWarranty($case,$data['shipments']??[]);
        $attachments->save($request,$case,'intake');
        return redirect()->route('warranty-cases.show',$case)->with('success', __('ui.warranty_cases.created', ['code' => $case->code]));
    }
    public function show(WarrantyCase $warrantyCase,?WarrantyCaseService $service=null): View{$this->ensureEnabled();$service??=app(WarrantyCaseService::class);$warrantyCase->load(['product.category.parent','items.product.category.parent','items.category.parent','items.serialNumber.customerAsset','items.originalCustomer','items.saleDocument','items.replacementSerial','customer','originalCustomer','saleDocument','creator','assignee','externalPartner','replacementSerial','shipments.method','shipments.staff','events.user','attachments.uploader']);return view('warranty-cases.show',['case'=>$warrantyCase,'statuses'=>$this->statuses(),'nextStatuses'=>$service->transitionsFor($warrantyCase),'suppliers'=>Partner::query()->whereIn('role',['supplier','both'])->orderBy('name')->get(),'users'=>$service->assignees(),'expectedReturnDate'=>$service->expectedReturnDate($warrantyCase->received_date?->toDateString(),$warrantyCase->expected_return_days)??$warrantyCase->expected_return_date?->toDateString(),'replacementSerialsByProduct'=>\App\Models\SerialNumber::query()->with('warehouse')->whereIn('product_id',$warrantyCase->items->pluck('product_id')->push($warrantyCase->product_id)->unique())->where('status','available')->orderBy('serial')->get()->groupBy('product_id')]);}
    public function manufacturerSerial(Request $request, WarrantyCase $warrantyCase, WarrantyCaseItem $item, SerialIdentityService $identities): RedirectResponse
    {
        $this->ensureEnabled();
        abort_unless($item->warranty_case_id === $warrantyCase->id && $item->serialNumber?->ownership === 'customer_asset', 404);
        $data = $request->validate(['manufacturer_serial' => ['required', 'string', 'max:255']]);
        $identities->attachManufacturerSerial($item->serialNumber, $data['manufacturer_serial']);
        return back()->with('success', 'Đã bổ sung serial hãng; mã quản lý nội bộ được giữ nguyên.');
    }
    public function label(WarrantyCase $warrantyCase, WarrantyCaseItem $item, Barcode39 $barcode): View
    {
        $this->ensureEnabled();
        abort_unless($item->warranty_case_id === $warrantyCase->id && $item->serialNumber, 404);
        $serial = $item->serialNumber->serial;
        $qr = (new Writer(new ImageRenderer(new RendererStyle(256, 4), new SvgImageBackEnd())))->writeString($serial);
        return view('warranty-cases.label', ['case' => $warrantyCase, 'item' => $item->load('product'), 'identity' => $item->serialNumber, 'qr' => $qr, 'barcode' => $barcode->svg($serial, 40)]);
    }
    public function transition(Request $request,WarrantyCase $warrantyCase,WarrantyCaseService $service,WarrantyAttachmentService $attachments): RedirectResponse
    {
        $this->ensureEnabled();
        $itemData=$request->validate(['item_updates'=>['nullable','array'],'item_updates.*.diagnosis'=>['nullable','string'],'item_updates.*.resolution'=>['nullable','in:repaired,replaced,returned_unchanged,refunded,service_completed'],'item_updates.*.resolution_note'=>['nullable','string'],'item_replacements'=>['nullable','array'],'item_replacements.*'=>['nullable','distinct','exists:serial_numbers,id']]);
        $data=$request->validate(['status'=>['required','string','max:40'],'action'=>['nullable','string','max:60'],'note'=>['nullable','string'],'assigned_to'=>['nullable','exists:users,id'],'external_partner_id'=>['nullable','exists:partners,id'],'provider_outcome'=>['nullable','in:repaired,replaced,refunded,rejected,returned_unchanged'],'provider_compensation_amount'=>['nullable','integer','min:0'],'provider_note'=>['nullable','string'],'diagnosis'=>['nullable','string'],'denial_reason'=>['nullable','string'],'resolution'=>['nullable','in:repaired,replaced,returned_unchanged,refunded,service_completed'],'resolution_note'=>['nullable','string'],'expected_return_date'=>['nullable','date'],'service_estimate'=>['nullable','integer','min:0'],'service_cost'=>['nullable','integer','min:0'],'refund_amount'=>['nullable','integer','min:0'],'replacement_serial_id'=>['nullable','exists:serial_numbers,id'],'external_provider'=>['nullable','in:dropbox,box,external'],'external_url'=>['nullable','url','max:1000'],'external_label'=>['nullable','string','max:255']]);
        $data=array_merge($data,$itemData);
        $this->validateAttachments($request);$service->transition($warrantyCase,$data,(int)$request->user()->id);$attachments->save($request,$warrantyCase,$data['status']);
        return redirect()->route('warranty-cases.show', $warrantyCase)->with('success', __('ui.warranty_cases.updated'));
    }
    public function destroy(WarrantyCase $warrantyCase): RedirectResponse
    {
        $this->ensureEnabled();
        if($warrantyCase->replacement_serial_id||$warrantyCase->items()->whereNotNull('replacement_serial_id')->exists()||$warrantyCase->completed_at)return back()->withErrors(['delete'=>__('ui.warranty_cases.cannot_delete_completed')]);
        $warrantyCase->load('attachments');$before=$warrantyCase->toArray()+['event_count'=>$warrantyCase->events()->count(),'attachment_count'=>$warrantyCase->attachments->count()];
        foreach($warrantyCase->attachments->where('storage_provider','local') as $attachment)if($attachment->path)File::delete(public_path($attachment->path));
        $warrantyCase->delete();ActivityLogger::record('warranty_case.deleted','warranty_case',$before,null);
        return redirect()->route('warranty-cases.index')->with('success', __('ui.warranty_cases.deleted'));
    }
    public function print(WarrantyCase $warrantyCase,string $document): View
    {
        $this->ensureEnabled();
        abort_unless(in_array($document,['intake','return','rejection'],true),404);
        return view('warranty-cases.print',$this->printPayload($warrantyCase,$document,true));
    }
    public function pdf(WarrantyCase $warrantyCase,string $document,PdfRenderer $pdf)
    {
        $this->ensureEnabled();
        abort_unless(in_array($document,['intake','return','rejection'],true),404);
        try{$html=view('warranty-cases.print',$this->printPayload($warrantyCase,$document,false))->render();return $pdf->inline($html, strtolower($warrantyCase->code).'-'.$document.'.pdf');}
        catch(\Throwable $e){report($e);return response(__('ui.warranty_cases.pdf_failed'),503,['Content-Type'=>'text/plain; charset=UTF-8']);}
    }
    private function printPayload(WarrantyCase $warrantyCase,string $document,bool $autoPrint): array
    {
        $settings=\Illuminate\Support\Facades\DB::table('settings')->pluck('value','key');
        $logoPath=public_path($settings['store_logo']??'images/store-logo.png');
        $extension=strtolower(pathinfo($logoPath,PATHINFO_EXTENSION));
        $logoDataUri=is_file($logoPath)?'data:image/'.($extension==='jpg'?'jpeg':$extension).';base64,'.base64_encode((string)file_get_contents($logoPath)):null;
        return ['case'=>$warrantyCase->load(['product.category.parent','items.product.category.parent','items.category.parent','items.serialNumber','items.originalCustomer','items.saleDocument','items.replacementSerial','customer','originalCustomer','saleDocument','creator','shipments.method','shipments.staff','events.user']),'document'=>$document,'settings'=>$settings,'logoDataUri'=>$logoDataUri,'autoPrint'=>$autoPrint];
    }
    private function intakeRules(): array{return ['serial_text'=>['nullable','string','max:255'],'product_category_id'=>['required','exists:product_categories,id'],'product_id'=>['nullable','exists:products,id'],'customer_id'=>['nullable','exists:partners,id'],'customer_name'=>['required','string','max:255'],'customer_phone'=>['required','regex:/^(0\d{9}|84\d{9})$/'],'service_type'=>['required','in:warranty,repair_service'],'eligibility'=>['required','in:eligible,expired,not_sold_here,user_damage,pending_inspection'],'received_date'=>['required','date'],'expected_return_days'=>['nullable','integer','min:1','max:365'],'expected_return_date'=>['nullable','date'],'symptoms'=>['required','string'],'physical_condition'=>['nullable','string'],'accessories'=>['nullable','string'],'shipments'=>['nullable','array'],'shipments.*.shipping_method_id'=>['nullable','exists:shipping_methods,id'],'shipments.*.staff_id'=>['nullable','exists:users,id'],'shipments.*.stage'=>['nullable','in:incoming,outgoing,provider_out,provider_in'],'shipments.*.direction'=>['nullable','in:incoming,outgoing'],'shipments.*.method_name'=>['nullable','string','max:120'],'shipments.*.carrier_name'=>['nullable','string','max:120'],'shipments.*.tracking_code'=>['nullable','string','max:120'],'shipments.*.contact_name'=>['nullable','string','max:120'],'shipments.*.contact_phone'=>['nullable','string','max:30'],'shipments.*.cost'=>['nullable','integer','min:0'],'shipments.*.charge_amount'=>['nullable','integer','min:0'],'shipments.*.payer'=>['nullable','in:store,partner,customer,supplier,provider'],'shipments.*.status'=>['nullable','in:pending,shipping,received,cancelled,lost'],'shipments.*.show_on_print'=>['nullable','boolean'],'shipments.*.note'=>['nullable','string'],'service_estimate'=>['nullable','integer','min:0'],'assigned_to'=>['nullable','exists:users,id'],'external_provider'=>['nullable','in:dropbox,box,external'],'external_url'=>['nullable','url','max:1000'],'external_label'=>['nullable','string','max:255']];}
    private function validateAttachments(Request $request): void
    {
        $request->validate(['attachments'=>['nullable','array','max:10'],'attachments.*'=>['file','mimes:jpg,jpeg,png,webp,gif,mp4,mov,webm,pdf','max:51200']]);
        foreach ($request->file('attachments', []) as $file) {
            app(FileSecurity::class)->warrantyAttachment($file, 'attachments');
        }
    }
    private function formData(): array
    {
        $categories = ProductCategory::treeOptions();
        $categoryDescendants = ProductCategory::descendantMap($categories);

        return ['products'=>Product::query()->with('category.parent')->orderBy('name')->get(),'categories'=>$categories,'categoryDescendants'=>$categoryDescendants,'units'=>Unit::query()->orderBy('name')->get(),'customers'=>Partner::query()->whereIn('role',['customer','both'])->orderBy('name')->get(),'users'=>app(WarrantyCaseService::class)->assignees(),'shippingMethods'=>config('inventory.shipping_enabled')?ShippingMethod::query()->where('active',true)->orderBy('name')->get():collect()];
    }
    private function statuses(): array{return ['received'=>__('ui.warranty_cases.status_received'),'inspecting'=>__('ui.warranty_cases.status_inspecting'),'sent_provider'=>__('ui.warranty_cases.status_sent_provider'),'provider_rejected'=>__('ui.warranty_cases.status_provider_rejected'),'repairing'=>__('ui.warranty_cases.status_repairing'),'awaiting_replacement'=>__('ui.warranty_cases.status_awaiting_replacement'),'ready_return'=>__('ui.warranty_cases.status_ready_return'),'rejected'=>__('ui.warranty_cases.status_rejected'),'returned'=>__('ui.warranty_cases.status_returned'),'refunded'=>__('ui.warranty_cases.status_refunded')];}
    private function ensureEnabled(): void{abort_unless(config('inventory.warranty_management_enabled'),404);}
}
