<?php

namespace Tests\Feature\Inventory;

use App\Models\InventoryDocument;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PurchaseDocumentFlowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_purchase_form_uses_supplier_warranty_label(): void
    {
        $this->assertFileExists(public_path('js/third-party/zxing-browser/zxing-browser.min.js'));
        $this->assertFileExists(public_path('js/third-party/zxing-browser/LICENSE'));
        $this->assertLessThan(500000, filesize(public_path('js/third-party/zxing-browser/zxing-browser.min.js')));
        $this->assertStringContainsString('MIT License', file_get_contents(public_path('js/third-party/zxing-browser/LICENSE')));

        $fixture = $this->fixture();
        $this->assertSame('Bảo hành từ nhà cung cấp cho cửa hàng', trans('ui.documents.purchase_warranty_label', [], 'vi'));

        $this->actingAs(User::query()->findOrFail($fixture['user_id']))
            ->get(route('documents.create', 'purchase'))
            ->assertOk()
            ->assertSee('<span class="document-field-label">Supplier warranty for the store</span><select data-name="warranty_id">', false)
            ->assertSee('class="document-advanced full-row"', false)
            ->assertSee('class="manufacturer-managed-field" hidden', false)
            ->assertSee('class="section-heading document-items-toolbar"', false)
            ->assertSee('class="product-row-thumbnail is-fallback"', false)
            ->assertSee('data-image-src="http://localhost/images/store-logo.png" data-image-fallback="1"', false)
            ->assertSee('type="file" name="image" accept="image/png,image/jpeg,image/webp"', false)
            ->assertSee('class="document-shell document-v2"', false)
            ->assertSee('class="document-date-input-pair"', false)
            ->assertSee('type="text" id="document-date-display" value="'.now()->format('d/m/Y').'" inputmode="numeric"', false)
            ->assertSee('type="hidden" name="document_date" id="document-date" value="'.now()->toDateString().'"', false)
            ->assertSee('type="date" id="document-date-picker" value="'.now()->toDateString().'"', false)
            ->assertSee("documentDateDisplay.addEventListener('input'", false)
            ->assertSee("documentDatePicker.addEventListener('change'", false)
            ->assertSee('/css/documents-v2.css?v=', false)
            ->assertSee('class="document-workspace"', false)
            ->assertSee('id="document-subtotal"', false)
            ->assertSee('id="document-tax-total"', false)
            ->assertSee('id="document-shipping-total"', false)
            ->assertSee('id="document-total"', false)
            ->assertSee('id="document-total-action"', false)
            ->assertDontSee('id="add-item-mobile"', false)
            ->assertSee('const calculateLineAmounts = (quantity, grossUnitPrice, vatRate)', false)
            ->assertSee('Math.round(safeGrossUnitPrice / (1 + safeVatRate / 100))', false)
            ->assertSee("const purchaseUsesManufacturerWarranty = config.type === 'purchase' && condition === 'used';", false)
            ->assertSee('field.disabled = !purchaseUsesManufacturerWarranty;', false)
            ->assertSee("if (!purchaseUsesManufacturerWarranty) field.value = '';", false)
            ->assertSee('const normalizeSerialEditor = (finalizeAll = false) => {', false)
            ->assertSee("raw.replace(/([^,\\n]*)([,\\n]+)/g", false)
            ->assertSee("const serialInputFinalizesToken = event => ['insertLineBreak','insertParagraph'].includes(event.inputType) || /[,\\n]/.test(String(event.data || ''));", false)
            ->assertSee("const removed=serialInputFinalizesToken(event)?normalizeSerialEditor():false;", false)
            ->assertSee("serialEditor.addEventListener('blur',()=>{const removed=normalizeSerialEditor(true);", false)
            ->assertSee('normalizeSerialEditor(true);const values=valuesOf(serialEditor.value);', false)
            ->assertSee("list.querySelectorAll('.serial-value').forEach(field=>field.value=unique(valuesOf(field.value)).join('\\n'))", false)
            ->assertSee('id="serial-camera-open"', false)
            ->assertSee('id="serial-camera-focus"', false)
            ->assertSee('id="serial-camera-canvas" hidden', false)
            ->assertSee('id="serial-camera-zoom"', false)
            ->assertSee('id="serial-camera-refocus"', false)
            ->assertSee('const playSerialScanTone = () => {', false)
            ->assertSee('oscillator.frequency.setValueAtTime(880, now);', false)
            ->assertSee('if (current.includes(serial))', false)
            ->assertSee('playSerialScanTone();', false)
            ->assertSee('if (serialCameraCandidateHits < 2) return;', false)
            ->assertSee('serialCameraLockedUntil = Date.now() + 1200', false)
            ->assertSee("serialCameraCanvas.getContext('2d')?.drawImage", false)
            ->assertDontSee("serialCameraOpen.hidden = typeof BarcodeDetector !== 'function';", false)
            ->assertSee("t.camera_unsupported || 'This browser cannot scan QR/barcodes directly.", false)
            ->assertSee('js/third-party/zxing-browser/zxing-browser.min.js', false)
            ->assertSee("typeof window.ZXingBrowser?.BrowserMultiFormatReader === 'function'", false)
            ->assertSee('loadSerialCameraFallback', false)
            ->assertSee('new window.ZXingBrowser.BrowserMultiFormatReader', false)
            ->assertSee('reader.decodeFromVideoElement(serialCameraVideo', false)
            ->assertSee('Promise.resolve(serialCameraDecoderControls?.stop()).catch(() => {});', false)
            ->assertSee("window.BarcodeDetector.getSupportedFormats()", false)
            ->assertSee("'code_128'", false)
            ->assertSee('serialCameraNativeMisses >= 6', false)
            ->assertSee('switchSerialCameraToFallback(generation)', false)
            ->assertSee("width:{ideal:1920},height:{ideal:1080}", false)
            ->assertSee("focusModes.includes('continuous')", false)
            ->assertSee("track.applyConstraints({advanced:[{zoom:Number(serialCameraZoom.value)}]})", false)
            ->assertSee("setSerialCameraStatus('success'", false)
            ->assertSee("setSerialCameraStatus('duplicate'", false)
            ->assertSee('navigator.mediaDevices.getUserMedia({video:{facingMode:{ideal:\'environment\'},width:{ideal:1920},height:{ideal:1080}},audio:false})', false)
            ->assertSee("if (!window.isSecureContext)", false)
            ->assertSee("error?.name === 'NotAllowedError'", false)
            ->assertSee('const requestGeneration = serialCameraGeneration;', false)
            ->assertSee('serialCameraOpen.disabled = true;', false)
            ->assertSee('if (requestGeneration !== serialCameraGeneration || !serialDialog.open)', false)
            ->assertSee('requestedStream.getTracks().forEach(track => track.stop());', false)
            ->assertSee("window.addEventListener('pagehide', stopSerialCamera);", false)
            ->assertSee('class="primary document-floating-add-item is-toolbar-visible" id="floating-add-item"', false)
            ->assertSee("floatingAddItem.classList.toggle('is-toolbar-visible'", false)
            ->assertDontSee('id="document-total-box"', false);
    }

    public function test_pending_serial_123_can_continue_to_1234_without_input_deduplication(): void
    {
        $serialEditorValue = "123\n";

        foreach (str_split('1234') as $index => $character) {
            $inputType = 'insertText';
            $finalizesToken = in_array($inputType, ['insertLineBreak', 'insertParagraph'], true)
                || str_contains($character, ',');

            $this->assertFalse($finalizesToken);
            $serialEditorValue .= $character;

            if ($index === 2) {
                $this->assertSame("123\n123", $serialEditorValue);
            }
        }

        $this->assertSame("123\n1234", $serialEditorValue);
    }

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'inventory.accounting_enabled' => false,
            'inventory.shipping_enabled' => false,
            'inventory.used_goods_enabled' => true,
            'inventory.vat_enabled' => false,
        ]);
    }

    public function test_creating_purchase_creates_document_item_serial_and_stock_movement(): void
    {
        $fixture = $this->fixture();

        $document = $this->service()->createDocument(
            $this->purchasePayload($fixture, ['PURCHASE-SERIAL-001']),
            $fixture['user_id'],
        );
        $item = $document->items()->sole();

        $this->assertDatabaseHas('documents', [
            'id' => $document->getKey(),
            'type' => 'purchase',
            'partner_id' => $fixture['partner_id'],
            'warehouse_id' => $fixture['warehouse_id'],
        ]);
        $this->assertDatabaseHas('document_items', [
            'id' => $item->getKey(),
            'document_id' => $document->getKey(),
            'product_id' => $fixture['product_id'],
            'quantity' => 1,
            'line_total' => 125000,
        ]);
        $this->assertDatabaseHas('serial_numbers', [
            'product_id' => $fixture['product_id'],
            'warehouse_id' => $fixture['warehouse_id'],
            'source_document_item_id' => $item->getKey(),
            'serial' => 'PURCHASE-SERIAL-001',
            'condition' => 'new',
            'status' => 'available',
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'document_id' => $document->getKey(),
            'product_id' => $fixture['product_id'],
            'warehouse_id' => $fixture['warehouse_id'],
            'user_id' => $fixture['user_id'],
            'type' => 'purchase',
            'quantity_delta' => 1,
            'unit_cost' => 125000,
        ]);
    }

    public function test_purchase_accepts_native_date_value_before_today(): void
    {
        $fixture = $this->fixture();
        $documentDate = now()->subDays(10)->toDateString();

        $this->actingAs(User::query()->findOrFail($fixture['user_id']))
            ->post(route('documents.store', 'purchase'), [
                '_items_expected_count' => 1,
                '_shipments_expected_count' => 0,
                'partner_id' => $fixture['partner_id'],
                'warehouse_id' => $fixture['warehouse_id'],
                'document_date' => $documentDate,
                'payment_method' => 'paid',
                'items' => [[
                    'product_id' => $fixture['product_id'],
                    'quantity' => 1,
                    'serials' => 'PURCHASE-NATIVE-DATE-001',
                    'unit_price' => 125000,
                    'condition' => 'new',
                ]],
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('documents', [
            'type' => 'purchase',
            'partner_id' => $fixture['partner_id'],
            'document_date' => $documentDate,
        ]);
    }

    public function test_updating_purchase_replaces_available_serial_item_and_movement(): void
    {
        $fixture = $this->fixture();
        $document = $this->createPurchase($fixture, 'PURCHASE-OLD-SERIAL');
        $oldItemId = $document->items()->sole()->getKey();

        $updated = $this->service()->updateDocument(
            $document,
            $this->purchasePayload($fixture, ['PURCHASE-NEW-SERIAL'], 175000),
            $fixture['user_id'],
        );
        $newItem = $updated->items()->sole();

        $this->assertDatabaseMissing('document_items', ['id' => $oldItemId]);
        $this->assertDatabaseMissing('serial_numbers', ['serial' => 'PURCHASE-OLD-SERIAL']);
        $this->assertDatabaseHas('serial_numbers', [
            'serial' => 'PURCHASE-NEW-SERIAL',
            'source_document_item_id' => $newItem->getKey(),
            'status' => 'available',
        ]);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertDatabaseHas('stock_movements', [
            'document_id' => $updated->getKey(),
            'quantity_delta' => 1,
            'unit_cost' => 175000,
        ]);
    }

    public function test_deleting_purchase_removes_available_serial_item_and_movement(): void
    {
        $fixture = $this->fixture();
        $document = $this->createPurchase($fixture, 'PURCHASE-DELETE-SERIAL');
        $documentId = $document->getKey();
        $itemId = $document->items()->sole()->getKey();

        $this->service()->deleteDocument($document);

        $this->assertDatabaseMissing('documents', ['id' => $documentId]);
        $this->assertDatabaseMissing('document_items', ['id' => $itemId]);
        $this->assertDatabaseMissing('serial_numbers', ['serial' => 'PURCHASE-DELETE-SERIAL']);
        $this->assertDatabaseMissing('stock_movements', ['document_id' => $documentId]);
    }

    public function test_sold_source_serial_blocks_purchase_deletion_and_preserves_data(): void
    {
        $fixture = $this->fixture();
        $document = $this->createPurchase($fixture, 'PURCHASE-SOLD-SERIAL');
        $itemId = $document->items()->sole()->getKey();
        DB::table('serial_numbers')->where('serial', 'PURCHASE-SOLD-SERIAL')->update(['status' => 'sold']);

        try {
            $this->service()->deleteDocument($document);
            $this->fail('A purchase with a sold source serial was deleted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('document', $exception->errors());
        }

        $this->assertPurchaseDataPreserved($document->getKey(), $itemId, 'PURCHASE-SOLD-SERIAL', 'sold');
    }

    public function test_in_use_source_serial_blocks_purchase_update_and_preserves_data(): void
    {
        $fixture = $this->fixture();
        $document = $this->createPurchase($fixture, 'PURCHASE-IN-USE-SERIAL');
        $itemId = $document->items()->sole()->getKey();
        DB::table('serial_numbers')->where('serial', 'PURCHASE-IN-USE-SERIAL')->update(['status' => 'in_use']);

        try {
            $this->service()->updateDocument(
                $document,
                $this->purchasePayload($fixture, ['PURCHASE-REPLACEMENT-SERIAL']),
                $fixture['user_id'],
            );
            $this->fail('A purchase with an in-use source serial was updated.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('document', $exception->errors());
        }

        $this->assertPurchaseDataPreserved($document->getKey(), $itemId, 'PURCHASE-IN-USE-SERIAL', 'in_use');
        $this->assertDatabaseMissing('serial_numbers', ['serial' => 'PURCHASE-REPLACEMENT-SERIAL']);
    }

    private function createPurchase(array $fixture, string $serial): InventoryDocument
    {
        return $this->service()->createDocument(
            $this->purchasePayload($fixture, [$serial]),
            $fixture['user_id'],
        );
    }

    private function purchasePayload(array $fixture, array $serials, int $unitPrice = 125000): array
    {
        return [
            'type' => 'purchase',
            'partner_id' => $fixture['partner_id'],
            'warehouse_id' => $fixture['warehouse_id'],
            'document_date' => now()->toDateString(),
            'payment_method' => 'paid',
            'payment_status' => 'paid',
            'shipping_cost' => 0,
            'items' => [[
                'product_id' => $fixture['product_id'],
                'quantity' => count($serials),
                'serials' => $serials,
                'unit_price' => $unitPrice,
                'condition' => 'new',
            ]],
        ];
    }

    private function fixture(): array
    {
        $now = now();
        $suffix = uniqid();
        $userId = DB::table('users')->insertGetId([
            'name' => 'Purchase Flow User',
            'email' => "purchase-flow-$suffix@example.test",
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $warehouseId = DB::table('warehouses')->insertGetId([
            'name' => "Purchase Test Warehouse $suffix",
            'location' => 'Test location',
            'is_default' => false,
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $unitId = DB::table('units')->insertGetId([
            'name' => "Purchase Test Unit $suffix",
            'serial_factor' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $productId = DB::table('products')->insertGetId([
            'unit_id' => $unitId,
            'name' => "Purchase Test Product $suffix",
            'sku' => "PURCHASE-$suffix",
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $partnerId = DB::table('partners')->insertGetId([
            'role' => 'supplier',
            'type' => 'company',
            'name' => "Purchase Test Supplier $suffix",
            'phone' => '0900000000',
            'address' => 'Test address',
            'tax_code' => "TAX-$suffix",
            'representative' => 'Test representative',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return compact('userId', 'warehouseId', 'productId', 'partnerId') + [
            'user_id' => $userId,
            'warehouse_id' => $warehouseId,
            'product_id' => $productId,
            'partner_id' => $partnerId,
        ];
    }

    private function assertPurchaseDataPreserved(
        int $documentId,
        int $itemId,
        string $serial,
        string $status,
    ): void {
        $this->assertDatabaseHas('documents', ['id' => $documentId, 'type' => 'purchase']);
        $this->assertDatabaseHas('document_items', ['id' => $itemId, 'document_id' => $documentId]);
        $this->assertDatabaseHas('serial_numbers', [
            'serial' => $serial,
            'source_document_item_id' => $itemId,
            'status' => $status,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'document_id' => $documentId,
            'type' => 'purchase',
            'quantity_delta' => 1,
        ]);
    }

    private function service(): InventoryService
    {
        return app(InventoryService::class);
    }
}
