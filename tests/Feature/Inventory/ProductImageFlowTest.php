<?php

namespace Tests\Feature\Inventory;

use App\Http\Middleware\EnsureCurrentSession;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductImageFlowTest extends TestCase
{
    use DatabaseTransactions;

    private array $filesToClean = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(EnsureCurrentSession::class);
        app()->setLocale('vi');
        config(['inventory.warranty_management_enabled' => true]);
    }

    protected function tearDown(): void
    {
        foreach ($this->filesToClean as $path) {
            File::delete(public_path($path));
        }
        parent::tearDown();
    }

    public function test_product_image_is_optional_and_falls_back_to_store_logo(): void
    {
        $fixture = $this->fixture();
        $product = $this->product($fixture);

        $this->actingAs($fixture['user'])
            ->get(route('products.index', ['q' => $product->sku]))
            ->assertOk()
            ->assertSee(asset(config('inventory.store_logo', 'images/store-logo.png')), false)
            ->assertSee('opacity:0.5', false);
    }

    public function test_product_category_filter_keeps_search_and_per_page_and_includes_descendants(): void
    {
        $fixture = $this->fixture();
        $term = 'FILTER-'.uniqid();
        $childCategoryId = DB::table('product_categories')->insertGetId([
            'name' => 'Nhóm con '.$term,
            'parent_id' => $fixture['category_id'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $otherCategoryId = DB::table('product_categories')->insertGetId([
            'name' => 'Nhóm khác '.$term,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $matching = $this->product($fixture, [
            'name' => 'Sản phẩm đúng '.$term,
            'product_category_id' => $childCategoryId,
        ]);
        $excluded = $this->product($fixture, [
            'name' => 'Sản phẩm sai '.$term,
            'product_category_id' => $otherCategoryId,
        ]);

        $response = $this->actingAs($fixture['user'])->get(route('products.index', [
            'category' => $fixture['category_id'],
            'q' => $term,
            'per_page' => 50,
        ]));

        $response->assertOk()
            ->assertSee($matching->name)
            ->assertSee('name="category" value="'.$fixture['category_id'].'"', false)
            ->assertSee('name="per_page" value="50"', false);
        $response->assertViewHas('products', fn ($products): bool =>
            $products->getCollection()->pluck('id')->contains($matching->id)
            && ! $products->getCollection()->pluck('id')->contains($excluded->id)
        );
    }

    public function test_create_accepts_a_verified_raster_product_image(): void
    {
        $fixture = $this->fixture();
        $name = 'Sản phẩm có ảnh '.uniqid();

        $this->actingAs($fixture['user'])
            ->post(route('products.store'), [
                'name' => $name,
                'sku' => 'IMG-'.uniqid(),
                'product_category_id' => $fixture['category_id'],
                'unit_id' => $fixture['unit_id'],
                'image' => UploadedFile::fake()->image('san-pham.png', 320, 240),
            ])
            ->assertSessionDoesntHaveErrors();

        $path = (string) Product::query()->where('name', $name)->value('image_path');
        $this->filesToClean[] = $path;
        $this->assertMatchesRegularExpression('#^uploads/products/product-[a-f0-9-]+\.png$#', $path);
        $this->assertFileExists(public_path($path));
    }

    public function test_quick_create_accepts_an_optional_product_image(): void
    {
        $fixture = $this->fixture();
        $name = 'Sản phẩm nhanh có ảnh '.uniqid();

        $response = $this->actingAs($fixture['user'])
            ->post(route('products.quick'), [
                'name' => $name,
                'sku' => 'QIMG-'.uniqid(),
                'product_category_id' => $fixture['category_id'],
                'unit_id' => $fixture['unit_id'],
                'image' => UploadedFile::fake()->image('quick.webp', 200, 200),
            ], ['Accept' => 'application/json'])
            ->assertCreated();

        $path = (string) Product::query()->where('name', $name)->value('image_path');
        $this->filesToClean[] = $path;
        $this->assertFileExists(public_path($path));
        $response
            ->assertJsonPath('image_path', $path)
            ->assertJsonPath('image_url', asset($path))
            ->assertJsonPath('uses_default_image', false)
            ->assertJsonPath('image_fallback', false);
    }

    public function test_document_quick_create_rejects_a_dangerous_product_image_and_returns_fallback_data_without_one(): void
    {
        $fixture = $this->fixture();

        $this->actingAs($fixture['user'])
            ->post(route('products.quick'), [
                'name' => 'Quick nguy hiểm '.uniqid(),
                'sku' => 'QBAD-'.uniqid(),
                'product_category_id' => $fixture['category_id'],
                'unit_id' => $fixture['unit_id'],
                'image' => UploadedFile::fake()->image('payload.php.png', 32, 32),
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image');

        $response = $this->actingAs($fixture['user'])
            ->post(route('products.quick'), [
                'name' => 'Quick logo mặc định '.uniqid(),
                'sku' => 'QDEFAULT-'.uniqid(),
                'product_category_id' => $fixture['category_id'],
                'unit_id' => $fixture['unit_id'],
            ], ['Accept' => 'application/json'])
            ->assertCreated();

        $response
            ->assertJsonPath('image_path', null)
            ->assertJsonPath('image_url', asset(config('inventory.store_logo', 'images/store-logo.png')))
            ->assertJsonPath('uses_default_image', true)
            ->assertJsonPath('image_fallback', true);
    }

    public function test_warranty_quick_create_uses_the_same_secure_image_contract(): void
    {
        $fixture = $this->fixture();
        $name = 'Bảo hành quick có ảnh '.uniqid();
        $response = $this->actingAs($fixture['user'])
            ->post(route('warranty-cases.quick-product'), [
                'name' => $name,
                'product_category_id' => $fixture['category_id'],
                'unit_id' => $fixture['unit_id'],
                'description' => 'Tạo nhanh trong phiếu bảo hành.',
                'serial_text' => 'EXTERNAL-IMAGE-'.uniqid(),
                'eligibility' => 'not_sold_here',
                'service_type' => 'repair_service',
                'image' => UploadedFile::fake()->image('bao-hanh.jpg', 300, 220),
            ], ['Accept' => 'application/json'])
            ->assertCreated();

        $product = Product::query()->where('name', $name)->firstOrFail();
        $this->filesToClean[] = $product->image_path;
        $this->assertFileExists(public_path($product->image_path));
        $response
            ->assertJsonPath('image_path', $product->image_path)
            ->assertJsonPath('image_url', asset($product->image_path))
            ->assertJsonPath('uses_default_image', false)
            ->assertJsonPath('image_fallback', false);

        $this->actingAs($fixture['user'])
            ->post(route('warranty-cases.quick-product'), [
                'name' => 'Bảo hành quick ảnh giả '.uniqid(),
                'product_category_id' => $fixture['category_id'],
                'unit_id' => $fixture['unit_id'],
                'serial_text' => 'EXTERNAL-BAD-IMAGE-'.uniqid(),
                'eligibility' => 'not_sold_here',
                'service_type' => 'repair_service',
                'image' => UploadedFile::fake()->createWithContent('anh.png', '<?php echo "unsafe";'),
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image');
    }

    public function test_fake_or_executable_image_content_is_rejected(): void
    {
        $fixture = $this->fixture();

        $this->actingAs($fixture['user'])
            ->from(route('products.create'))
            ->post(route('products.store'), [
                'name' => 'Ảnh giả '.uniqid(),
                'sku' => 'BADIMG-'.uniqid(),
                'product_category_id' => $fixture['category_id'],
                'unit_id' => $fixture['unit_id'],
                'image' => UploadedFile::fake()->createWithContent('payload.php.png', '<?php echo "unsafe";'),
            ])
            ->assertSessionHasErrors('image');

        $this->actingAs($fixture['user'])
            ->from(route('products.create'))
            ->post(route('products.store'), [
                'name' => 'Ảnh hai đuôi '.uniqid(),
                'sku' => 'DOUBLE-EXT-'.uniqid(),
                'product_category_id' => $fixture['category_id'],
                'unit_id' => $fixture['unit_id'],
                'image' => UploadedFile::fake()->image('payload.php.png', 32, 32),
            ])
            ->assertSessionHasErrors('image');
    }

    public function test_replacing_or_removing_an_image_never_deletes_a_shared_file(): void
    {
        $fixture = $this->fixture();
        $sharedPath = 'uploads/products/product-'.Str::uuid().'.png';
        File::ensureDirectoryExists(dirname(public_path($sharedPath)));
        File::put(public_path($sharedPath), 'shared-image-placeholder');
        $this->filesToClean[] = $sharedPath;
        $first = $this->product($fixture, ['image_path' => $sharedPath]);
        $second = $this->product($fixture, ['image_path' => $sharedPath]);

        $this->actingAs($fixture['user'])
            ->put(route('products.update', $first), $this->updatePayload($first, $fixture, ['remove_image' => '1']))
            ->assertSessionDoesntHaveErrors();
        $this->assertFileExists(public_path($sharedPath));

        $this->actingAs($fixture['user'])
            ->put(route('products.update', $second), $this->updatePayload($second, $fixture, [
                'image' => UploadedFile::fake()->image('thay-the.jpg', 240, 240),
            ]))
            ->assertSessionDoesntHaveErrors();

        $newPath = (string) $second->fresh()->image_path;
        $this->filesToClean[] = $newPath;
        $this->assertFileDoesNotExist(public_path($sharedPath));
        $this->assertFileExists(public_path($newPath));
    }

    private function fixture(): array
    {
        $now = now();
        $user = User::query()->create([
            'name' => 'Kiểm thử ảnh sản phẩm',
            'email' => 'product-image-'.uniqid().'@example.test',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'active' => true,
        ]);
        $unitId = DB::table('units')->insertGetId([
            'name' => 'Đơn vị ảnh '.uniqid(),
            'serial_factor' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $categoryId = DB::table('product_categories')->insertGetId([
            'name' => 'Nhóm ảnh '.uniqid(),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return ['user' => $user, 'unit_id' => $unitId, 'category_id' => $categoryId];
    }

    private function product(array $fixture, array $attributes = []): Product
    {
        return Product::query()->create(array_merge([
            'name' => 'Sản phẩm ảnh '.uniqid(),
            'sku' => 'PRODUCT-IMAGE-'.uniqid(),
            'product_category_id' => $fixture['category_id'],
            'unit_id' => $fixture['unit_id'],
            'active' => true,
        ], $attributes));
    }

    private function updatePayload(Product $product, array $fixture, array $extra = []): array
    {
        return array_merge([
            'name' => $product->name,
            'sku' => $product->sku,
            'product_category_id' => $fixture['category_id'],
            'unit_id' => $fixture['unit_id'],
            'description' => $product->description,
        ], $extra);
    }
}
