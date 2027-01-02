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
        Schema::create('staff_signings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('townhalls_id')->constrained('town_halls');
            $table->foreignId('employees_id')->nullable()->constrained('staff_employees');
            $table->string('provider_employee_code', 25)->nullable()->index();
            $table->string('provider_schedule_code', 25)->nullable()->index();
            $table->tinyInteger('in');
            $table->tinyInteger('out')->nullable();
            $table->string('location_in', 75)->nullable();
            $table->string('location_out', 75)->nullable();
            $table->foreignId('usignings_rel_id')->nullable();
            $table->foreignId('wcenter_id')->nullable();
            $table->string('provider_workcenter_code', 25)->nullable();
            $table->tinyInteger('extra_hour')->nullable();
            $table->date('date')->index();
            $table->dateTime('sign_at')->index();
            $table->dateTime('clock_out_at')->nullable()->index();
            $table->decimal('signing_time', 10, 4)->nullable();
            $table->decimal('signing_balance', 10, 4)->nullable();
            $table->json('data')->nullable();

            $table->timestamps();
            $table->softDeletes()->index();
            $table->foreignId('created_user')->constrained('users');
            $table->foreignId('updated_user')->nullable()->constrained('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff_signings');
    }
};
