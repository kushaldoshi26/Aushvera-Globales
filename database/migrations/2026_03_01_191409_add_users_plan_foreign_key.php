<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** users.plan_id points at ai_plans, which is only created just before this. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (Schema::getForeignKeys('users') as $key) {
            if ($key['columns'] === ['plan_id']) {
                return;
            }
        }
        Schema::table('users', function (Blueprint $table) {
            $table->foreign('plan_id')->references('id')->on('ai_plans');
        });
    }

    public function down(): void
    {
    }
};
