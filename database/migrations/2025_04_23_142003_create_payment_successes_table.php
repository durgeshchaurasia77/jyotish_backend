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
        Schema::create('payment_successes', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('user_info_id')->nullable();
            $table->string('order_id')->nullable();
            $table->string('user_id')->nullable();
            $table->string('astro_product_id')->nullable();
            $table->string('order_pooja_id')->nullable();
            $table->string('suggested_astro_id')->nullable();
            $table->string('product_price')->nullable();
            $table->string('astrologer_id')->nullable();
            $table->string('product_id')->nullable();
            $table->string('pooja_id')->nullable();
            $table->string('transaction_id')->nullable();
            $table->string('amount')->nullable()->default('0.00');
            $table->string('gst_amount')->nullable()->default('0.00');
            $table->string('wallet_deducted')->nullable()->default('0.00');
            $table->string('total_amount')->nullable()->default('0.00');
            $table->float('price', 10)->nullable()->default(0);
            $table->tinyInteger('is_success')->default(0);
            $table->string('payment_type')->nullable();
            $table->string('payment_status')->default('created');
            $table->string('remark')->nullable();
            $table->string('current_date_time')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->string('astro_remedy_id')->nullable();
            $table->string('remedy_id')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_successes');
    }
};
