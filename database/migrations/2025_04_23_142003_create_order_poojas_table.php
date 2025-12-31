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
        Schema::create('order_poojas', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('poojas_id')->nullable();
            $table->string('user_info_id')->nullable();
            $table->string('astrologer_id')->nullable();
            $table->string('category_id')->nullable();
            $table->string('suggested_astro_id')->nullable();
            $table->string('order_id')->nullable();
            $table->string('type')->nullable();
            $table->string('description')->nullable();
            $table->string('price')->nullable();
            $table->string('product_name')->nullable();
            $table->string('pooja_time')->nullable();
            $table->string('customer_id')->nullable();
            $table->string('start_time')->nullable();
            $table->string('end_time')->nullable();
            $table->string('image')->nullable();
            $table->tinyInteger('status')->nullable()->default(0);
            $table->tinyInteger('is_seen')->default(0);
            $table->tinyInteger('is_approved')->default(0)->comment('pending = 0,approved = 1,reject=2
');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_poojas');
    }
};
