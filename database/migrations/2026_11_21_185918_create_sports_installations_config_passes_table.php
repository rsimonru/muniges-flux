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
        Schema::create('sports_installations_config_passes', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->foreignId('groups_id')->constrained('sports_installations_resources_groups');
            $table->smallInteger('sessions')->default(1);
            $table->decimal('price', 10, 2);
            $table->smallInteger('days_before')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sports_installations_config_passes');
    }
};
