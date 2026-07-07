<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;
use Throwable;

class MigrateLegacyData extends Command
{
    protected $signature = 'inventory:migrate-legacy {--fresh : Clear target data before migration}';

    protected $description = 'Migrate business data from a Ninico/Botble database into the standalone Inventory schema.';

    private PDO $legacy;

    private array $serials = [];

    private int $adminId = 1;

    public function handle(): int
    {
        $this->legacy = new PDO(
            sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                env('LEGACY_DB_HOST', '127.0.0.1'),
                env('LEGACY_DB_PORT', '3306'),
                env('LEGACY_DB_DATABASE', 'ninico')
            ),
            env('LEGACY_DB_USERNAME', 'root'),
            env('LEGACY_DB_PASSWORD', ''),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );

        try {
            if ($this->option('fresh')) {
                $this->clearTarget();
            }
            DB::transaction(function (): void {
                $this->migrateUsers();
                $this->migrateCatalogs();
                $this->migratePartners();
                $this->migrateProducts();
                $this->migratePrices();
                $this->migrateOpeningStock();
                $this->migrateDocuments('purchase');
                $this->migrateDocuments('sale');
                $this->migrateSerialBatches();
                $this->migrateLogs();
                $this->migrateSettings();
                $this->createDefaultTemplates();
            }, 1);
        } catch (Throwable $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info('Legacy data was migrated and integrity checks completed successfully.');
        $this->table(['Table', 'Rows'], $this->targetCounts());

        return self::SUCCESS;
    }

    private function clearTarget(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        foreach ([
            'document_templates', 'login_logs', 'activity_logs', 'serial_batches', 'stock_movements',
            'serial_numbers', 'document_items', 'documents', 'product_prices', 'partners', 'products',
            'warranties', 'units', 'product_categories', 'users',
        ] as $table) {
            DB::table($table)->truncate();
        }
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    private function migrateUsers(): void
    {
        $employeeIds = array_map('intval', array_column($this->rows('SELECT user_id FROM role_users'), 'user_id'));
        foreach ($this->rows('SELECT * FROM users ORDER BY id') as $row) {
            $isAdmin = (bool) $row['super_user'] || ! in_array((int) $row['id'], $employeeIds, true);
            $isFirstAdmin = $isAdmin && $this->adminId === 1;
            DB::table('users')->insert([
                'id' => $row['id'],
                'name' => trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')) ?: ($row['username'] ?: $row['email']),
                'email' => $row['email'],
                'password' => $row['password'],
                'role' => $isFirstAdmin ? 'super_admin' : ($isAdmin ? 'admin' : 'employee'),
                'active' => true,
                'remember_token' => null,
                'created_at' => $row['created_at'],
                'updated_at' => $row['updated_at'],
            ]);
            if ($isFirstAdmin) {
                $this->adminId = (int) $row['id'];
            }
        }
    }

    private function migrateCatalogs(): void
    {
        foreach ($this->rows('SELECT c.*, COALESCE(t.rate, 0) vat_rate FROM pm_product_categories c LEFT JOIN pm_taxes t ON t.id = c.tax_id ORDER BY c.id') as $row) {
            DB::table('product_categories')->insert([
                'id' => $row['id'], 'name' => $row['name'], 'vat_rate' => $row['vat_rate'],
                'created_at' => $row['created_at'], 'updated_at' => $row['updated_at'],
            ]);
        }
        foreach ($this->rows('SELECT * FROM pm_units ORDER BY id') as $row) {
            DB::table('units')->insert([
                'id' => $row['id'], 'name' => $row['name'],
                'serial_factor' => max(1, (int) $row['conversion_factor']),
                'created_at' => $row['created_at'], 'updated_at' => $row['updated_at'],
            ]);
        }
        foreach ($this->rows('SELECT * FROM pm_warranties ORDER BY id') as $row) {
            $months = match ($row['duration_unit']) {
                'year' => (int) $row['duration_value'] * 12,
                'day' => (int) ceil((int) $row['duration_value'] / 30),
                default => (int) $row['duration_value'],
            };
            DB::table('warranties')->insert([
                'id' => $row['id'], 'name' => $row['name'], 'months' => $months,
                'created_at' => $row['created_at'], 'updated_at' => $row['updated_at'],
            ]);
        }
    }

    private function migratePartners(): void
    {
        foreach ($this->rows('SELECT * FROM pm_customers ORDER BY id') as $row) {
            DB::table('partners')->insert([
                'id' => $row['id'],
                'role' => match ($row['partner_role']) { 'supplier' => 'supplier', 'both' => 'both', default => 'customer' },
                'type' => $row['type'] === 'company' ? 'company' : 'individual',
                'name' => $row['name'], 'phone' => preg_replace('/\D+/', '', (string) $row['phone']),
                'address' => $row['address'], 'tax_code' => $row['tax_code'],
                'representative' => $row['representative_name'],
                'created_at' => $row['created_at'], 'updated_at' => $row['updated_at'],
            ]);
        }
    }

    private function migrateProducts(): void
    {
        foreach ($this->rows('SELECT * FROM pm_products ORDER BY id') as $row) {
            if (! $row['unit_id']) {
                throw new RuntimeException("Product #{$row['id']} does not have a unit.");
            }
            DB::table('products')->insert([
                'id' => $row['id'], 'product_category_id' => $row['category_id'], 'unit_id' => $row['unit_id'],
                'name' => $row['name'], 'sku' => $row['sku'], 'description' => $row['description'],
                'active' => $row['status'] === 'published', 'created_at' => $row['created_at'], 'updated_at' => $row['updated_at'],
            ]);
        }
    }

    private function migratePrices(): void
    {
        foreach ($this->rows('SELECT * FROM pm_product_prices ORDER BY id') as $row) {
            DB::table('product_prices')->insert([
                'id' => $row['id'], 'product_id' => $row['product_id'],
                'type' => $row['type'] === 'buy' ? 'purchase' : ($row['type'] === 'purchase' ? 'purchase' : 'sale'),
                'price' => (int) round((float) $row['price']),
                'effective_at' => ($row['effective_from'] ?: $row['created_at']) . (strlen((string) $row['effective_from']) === 10 ? ' 00:00:00' : ''),
                'created_at' => $row['created_at'], 'updated_at' => $row['updated_at'],
            ]);
        }
    }

    private function migrateOpeningStock(): void
    {
        $products = $this->rows('SELECT p.*, COALESCE(u.conversion_factor, 1) serial_factor FROM pm_products p LEFT JOIN pm_units u ON u.id = p.unit_id ORDER BY p.id');
        foreach ($products as $product) {
            $quantity = (int) round((float) $product['opening_stock']);
            if ($quantity <= 0) {
                continue;
            }
            DB::table('stock_movements')->insert([
                'product_id' => $product['id'], 'document_id' => null, 'user_id' => $this->adminId,
                'type' => 'opening', 'quantity_delta' => $quantity, 'unit_cost' => 0,
                'reference' => 'OPENING-STOCK-' . $product['id'],
                'created_at' => $product['created_at'], 'updated_at' => $product['updated_at'],
            ]);
        }

        foreach ($this->rows('SELECT * FROM pm_serial_batches WHERE filled_inventory = 1 ORDER BY id') as $batch) {
            foreach ($this->serialItems($batch['serial_numbers']) as $serial) {
                $this->insertSerial([
                    'product_id' => $batch['product_id'], 'source_document_item_id' => null,
                    'sale_document_item_id' => null, 'serial' => $serial,
                    'condition' => $this->productOpeningCondition((int) $batch['product_id']),
                    'status' => 'available', 'manufacturer_warranty_provider' => null,
                    'manufacturer_warranty_until' => null, 'received_at' => $batch['created_at'],
                    'sold_at' => null, 'created_at' => $batch['created_at'], 'updated_at' => $batch['updated_at'],
                ]);
            }
        }
    }

    private function migrateDocuments(string $type): void
    {
        $isPurchase = $type === 'purchase';
        $headerTable = $isPurchase ? 'pm_purchases' : 'pm_sales';
        $itemTable = $isPurchase ? 'pm_purchase_items' : 'pm_sale_items';
        $dateColumn = $isPurchase ? 'purchased_at' : 'sold_at';
        $foreignKey = $isPurchase ? 'purchase_id' : 'sale_id';

        foreach ($this->rows("SELECT * FROM {$headerTable} ORDER BY id") as $header) {
            $partnerId = $this->resolvePartnerId($header['customer_id'] ?? null, $type, $header);
            $paymentMethod = $header['payment_status'] === 'debt' ? 'debt' : 'paid';
            $dueDate = $paymentMethod === 'debt' && $header['debt_days']
                ? Carbon::parse($header[$dateColumn])->addDays((int) $header['debt_days'])->toDateString()
                : null;

            DB::table('documents')->insert([
                'id' => $this->documentId($type, (int) $header['id']),
                'partner_id' => $partnerId, 'created_by' => $this->adminId, 'type' => $type,
                'code' => $header['code'] ?: (($isPurchase ? 'MH' : 'BH') . str_pad((string) $header['id'], 6, '0', STR_PAD_LEFT)),
                'document_date' => $header[$dateColumn], 'payment_method' => $paymentMethod,
                'payment_status' => $paymentMethod === 'paid' ? 'paid' : ($dueDate && $dueDate < now()->toDateString() ? 'overdue' : 'unpaid'),
                'due_date' => $dueDate, 'reference' => $header['reference'], 'note' => $header['note'],
                'subtotal' => 0, 'tax_total' => 0, 'grand_total' => 0,
                'created_at' => $header['created_at'], 'updated_at' => $header['updated_at'],
            ]);

            $subtotal = $taxTotal = $grandTotal = 0;
            $items = $this->rows("SELECT * FROM {$itemTable} WHERE {$foreignKey} = ? ORDER BY id", [$header['id']]);
            foreach ($items as $item) {
                $grossUnitPrice = (int) round((float) $item['unit_price']);
                $quantity = (int) $item['quantity'];
                $condition = $item['item_condition'] === 'used' ? 'used' : 'new';
                $vatRate = $condition === 'used' ? 0.0 : (float) $item['tax_rate'];
                $netUnitPrice = $vatRate > 0 ? (int) round($grossUnitPrice / (1 + $vatRate / 100)) : $grossUnitPrice;
                $lineGross = $grossUnitPrice * $quantity;
                $lineNet = $netUnitPrice * $quantity;
                $taxAmount = $lineGross - $lineNet;
                $targetItemId = $this->documentItemId($type, (int) $item['id']);

                DB::table('document_items')->insert([
                    'id' => $targetItemId,
                    'document_id' => $this->documentId($type, (int) $header['id']),
                    'product_id' => $item['product_id'], 'warranty_id' => $item['warranty_id'],
                    'quantity' => $quantity, 'gross_unit_price' => $grossUnitPrice,
                    'net_unit_price' => $netUnitPrice, 'vat_rate' => $vatRate,
                    'tax_amount' => $taxAmount, 'line_total' => $lineGross, 'condition' => $condition,
                    'manufacturer_warranty_provider' => $item['manufacturer_warranty_provider'],
                    'manufacturer_warranty_until' => $item['manufacturer_warranty_until'],
                    'show_manufacturer_warranty' => (bool) $item['show_manufacturer_warranty'],
                    'created_at' => $item['created_at'], 'updated_at' => $item['updated_at'],
                ]);

                $serials = $this->serialItems($item['serial_number']);
                if ($isPurchase) {
                    foreach ($serials as $serial) {
                        $this->insertSerial([
                            'product_id' => $item['product_id'], 'source_document_item_id' => $targetItemId,
                            'sale_document_item_id' => null, 'serial' => $serial, 'condition' => $condition,
                            'status' => 'available',
                            'manufacturer_warranty_provider' => $item['manufacturer_warranty_provider'],
                            'manufacturer_warranty_until' => $item['manufacturer_warranty_until'],
                            'received_at' => $header[$dateColumn], 'sold_at' => null,
                            'created_at' => $item['created_at'], 'updated_at' => $item['updated_at'],
                        ]);
                    }
                } else {
                    foreach ($serials as $serial) {
                        $affected = DB::table('serial_numbers')->where('serial', $serial)->where('product_id', $item['product_id'])->where('status', 'available')->update([
                            'sale_document_item_id' => $targetItemId, 'status' => 'sold',
                            'sold_at' => $header[$dateColumn], 'updated_at' => $item['updated_at'],
                        ]);
                        if ($affected !== 1) {
                            throw new RuntimeException("Serial {$serial} in document {$header['code']} does not exist, belongs to another product, or has already been sold.");
                        }
                    }
                }

                DB::table('stock_movements')->insert([
                    'product_id' => $item['product_id'],
                    'document_id' => $this->documentId($type, (int) $header['id']),
                    'user_id' => $this->adminId, 'type' => $type,
                    'quantity_delta' => $isPurchase ? $quantity : -$quantity,
                    'unit_cost' => $netUnitPrice, 'reference' => $header['code'],
                    'created_at' => $item['created_at'], 'updated_at' => $item['updated_at'],
                ]);
                $subtotal += $lineNet;
                $taxTotal += $taxAmount;
                $grandTotal += $lineGross;
            }

            DB::table('documents')->where('id', $this->documentId($type, (int) $header['id']))->update([
                'subtotal' => $subtotal, 'tax_total' => $taxTotal, 'grand_total' => $grandTotal,
            ]);
        }
    }

    private function migrateSerialBatches(): void
    {
        foreach ($this->rows('SELECT * FROM pm_serial_batches ORDER BY id') as $row) {
            DB::table('serial_batches')->insert([
                'id' => $row['id'], 'product_id' => $row['product_id'],
                'created_by' => $row['created_by'] ?: $this->adminId,
                'label_type' => $row['label_type'] === 'barcode' ? 'barcode' : 'qr',
                'quantity' => $row['quantity'], 'assigned_to_stock' => (bool) $row['filled_inventory'],
                'serials' => json_encode($this->serialItems($row['serial_numbers']), JSON_UNESCAPED_UNICODE),
                'created_at' => $row['created_at'], 'updated_at' => $row['updated_at'],
            ]);
        }
    }

    private function migrateLogs(): void
    {
        foreach ($this->rows('SELECT * FROM pm_activity_logs ORDER BY id') as $row) {
            DB::table('activity_logs')->insert([
                'id' => $row['id'], 'user_id' => $this->existingUserId($row['user_id']),
                'action' => $row['module'] . '.' . $row['action'],
                'subject_type' => $this->mapLegacySubjectType($row['entity_type'] ?: $row['module']),
                'subject_id' => is_numeric($row['entity_id']) ? (int) $row['entity_id'] : null,
                'before' => null,
                'after' => json_encode([
                    'name' => $row['item_name'], 'description' => $row['description'],
                    'legacy_entity_id' => $row['entity_id'], 'legacy_user_name' => $row['user_name'],
                ], JSON_UNESCAPED_UNICODE),
                'ip_address' => $row['ip_address'], 'created_at' => $row['created_at'], 'updated_at' => $row['created_at'],
            ]);
        }
        foreach ($this->rows('SELECT * FROM pm_admin_login_sessions ORDER BY id') as $row) {
            DB::table('login_logs')->insert([
                'id' => $row['id'], 'user_id' => $this->existingUserId($row['user_id']),
                'ip_address' => $row['ip_address'] ?: '0.0.0.0', 'user_agent' => $row['user_agent'],
                'successful' => in_array($row['status'], ['active', 'approved', 'revoked'], true),
                'logged_in_at' => $row['approved_at'] ?: ($row['requested_at'] ?: $row['created_at']),
            ]);
        }
    }

    private function mapLegacySubjectType(string $subjectType): string
    {
        return match (class_basename($subjectType)) {
            'Product' => \App\Models\Product::class,
            'Sale', 'Purchase' => \App\Models\InventoryDocument::class,
            'SerialBatch' => \App\Models\SerialBatch::class,
            'Partner', 'Customer' => \App\Models\Partner::class,
            'ActivityLog' => \App\Services\ActivityLogger::class,
            default => $subjectType,
        };
    }

    private function migrateSettings(): void
    {
        $settings = [
            'vat_enabled' => $this->legacySetting('pm_vat_enabled', '0'),
            'used_new_enabled' => $this->legacySetting('pm_used_new_enabled', '0'),
            'inventory_alert_days' => $this->legacySetting('pm_inventory_alert_days', '30'),
            'inventory_alert_quantity' => $this->legacySetting('pm_inventory_alert_quantity', '5'),
            'store_name' => $this->legacySetting('site_title', 'Inventory Management'),
            'store_logo' => $this->legacySetting('admin_logo', ''),
        ];
        foreach ($settings as $key => $value) {
            DB::table('settings')->updateOrInsert(['key' => $key], [
                'value' => $value, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    private function createDefaultTemplates(): void
    {
        foreach (['purchase' => 'Purchase document', 'sale' => 'Sale document'] as $type => $name) {
            DB::table('document_templates')->insert([
                'name' => 'Default template - ' . $name,
                'document_type' => $type,
                'html' => '<section class="document"><header>{{ store.name }}</header><h1>{{ document.title }}</h1><div>{{ document.code }}</div><table>{{ document.items }}</table><footer>{{ store.footer }}</footer></section>',
                'settings' => json_encode(['paper' => 'A4', 'footer_fixed' => true], JSON_UNESCAPED_UNICODE),
                'is_default' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    private function insertSerial(array $data): void
    {
        $serial = trim((string) $data['serial']);
        if ($serial === '') {
            return;
        }
        if (isset($this->serials[$serial]) || DB::table('serial_numbers')->where('serial', $serial)->exists()) {
            throw new RuntimeException("Duplicate serial across the system: {$serial}.");
        }
        $this->serials[$serial] = true;
        DB::table('serial_numbers')->insert($data);
    }

    private function resolvePartnerId(mixed $legacyId, string $type, array $header): int
    {
        if ($legacyId && DB::table('partners')->where('id', $legacyId)->exists()) {
            return (int) $legacyId;
        }
        $name = trim((string) ($type === 'purchase' ? ($header['supplier_name'] ?? '') : ($header['customer_name'] ?? '')));
        $name = $name ?: 'Unknown partner';
        $existing = DB::table('partners')->where('name', $name)->value('id');
        if ($existing) {
            return (int) $existing;
        }

        return (int) DB::table('partners')->insertGetId([
            'role' => $type === 'purchase' ? 'supplier' : 'customer', 'type' => 'individual',
            'name' => $name, 'phone' => '0000000000', 'address' => 'Not updated',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function productOpeningCondition(int $productId): string
    {
        return $this->scalar('SELECT opening_stock_condition FROM pm_products WHERE id = ?', [$productId]) === 'used' ? 'used' : 'new';
    }

    private function existingUserId(mixed $userId): ?int
    {
        return $userId && DB::table('users')->where('id', $userId)->exists() ? (int) $userId : null;
    }

    private function documentId(string $type, int $legacyId): int
    {
        return $type === 'purchase' ? $legacyId : 1_000_000 + $legacyId;
    }

    private function documentItemId(string $type, int $legacyId): int
    {
        return $type === 'purchase' ? $legacyId : 1_000_000 + $legacyId;
    }

    private function serialItems(mixed $value): array
    {
        if (is_string($value) && str_starts_with(trim($value), '[')) {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                $value = $decoded;
            }
        }
        $parts = is_array($value) ? $value : preg_split('/[\r\n,]+/', (string) $value);

        return array_values(array_filter(array_map(static fn ($serial) => trim((string) $serial), $parts ?: [])));
    }

    private function legacySetting(string $key, string $default): string
    {
        return (string) ($this->scalar('SELECT value FROM settings WHERE `key` = ?', [$key]) ?? $default);
    }

    private function rows(string $sql, array $bindings = []): array
    {
        $statement = $this->legacy->prepare($sql);
        $statement->execute($bindings);

        return $statement->fetchAll();
    }

    private function scalar(string $sql, array $bindings = []): mixed
    {
        $statement = $this->legacy->prepare($sql);
        $statement->execute($bindings);

        return $statement->fetchColumn();
    }

    private function targetCounts(): array
    {
        return collect(['users', 'product_categories', 'units', 'warranties', 'partners', 'products', 'product_prices', 'documents', 'document_items', 'serial_numbers', 'stock_movements', 'serial_batches', 'activity_logs', 'login_logs'])
            ->map(fn (string $table): array => [$table, DB::table($table)->count()])
            ->all();
    }
}
