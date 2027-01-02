<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateStaffEmployeesFreedaysTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('staff_employees_freedays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employees_id')->constrained('staff_employees');
            $table->dateTime('from_date');
            $table->dateTime('to_date');
            $table->foreignId('reasons_id')->constrained('staff_freedays_reasons');
            $table->foreignId('states_id')->constrained('states');
            $table->string('observations',500)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('staff_employees_freedays');
    }
}
