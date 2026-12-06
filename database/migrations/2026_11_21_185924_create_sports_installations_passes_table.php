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
        Schema::create('sports_installations_passes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('config_id')->constrained('sports_installations_config_passes');
            $table->dateTime('from_date');
            $table->dateTime('to_date');
            $table->string('name', 45);
            $table->string('vat', 15);
            $table->string('email', 75);
            $table->string('phone', 15);
            $table->foreignId('states_id')->constrained('states');
            $table->string('billing_code')->index();
            $table->dateTime('expiration_date');
            $table->string('origin');
            $table->smallInteger('tickets', false, true)->default(0);
            $table->smallInteger('used_tickets', false, true)->default(0);
            $table->json('used_at')->nullable();
            $table->json('val_data')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sports_installations_passes');
    }
};
