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
        Schema::create('model_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('townhalls_id')->constrained('town_halls');
            $table->string('model')->index();
            $table->foreignId('model_id')->index();
            $table->string('path', 1000);
            $table->string('name', 150);
            $table->string('mime_type', 150);
            $table->string('size', 150);
            $table->string('extension', 150);
            $table->string('note', 500)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('model_media');
    }
};
