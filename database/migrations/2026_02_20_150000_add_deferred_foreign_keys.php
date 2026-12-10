<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Some tables are created before the tables they point to. PostgreSQL refuses that
 * (SQLite does not), so those keys are added here. Existing keys are left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        $keys = [
            'reviews' => ['product_id' => 'products'],
            'cart_items' => ['cart_id' => 'carts', 'product_id' => 'products'],
            'order_items' => ['order_id' => 'orders', 'product_id' => 'products'],
        ];

        foreach ($keys as $name => $columns) {
            $existing = array_merge(...array_map(fn ($key) => $key['columns'], Schema::getForeignKeys($name) ?: [['columns' => []]]));

            foreach (array_diff_key($columns, array_flip($existing)) as $column => $target) {
                Schema::table($name, function (Blueprint $table) use ($column, $target) {
                    $table->foreign($column)->references('id')->on($target)->cascadeOnDelete();
                });
            }
        }
    }

    public function down(): void
    {
    }
};
