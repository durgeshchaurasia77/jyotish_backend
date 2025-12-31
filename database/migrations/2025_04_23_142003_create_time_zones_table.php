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
        Schema::create('time_zones', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('country_code', 3);
            $table->string('timezone', 125);
            $table->double('gmt_offset', 10, 2)->nullable();
            $table->double('dst_offset', 10, 2)->nullable();
            $table->double('raw_offset', 10, 2)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('time_zones');
    }
};
