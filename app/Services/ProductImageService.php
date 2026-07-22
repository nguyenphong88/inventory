<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ProductImageService
{
    public function __construct(private readonly FileSecurity $security) {}

    public function rules(): array
    {
        return ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096', 'dimensions:max_width=4000,max_height=4000'];
    }

    public function messages(string $field = 'image'): array
    {
        return [
            $field.'.image' => __('product_images.validation_image'),
            $field.'.file' => __('product_images.validation_image'),
            $field.'.mimes' => __('product_images.validation_mimes'),
            $field.'.max' => __('product_images.validation_max'),
            $field.'.dimensions' => __('product_images.validation_dimensions'),
            $field.'.uploaded' => __('product_images.validation_upload'),
        ];
    }

    public function store(Request $request, string $field = 'image'): ?string
    {
        if (! $request->hasFile($field)) {
            return null;
        }

        $file = $request->file($field);
        $extension = $this->security->image($file, $field);
        $directory = public_path('uploads/products');
        File::ensureDirectoryExists($directory);
        $name = 'product-'.Str::uuid().'.'.$extension;
        $file->move($directory, $name);

        return 'uploads/products/'.$name;
    }

    public function deleteIfUnused(?string $path): void
    {
        $normalized = str_replace('\\', '/', trim((string) $path));
        if ($normalized === '' || ! preg_match('#^uploads/products/product-[a-f0-9-]+\.(png|jpe?g|webp)$#i', $normalized)) {
            return;
        }
        if (Product::query()->where('image_path', $normalized)->exists()) {
            return;
        }

        File::delete(public_path($normalized));
    }

    public function responseData(Product $product): array
    {
        $path = trim((string) $product->image_path);
        $usesDefault = $path === '';
        $resolvedPath = $usesDefault ? config('inventory.store_logo', 'images/store-logo.png') : $path;

        return [
            'image_path' => $path !== '' ? $path : null,
            'image_url' => asset($resolvedPath),
            'uses_default_image' => $usesDefault,
            'image_fallback' => $usesDefault,
        ];
    }
}
