<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gallery_images', function (Blueprint $table): void {
            $table->dropForeign(['image_type_id']);
            $table->foreign('image_type_id')->references('id')->on('gallery_image_types')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('gallery_images', function (Blueprint $table): void {
            $table->dropForeign(['image_type_id']);
            $table->foreign('image_type_id')->references('id')->on('gallery_image_types')->restrictOnDelete();
        });
    }
};
