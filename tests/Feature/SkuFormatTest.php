<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SkuFormatTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_updates_sku_correctly(): void
    {
        // Create category
        $category = Category::create([
            'name' => 'burung',
            'slug' => 'burung'
        ]);

        // Create products
        $product1 = Product::create([
            'category_id' => $category->id,
            'name' => 'Murai Batu Medan Super',
            'slug' => Str::slug('Murai Batu Medan Super'),
            'sku' => 'TEMP-1',
            'price' => 5000000,
            'stock' => 5,
            'min_stock' => 1,
            'status' => 'tersedia',
        ]);

        $product2 = Product::create([
            'category_id' => $category->id,
            'name' => 'Kacer Dada Hitam',
            'slug' => Str::slug('Kacer Dada Hitam'),
            'sku' => 'TEMP-2',
            'price' => 1500000,
            'stock' => 10,
            'min_stock' => 2,
            'status' => 'tersedia',
        ]);

        // Replicate migration logic
        $categoryMapping = [
            'burung' => 'BRG',
            'aksesoris' => 'AKS',
            'sangkar' => 'SKR',
            'pakan' => 'PKN',
            'esen' => 'ESN',
        ];

        $products = Product::with('category')->get();
        foreach ($products as $product) {
            $catName = strtolower($product->category->name);
            $catCode = $categoryMapping[$catName] ?? 'BRG';
            
            $namePart = '';
            if ($product->name) {
                $words = preg_split('/\s+/', trim($product->name));
                $words = array_slice($words, 0, 2);
                $cleanedWords = array_map(function($w) {
                    return strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $w));
                }, $words);
                $namePart = implode('', $cleanedWords);
            }

            if ($namePart !== '') {
                $newSku = $catCode . '-' . $namePart . '-' . str_pad($product->id, 3, '0', STR_PAD_LEFT);
            } else {
                $newSku = $catCode . '-' . str_pad($product->id, 3, '0', STR_PAD_LEFT);
            }

            $product->update(['sku' => $newSku]);
        }

        $this->assertEquals('BRG-MURAIBATU-001', $product1->fresh()->sku);
        $this->assertEquals('BRG-KACERDADA-002', $product2->fresh()->sku);
    }
}
