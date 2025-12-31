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
        Schema::create('kundlis', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('order_id');
            $table->string('info_id');
            $table->string('user_id')->nullable();
            $table->string('name');
            $table->string('gender');
            $table->string('dob_time');
            $table->string('dob')->nullable();
            $table->string('pob');
            $table->string('lng')->nullable()->default('0.0000');
            $table->string('lat')->nullable()->default('0.000');
            $table->longText('kundli_details');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kundlis');
    }
};
