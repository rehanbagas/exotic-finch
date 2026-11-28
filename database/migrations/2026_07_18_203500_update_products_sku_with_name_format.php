<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $categoryMapping = [
            'burung' => 'BRG',
            'aksesoris' => 'AKS',
            'sangkar' => 'SKR',
            'pakan' => 'PKN',
            'esen' => 'ESN',
        ];

        // Fetch and update all products
        $products = \App\Models\Product::with('category')->get();
        foreach ($products as $product) {
            if (!$product->category) {
                continue;
            }
            $catName = strtolower($product->category->name);
            $catCode = isset($categoryMapping[$catName]) 
                ? $categoryMapping[$catName] 
                : strtoupper(substr(preg_replace('/[aeiou\s]/i', '', $catName), 0, 3));
            
            if (strlen($catCode) < 3) {
                $catCode = str_pad(strtoupper(substr($catName, 0, 3)), 3, 'X');
            }
            
            // Extract the first two words of the product name and clean them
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
            
            // Perform raw update to prevent any observer/validation side-effects
            \Illuminate\Support\Facades\DB::table('products')
                ->where('id', $product->id)
                ->update(['sku' => $newSku]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Optional rollback logic
    }
};
