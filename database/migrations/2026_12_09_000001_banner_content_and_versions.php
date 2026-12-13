<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->text('mobile_image_url')->nullable();
            $table->string('subtitle', 255)->nullable();
            $table->text('description')->nullable();
            $table->string('button_text', 60)->nullable();
        });

        // One row per save, holding the values the banner had before that save.
        Schema::create('banner_versions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('banner_id')->index();
            $table->text('snapshot');
            $table->unsignedBigInteger('changed_by')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        // Editable homepage sections (title, text, image, link, visibility).
        Schema::create('site_sections', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();
            $table->string('label', 120);
            $table->string('title', 255)->nullable();
            $table->text('description')->nullable();
            $table->string('image_url', 2048)->nullable();
            $table->string('link_text', 60)->nullable();
            $table->string('link_url', 2048)->nullable();
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_sections');
        Schema::dropIfExists('banner_versions');
        Schema::table('banners', function (Blueprint $table) {
            $table->dropColumn(['mobile_image_url', 'subtitle', 'description', 'button_text']);
        });
    }
};
