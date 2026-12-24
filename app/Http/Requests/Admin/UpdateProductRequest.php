<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\RejectsUnknownFields;
use App\Rules\SafeUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    use RejectsUnknownFields;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $options = $this->input('options');
        if (is_array($options)) {
            $options = array_values(array_filter(array_map(function ($option) {
                if (! is_array($option)) {
                    return null;
                }
                $name = trim((string) ($option['name'] ?? ''));
                $values = [];
                foreach ((array) ($option['values'] ?? []) as $valueRow) {
                    if (! is_array($valueRow)) {
                        continue;
                    }
                    $value = trim((string) ($valueRow['value'] ?? ''));
                    $hex = trim((string) ($valueRow['hex'] ?? ''));
                    if ($value === '') {
                        continue;
                    }
                    $values[] = ['value' => $value, 'hex' => $hex !== '' ? $hex : null];
                }
                if ($name === '' && $values === []) {
                    return null;
                }

                return [
                    'name' => $name,
                    'type' => in_array(($option['type'] ?? 'text'), ['text', 'colour'], true) ? $option['type'] : 'text',
                    'values' => $values,
                ];
            }, $options)));

            $this->merge(['options' => $options === [] ? null : $options]);
        }

        $variants = $this->input('variants');
        if (is_array($variants)) {
            $variants = array_values(array_filter($variants, static function ($row): bool {
                return is_array($row) && trim((string) ($row['name'] ?? '')) !== '';
            }));
            $this->merge(['variants' => $variants === [] ? null : $variants]);
        }
    }

    public function rules(): array
    {
        $productParam = $this->route('product');
        $ignoreId = is_object($productParam) ? $productParam->getKey() : $productParam;

        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($ignoreId)],
            'sku' => ['nullable', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($ignoreId)],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:50000'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'compare_at_price' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'cost_price' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'currency' => ['nullable', 'string', 'size:3'],
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'badge' => ['nullable', 'string', 'max:50'],
            'primary_image_url' => ['nullable', 'string', 'max:2048', new SafeUrl],
            'published_at' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'is_in_stock' => ['nullable', 'boolean'],
            'barcode' => ['nullable', 'string', 'max:100'],
            'tags' => ['nullable', 'string', 'max:1000'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:500'],
            'tax_class' => ['nullable', 'string', 'in:standard,zero,exempt'],
            'track_stock' => ['nullable', 'boolean'],
            'allow_backorder' => ['nullable', 'boolean'],
            'key_features' => ['nullable', 'string', 'max:5000'],
            'specifications' => ['nullable', 'array', 'max:100'],
            'specifications.*.group' => ['nullable', 'string', 'max:100'],
            'specifications.*.key' => ['nullable', 'string', 'max:100'],
            'specifications.*.value' => ['nullable', 'string', 'max:500'],
            'related_product_ids' => ['nullable', 'array', 'max:20'],
            'related_product_ids.*' => ['integer', 'exists:products,id'],
            'images' => ['nullable', 'array', 'max:12'],
            'images.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'image_urls' => ['nullable', 'string', 'max:10000'],
            'variants' => ['nullable', 'array', 'max:100'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.name' => ['required_with:variants', 'string', 'max:255'],
            'variants.*.sku' => ['nullable', 'string', 'max:100'],
            'variants.*.price' => ['required_with:variants', 'numeric', 'min:0', 'max:99999999.99'],
            'variants.*.stock_quantity' => ['required_with:variants', 'integer', 'min:0', 'max:1000000'],
            'variants.*.is_active' => ['nullable', 'boolean'],
            'variants.*.compare_at_price' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'variants.*.barcode' => ['nullable', 'string', 'max:100'],
            'variants.*.attributes' => ['nullable', 'array', 'max:50'],
            'variants.*.attributes.*' => ['nullable', 'string', 'max:255'],
            'options' => ['nullable', 'array', 'max:20'],
            'options.*.name' => ['required_with:options', 'string', 'max:100'],
            'options.*.type' => ['nullable', 'string', 'in:text,colour'],
            'options.*.values' => ['required_with:options', 'array', 'min:1', 'max:100'],
            'options.*.values.*.value' => ['required', 'string', 'max:255'],
            'options.*.values.*.hex' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];
    }
}
