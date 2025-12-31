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
        Schema::create('astrologer_views_customer_live', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->integer('live_id')->nullable();
            $table->string('device_token', 200)->nullable();
            $table->string('astrologer_id', 200)->nullable();
            $table->string('is_online_customer')->default('0');
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('astrologer_views_customer_live');
    }
};
