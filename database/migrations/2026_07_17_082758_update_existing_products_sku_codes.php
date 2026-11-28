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

        // We use Eloquent to fetch and update all products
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
            
            $newSku = $catCode . '-' . str_pad($product->id, 3, '0', STR_PAD_LEFT);
            
            // Perform raw update to prevent any observer side-effects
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
        //
    }
};
