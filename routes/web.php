<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InventoryReturnController;
use App\Http\Controllers\InventoryReturnListController;
use App\Http\Controllers\LocalePreferenceController;
use App\Http\Controllers\InventoryDispositionController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SerialToolController;
use App\Http\Controllers\SerialMetadataController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\TransactionOptionController;
use App\Http\Controllers\ProductImportController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WarrantyController;
use App\Http\Controllers\ProductPriceController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\SystemController;
use App\Http\Controllers\SystemUpdateController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SessionConflictController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\WarehouseTransferController;
use App\Http\Controllers\WarehouseFulfillmentController;
use App\Http\Controllers\EquipmentUsageController;
use App\Http\Controllers\WarehouseStockOptionController;
use App\Http\Controllers\VatTaxController;
use App\Http\Controllers\FileManagerController;
use App\Http\Controllers\AccountingController;
use App\Http\Controllers\BusinessLookupController;
use App\Http\Controllers\TaxReportController;
use App\Http\Controllers\WarrantyCaseController;
use App\Http\Controllers\SerialReservationController;
use App\Http\Controllers\WarrantyCloudController;
use App\Http\Controllers\UserGuideController;
use App\Http\Controllers\WarrantyTemplateController;
use App\Http\Controllers\ShippingController;
use App\Http\Controllers\InternalChatController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\AssistantController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/login/waiting', [SessionConflictController::class, 'waiting'])->name('session-conflict.waiting');
    Route::get('/login/waiting/status', [SessionConflictController::class, 'status'])->name('session-conflict.status');
});

Route::middleware(['auth','current.session','protect.employee.deletes'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/locale', [LocalePreferenceController::class, 'update'])->name('locale.update');
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('global-search', GlobalSearchController::class)->middleware('throttle:90,1')->name('global-search');
    Route::get('huong-dan-su-dung', UserGuideController::class)->name('guide.index');
    Route::get('assistant/setup', [AssistantController::class, 'setup'])->name('assistant.setup');
    Route::prefix('assistant')->name('assistant.')->middleware('throttle:60,1')->group(function (): void {
        Route::get('intents', [AssistantController::class, 'intents'])->name('intents');
        Route::get('readiness', [AssistantController::class, 'readiness'])->name('readiness');
        Route::post('sessions', [AssistantController::class, 'start'])->name('sessions.start');
        Route::post('sessions/start-context', [AssistantController::class, 'startWithContext'])->name('sessions.start-context');
        Route::get('sessions/{assistantSession}', [AssistantController::class, 'show'])->name('sessions.show');
        Route::patch('sessions/{assistantSession}', [AssistantController::class, 'move'])->name('sessions.move');
        Route::put('sessions/{assistantSession}/context', [AssistantController::class, 'context'])->name('sessions.context');
        Route::delete('sessions/{assistantSession}', [AssistantController::class, 'cancel'])->name('sessions.cancel');
    });
    Route::prefix('internal-chat')->name('chat.')->group(function (): void {
        Route::get('bootstrap', [InternalChatController::class, 'bootstrap'])->name('bootstrap');
        Route::post('conversations', [InternalChatController::class, 'conversation'])->name('conversations');
        Route::get('conversations/{conversation}/messages', [InternalChatController::class, 'messages'])->name('messages');
        Route::post('conversations/{conversation}/messages', [InternalChatController::class, 'send'])->name('send');
        Route::post('conversations/{conversation}/read', [InternalChatController::class, 'read'])->name('read');
    });
    Route::get('session-conflict/pending', [SessionConflictController::class, 'pending'])->name('session-conflict.pending');
    Route::post('session-conflict/{loginRequest}/approve', [SessionConflictController::class, 'approve'])->name('session-conflict.approve');
    Route::post('session-conflict/{loginRequest}/reject', [SessionConflictController::class, 'reject'])->name('session-conflict.reject');
    Route::get('notifications/{notification}', [NotificationController::class, 'open'])->name('notifications.open');
    Route::patch('notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::patch('notifications-read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('notifications/{notification}/dismiss', [NotificationController::class, 'destroy'])->name('notifications.destroy');
    Route::post('notifications-clear', [NotificationController::class, 'clear'])->name('notifications.clear');
    Route::get('products', [ProductController::class, 'index'])->middleware('permission:products,view')->name('products.index');
    Route::get('products/create', [ProductController::class, 'create'])->middleware('permission:products,create')->name('products.create');
    Route::post('products', [ProductController::class, 'store'])->middleware('permission:products,create')->name('products.store');
    Route::get('products/{product}/edit', [ProductController::class, 'edit'])->middleware('permission:products,edit')->name('products.edit');
    Route::put('products/{product}', [ProductController::class, 'update'])->middleware('permission:products,edit')->name('products.update');
    Route::patch('products/{product}', [ProductController::class, 'update'])->middleware('permission:products,edit');
    Route::get('products-opening-stock', [ProductController::class, 'openingStock'])->middleware('permission:products,opening_stock')->name('products.opening-stock');
    Route::post('products-opening-stock', [ProductController::class, 'storeOpeningStock'])->middleware('permission:products,opening_stock')->name('products.opening-stock.store');
    Route::post('products-quick', [ProductController::class, 'quickStore'])->middleware('permission:products,create')->name('products.quick');
    Route::get('products-import', [ProductImportController::class,'index'])->middleware('permission:products,import')->name('products.import');
    Route::post('products-import/preview', [ProductImportController::class,'preview'])->middleware('permission:products,import')->name('products.import.preview');
    Route::post('products-import', [ProductImportController::class,'store'])->middleware('permission:products,import')->name('products.import.store');
    Route::get('products-import/template', [ProductImportController::class,'template'])->middleware('permission:products,import')->name('products.import.template');
    Route::delete('products/{product}', [ProductController::class, 'destroy'])->middleware('permission:products,delete')->name('products.destroy');
    Route::get('master/{entity}', [MasterDataController::class, 'index'])->whereIn('entity', ['categories','units','warranties'])->name('master.index');
    Route::get('master/{entity}/create', [MasterDataController::class, 'create'])->whereIn('entity', ['categories','units','warranties'])->name('master.create');
    Route::post('master/{entity}', [MasterDataController::class, 'store'])->whereIn('entity', ['categories','units','warranties'])->name('master.store');
    Route::get('master/{entity}/{id}/edit', [MasterDataController::class, 'edit'])->whereIn('entity', ['categories','units','warranties'])->name('master.edit');
    Route::put('master/{entity}/{id}', [MasterDataController::class, 'update'])->whereIn('entity', ['categories','units','warranties'])->name('master.update');
    Route::delete('master/{entity}/{id}', [MasterDataController::class, 'destroy'])->whereIn('entity', ['categories','units','warranties'])->name('master.destroy');
    Route::get('vat-taxes', [VatTaxController::class, 'index'])->middleware('permission:product_categories,view')->name('vat-taxes.index');
    Route::get('vat-taxes/create', [VatTaxController::class, 'create'])->middleware('permission:product_categories,create')->name('vat-taxes.create');
    Route::post('vat-taxes', [VatTaxController::class, 'store'])->middleware('permission:product_categories,create')->name('vat-taxes.store');
    Route::get('vat-taxes/{vatTax}/edit', [VatTaxController::class, 'edit'])->middleware('permission:product_categories,edit')->name('vat-taxes.edit');
    Route::put('vat-taxes/{vatTax}', [VatTaxController::class, 'update'])->middleware('permission:product_categories,edit')->name('vat-taxes.update');
    Route::delete('vat-taxes/{vatTax}', [VatTaxController::class, 'destroy'])->middleware('permission:product_categories,delete')->name('vat-taxes.destroy');
    Route::get('partners', [PartnerController::class, 'index'])->middleware('permission:partners,view')->name('partners.index');
    Route::get('partners/create', [PartnerController::class, 'create'])->middleware('permission:partners,create')->name('partners.create');
    Route::post('partners', [PartnerController::class, 'store'])->middleware('permission:partners,create')->name('partners.store');
    Route::get('partners/{partner}/edit', [PartnerController::class, 'edit'])->middleware('permission:partners,edit')->name('partners.edit');
    Route::put('partners/{partner}', [PartnerController::class, 'update'])->middleware('permission:partners,edit')->name('partners.update');
    Route::patch('partners/{partner}', [PartnerController::class, 'update'])->middleware('permission:partners,edit');
    Route::delete('partners/{partner}', [PartnerController::class, 'destroy'])->middleware('permission:partners,delete')->name('partners.destroy');
    Route::post('partners-quick', [PartnerController::class, 'quickStore'])->middleware('permission:partners,create')->name('partners.quick');
    Route::post('partners/business-lookup', BusinessLookupController::class)->middleware(['permission:partners,create', 'throttle:30,1'])->name('partners.business-lookup');
    Route::get('documents/purchase', [DocumentController::class, 'purchaseIndex'])->middleware('permission:purchase,view')->name('documents.purchase.index');
    Route::get('documents/sale', [DocumentController::class, 'saleIndex'])->middleware('permission:sale,view')->name('documents.sale.index');
    Route::get('documents/quotation', [DocumentController::class, 'quotationIndex'])->middleware('permission:quotation,view')->name('documents.quotation.index');
    Route::get('documents/{type}/serial-lookup', [DocumentController::class, 'serialLookup'])->whereIn('type', ['purchase', 'sale', 'quotation'])->name('documents.serial-lookup');
    Route::post('serial-reservations', [SerialReservationController::class, 'reserve'])->middleware('throttle:120,1')->name('serial-reservations.reserve');
    Route::post('serial-reservations/status', [SerialReservationController::class, 'status'])->middleware('throttle:120,1')->name('serial-reservations.status');
    Route::post('serial-reservations/release', [SerialReservationController::class, 'release'])->middleware('throttle:120,1')->name('serial-reservations.release');
    Route::get('documents/{type}/create', [DocumentController::class, 'create'])->whereIn('type', ['purchase', 'sale', 'quotation'])->name('documents.create');
    Route::get('documents/{type}', [DocumentController::class, 'index'])->whereIn('type', ['purchase', 'sale', 'quotation'])->name('documents.index');
    Route::post('documents/{type}', [DocumentController::class, 'store'])->whereIn('type', ['purchase', 'sale', 'quotation'])->name('documents.store');
    Route::get('documents/{type}/{document}/edit', [DocumentController::class, 'edit'])->whereIn('type',['purchase','sale','quotation'])->name('documents.edit');
    Route::put('documents/{type}/{document}', [DocumentController::class, 'update'])->whereIn('type',['purchase','sale','quotation'])->name('documents.update');
    Route::get('documents/{type}/{document}/view', [DocumentController::class, 'show'])->whereIn('type',['purchase','sale','quotation'])->name('documents.show');
    Route::get('documents/{type}/{document}/print', [DocumentController::class, 'print'])->whereIn('type',['purchase','sale','quotation'])->name('documents.print');
    Route::get('documents/{type}/{document}/pdf', [DocumentController::class, 'pdf'])->whereIn('type',['purchase','sale','quotation'])->name('documents.pdf');
    Route::get('inventory-returns', InventoryReturnListController::class)
        ->name('inventory-returns.index');
    Route::get('inventory-returns/{type}/documents/{document}/create', [InventoryReturnController::class, 'create'])
        ->whereIn('type', ['supplier', 'customer'])
        ->name('inventory-returns.create');
    Route::post('inventory-returns/{type}/documents/{document}', [InventoryReturnController::class, 'store'])
        ->whereIn('type', ['supplier', 'customer'])
        ->name('inventory-returns.store');
    Route::get('inventory-returns/{return}', [InventoryReturnController::class, 'show'])
        ->name('inventory-returns.show');
    Route::post('inventory-returns/{return}/post', [InventoryReturnController::class, 'post'])
        ->name('inventory-returns.post');
    Route::post('inventory-returns/{return}/void', [InventoryReturnController::class, 'void'])
        ->name('inventory-returns.void');
    Route::get('inventory', [InventoryController::class, 'index'])->middleware('permission:inventory,view')->name('inventory.index');
    Route::get('inventory-dispositions', [InventoryDispositionController::class, 'index'])->name('inventory.dispositions.index');
    Route::get('inventory-dispositions/terminal/{terminalDisposition}', [InventoryDispositionController::class, 'showTerminal'])->name('inventory.dispositions.terminal.show');
    Route::post('inventory-dispositions/{serialNumber}/inspect', [InventoryDispositionController::class, 'inspect'])->name('inventory.dispositions.inspect');
    Route::post('inventory-dispositions/{serialNumber}/return-to-quarantine', [InventoryDispositionController::class, 'returnToQuarantine'])->name('inventory.dispositions.return-to-quarantine');
    Route::post('inventory-dispositions/{serialNumber}/finalize', [InventoryDispositionController::class, 'finalizeDefective'])->name('inventory.dispositions.finalize');
    Route::get('inventory/serials/{serialNumber}', [InventoryController::class, 'serialShow'])->middleware('permission:inventory,view')->name('inventory.serial.show');
    Route::get('serial-metadata', [SerialMetadataController::class, 'index'])->middleware('permission:inventory,edit')->name('inventory.serial.metadata.index');
    Route::patch('inventory/purchases/{purchase}/serial-metadata', [SerialMetadataController::class, 'bulkUpdate'])->middleware('permission:inventory,edit')->name('inventory.serial.metadata.bulk-update');
    Route::get('inventory/{product}', [InventoryController::class, 'show'])->middleware('permission:inventory,view')->name('inventory.show');
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/{type}/print', [ReportController::class, 'print'])->whereIn('type', ['inventory', 'cashflow', 'warranty'])->name('reports.print');
    Route::get('reports/{type}/pdf', [ReportController::class, 'pdf'])->whereIn('type', ['inventory', 'cashflow', 'warranty'])->name('reports.pdf');
    Route::post('transaction-options/availability', [TransactionOptionController::class, 'availability'])->name('transaction-options.availability');
    Route::get('transaction-options/{product}', [TransactionOptionController::class, 'show'])->name('transaction.options');
    Route::get('serial-tools', [SerialToolController::class, 'index'])->middleware('permission:products,serial_tools')->name('serials.index');
    Route::post('serial-tools', [SerialToolController::class, 'store'])->middleware('permission:products,serial_tools')->name('serials.store');
    Route::post('serial-tools/quick-purchase', [SerialToolController::class, 'quickPurchase'])->middleware('permission:purchase,create')->name('serials.quick-purchase');
    Route::delete('serial-tools/quick-purchase', [SerialToolController::class, 'discardQuickPurchase'])->middleware('permission:purchase,create')->name('serials.quick-purchase.discard');
    Route::get('serial-tools/{batch}/print', [SerialToolController::class, 'print'])->middleware('permission:products,serial_tools')->name('serials.print');
    Route::get('warranty', [WarrantyController::class, 'index'])->middleware('permission:warranty_cases,view')->name('warranty.index');
    Route::get('warranty-management', [WarrantyCaseController::class, 'index'])->middleware('permission:warranty_cases,view')->name('warranty-cases.index');
    Route::get('warranty-management/create', [WarrantyCaseController::class, 'create'])->middleware('permission:warranty_cases,create')->name('warranty-cases.create');
    Route::get('warranty-management/serial', [WarrantyCaseController::class, 'serial'])->middleware('permission:warranty_cases,create')->name('warranty-cases.serial');
    Route::post('warranty-management/quick-product', [WarrantyCaseController::class, 'quickProduct'])->middleware('permission:warranty_cases,create')->name('warranty-cases.quick-product');
    Route::post('warranty-management', [WarrantyCaseController::class, 'store'])->middleware('permission:warranty_cases,create')->name('warranty-cases.store');
    Route::get('warranty-management/{warrantyCase}', [WarrantyCaseController::class, 'show'])->middleware('permission:warranty_cases,view')->name('warranty-cases.show');
    Route::patch('warranty-management/{warrantyCase}', [WarrantyCaseController::class, 'transition'])->middleware('permission:warranty_cases,edit')->name('warranty-cases.transition');
    Route::delete('warranty-management/{warrantyCase}', [WarrantyCaseController::class, 'destroy'])->middleware('permission:warranty_cases,delete')->name('warranty-cases.destroy');
    Route::get('warranty-management/{warrantyCase}/print/{document}', [WarrantyCaseController::class, 'print'])->middleware('permission:warranty_cases,print')->name('warranty-cases.print');
    Route::get('warranty-management/{warrantyCase}/items/{item}/label', [WarrantyCaseController::class, 'label'])->middleware('permission:warranty_cases,print')->name('warranty-cases.label');
    Route::post('warranty-management/{warrantyCase}/items/{item}/manufacturer-serial', [WarrantyCaseController::class, 'manufacturerSerial'])->middleware('permission:warranty_cases,edit')->name('warranty-cases.manufacturer-serial');
    Route::get('warranty-management/{warrantyCase}/pdf/{document}', [WarrantyCaseController::class, 'pdf'])->middleware('permission:warranty_cases,print')->name('warranty-cases.pdf');
    Route::get('prices', [ProductPriceController::class, 'index'])->middleware('permission:prices,view')->name('prices.index');
    Route::post('prices', [ProductPriceController::class, 'store'])->middleware('permission:prices,create')->name('prices.store');
    Route::delete('prices/{price}', [ProductPriceController::class, 'destroy'])->middleware('permission:prices,delete')->name('prices.destroy');
    Route::get('shipping', [ShippingController::class, 'index'])->middleware('permission:shipping,view')->name('shipping.index');
    Route::middleware('permission:shipping,create')->group(function (): void {
        Route::post('shipping', [ShippingController::class, 'store'])->name('shipping.store');
    });
    Route::middleware('permission:shipping,edit')->group(function (): void {
        Route::put('shipping/{shippingMethod}', [ShippingController::class, 'update'])->name('shipping.update');
    });
    Route::middleware('permission:shipping,delete')->group(function (): void {
        Route::delete('shipping/{shippingMethod}', [ShippingController::class, 'destroy'])->name('shipping.destroy');
    });
    Route::get('equipment-usage', [EquipmentUsageController::class, 'index'])->middleware('permission:equipment,view')->name('equipment.index');
    Route::middleware('permission:warehouse,view')->group(function (): void {
        Route::get('warehouses', [WarehouseController::class, 'index'])->name('warehouses.index');
        Route::get('warehouse-transfers', [WarehouseTransferController::class, 'index'])->name('warehouse-transfers.index');
    });
    Route::middleware('permission:warehouse,create')->group(function (): void {
        Route::post('warehouses', [WarehouseController::class, 'store'])->name('warehouses.store');
        Route::post('warehouse-transfers', [WarehouseTransferController::class, 'store'])->name('warehouse-transfers.store');
    });
    Route::middleware('permission:warehouse,edit')->group(function (): void {
        Route::put('warehouses/{warehouse}', [WarehouseController::class, 'update'])->name('warehouses.update');
        Route::post('warehouses/{warehouse}/system-zones', [WarehouseController::class, 'ensureSystemZones'])->name('warehouses.system-zones.ensure');
    });
    Route::middleware('permission:equipment,create')->group(function (): void {
        Route::post('equipment-usage', [EquipmentUsageController::class, 'store'])->name('equipment.store');
    });
    Route::middleware('permission:equipment,edit')->group(function (): void {
        Route::patch('equipment-usage/{equipment}/return', [EquipmentUsageController::class, 'returnItem'])->name('equipment.return');
    });
    Route::get('warehouse-stock-options', WarehouseStockOptionController::class)->middleware('permission:inventory,view')->name('warehouse-stock.options');
    Route::patch('documents/{type}/{document}/payment', [DocumentController::class, 'updatePayment'])->whereIn('type', ['purchase', 'sale'])->name('documents.payment');
    Route::delete('documents/{type}/{document}', [DocumentController::class, 'destroy'])->whereIn('type', ['purchase', 'sale', 'quotation'])->name('documents.destroy');
    Route::middleware('permission:accounting,view')->group(function (): void {
        Route::get('accounting', [AccountingController::class, 'index'])->name('accounting.index');
        Route::get('accounting/tax-reports', [TaxReportController::class, 'index'])->name('tax-reports.index');
    });
    Route::get('accounting/tax-reports/export', [TaxReportController::class, 'export'])->middleware('permission:accounting,export')->name('tax-reports.export');
    Route::middleware('permission:accounting,create')->group(function (): void {
        Route::post('accounting/accounts', [AccountingController::class, 'storeAccount'])->name('accounting.accounts.store');
        Route::post('accounting/transactions', [AccountingController::class, 'storeTransaction'])->name('accounting.transactions.store');
        Route::post('accounting/debts/{document}', [AccountingController::class, 'settle'])->name('accounting.debts.settle');
        Route::post('inventory-returns/{return}/settle-refund', [InventoryReturnController::class, 'settleRefund'])
            ->name('inventory-returns.settle-refund');
    });
    Route::middleware('permission:warehouse,manage')->group(function (): void {
        Route::post('warehouse-fulfillment/{document}/claim', [WarehouseFulfillmentController::class, 'claim'])->name('warehouse-fulfillment.claim');
        Route::post('warehouse-fulfillment/{document}/scan', [WarehouseFulfillmentController::class, 'scan'])->name('warehouse-fulfillment.scan');
        Route::post('warehouse-fulfillment/{document}/items/{item}/serials', [WarehouseFulfillmentController::class, 'syncItemSerials'])->name('warehouse-fulfillment.items.serials.sync');
        Route::delete('warehouse-fulfillment/{document}/serials/{claim}', [WarehouseFulfillmentController::class, 'removeSerial'])->name('warehouse-fulfillment.serials.destroy');
        Route::post('warehouse-fulfillment/{document}/fulfill', [WarehouseFulfillmentController::class, 'fulfill'])->name('warehouse-fulfillment.fulfill');
        Route::post('warehouse-fulfillment/{document}/release', [WarehouseFulfillmentController::class, 'release'])->name('warehouse-fulfillment.release');
    });
    Route::put('accounting/accounts/{account}', [AccountingController::class, 'updateAccount'])->middleware('permission:accounting,edit')->name('accounting.accounts.update');
    Route::delete('accounting/transactions/{transaction}', [AccountingController::class, 'destroyTransaction'])->middleware('permission:accounting,delete')->name('accounting.transactions.destroy');
    Route::middleware('permission:settings,view')->group(function (): void {
        Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::get('settings/warranty-cloud/{provider}/connect', [WarrantyCloudController::class,'connect'])->name('warranty-cloud.connect');
        Route::get('settings/warranty-cloud/{provider}/callback', [WarrantyCloudController::class,'callback'])->name('warranty-cloud.callback');
    });
    Route::middleware('permission:settings,edit')->group(function (): void {
        Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::delete('settings/warranty-cloud/{provider}', [WarrantyCloudController::class,'disconnect'])->name('warranty-cloud.disconnect');
    });
    Route::middleware('permission:logs,view')->group(function (): void {
        Route::get('system/activity-logs', [AuditController::class, 'activity'])->name('audit.activity');
        Route::get('system/login-logs', [AuditController::class, 'logins'])->name('audit.logins');
    });
    Route::delete('system/activity-logs', [AuditController::class, 'clearActivity'])->middleware('permission:logs,delete')->name('audit.activity.clear');
    Route::middleware('permission:updates,view')->group(function (): void {
        Route::get('system/info', [SystemController::class, 'info'])->name('system.info');
        Route::get('system/license', [SystemController::class, 'license'])->name('system.license');
    });
    Route::middleware(['permission:updates,view', 'role:super_admin'])->group(function (): void {
        Route::get('system/updates', [SystemUpdateController::class, 'index'])->name('system.updates');
        Route::get('system/updates/pdf-test', [SystemUpdateController::class, 'pdfTest'])->name('system.updates.pdf-test');
    });
    Route::post('system/reset-data', [SystemController::class, 'resetData'])->middleware('role:super_admin')->name('system.reset-data');
    Route::middleware(['permission:updates,manage', 'role:super_admin'])->group(function (): void {
        Route::post('system/updates/inspect', [SystemUpdateController::class, 'inspect'])->name('system.updates.inspect');
        Route::post('system/updates/apply', [SystemUpdateController::class, 'apply'])->name('system.updates.apply');
    });
    Route::middleware('permission:updates,manage')->group(function (): void {
        Route::post('system/updates/maintenance', [SystemUpdateController::class, 'maintenance'])->name('system.updates.maintenance');
    });
    Route::middleware('permission:templates,view')->group(function (): void {
        Route::get('templates', [TemplateController::class, 'edit'])->name('templates.edit');
        Route::get('warranty-templates', [WarrantyTemplateController::class, 'edit'])->name('warranty-templates.edit');
    });
    Route::middleware('permission:templates,edit')->group(function (): void {
        Route::put('templates', [TemplateController::class, 'update'])->name('templates.update');
        Route::delete('templates/reset', [TemplateController::class, 'reset'])->name('templates.reset');
        Route::put('warranty-templates', [WarrantyTemplateController::class, 'update'])->name('warranty-templates.update');
        Route::delete('warranty-templates/reset', [WarrantyTemplateController::class, 'reset'])->name('warranty-templates.reset');
    });
    Route::middleware('permission:users,view')->group(function (): void {
        Route::get('system/users', [UserController::class, 'index'])->name('users.index');
    });
    Route::middleware('permission:users,create')->group(function (): void {
        Route::get('system/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('system/users', [UserController::class, 'store'])->name('users.store');
    });
    Route::middleware('permission:users,edit')->group(function (): void {
        Route::get('system/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('system/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('system/users/{user}', [UserController::class, 'update']);
    });
    Route::delete('system/users/{user}', [UserController::class, 'destroy'])->middleware('permission:users,delete')->name('users.destroy');
    Route::middleware('permission:files,view')->group(function (): void {
        Route::get('system/files', [FileManagerController::class, 'index'])->name('files.index');
    });
    Route::middleware('permission:files,create')->group(function (): void {
        Route::post('system/files', [FileManagerController::class, 'store'])->name('files.store');
        Route::patch('system/files/{file}/login-background', [FileManagerController::class, 'background'])->name('files.background');
        Route::delete('system/files/login-background', [FileManagerController::class, 'clearBackground'])->name('files.background.clear');
    });
    Route::middleware('permission:files,delete')->group(function (): void {
        Route::delete('system/files/{file}', [FileManagerController::class, 'destroy'])->name('files.destroy');
    });
});
