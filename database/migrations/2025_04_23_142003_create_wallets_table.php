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
        Schema::create('wallets', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('communcation_id')->nullable();
            $table->string('user_info_id')->nullable();
            $table->string('parent_id')->nullable();
            $table->tinyInteger('is_miss_call')->default(0)->comment('flag delete k liye ise ka use kar arhe hai
');
            $table->tinyInteger('is_penalty')->default(0);
            $table->tinyInteger('is_withdrawal')->default(0);
            $table->string('user_id')->nullable();
            $table->string('product_price')->nullable();
            $table->string('customer_d_id')->nullable();
            $table->string('astrologer_id')->nullable();
            $table->string('order_pooja_id')->nullable();
            $table->string('product_id')->nullable();
            $table->string('pooja_id')->nullable();
            $table->string('payment_id')->nullable();
            $table->string('remedy_id')->nullable();
            $table->string('astro_product_id')->nullable();
            $table->string('astro_remedy_id')->nullable();
            $table->string('suggested_astro_id')->nullable();
            $table->string('gift_id')->nullable();
            $table->string('payment_type')->nullable();
            $table->string('cashback')->nullable()->default('0.00');
            $table->string('value')->nullable()->default('0.00');
            $table->string('total_value')->nullable()->default('0.00');
            $table->float('price', 10)->nullable()->default(0);
            $table->string('wallet_deducted')->nullable()->default('0.00');
            $table->string('gst_amount')->nullable()->default('0.00');
            $table->string('remark')->nullable();
            $table->string('remark2')->nullable();
            $table->string('percentage')->nullable();
            $table->string('astrologer_withdrawal_id')->nullable();
            $table->tinyInteger('is_success')->nullable()->default(0);
            $table->tinyInteger('is_wallet')->nullable()->default(0);
            $table->string('order_status')->nullable();
            $table->tinyInteger('payment_status')->nullable()->default(0);
            $table->string('pay_amount_astro')->nullable();
            $table->string('invoice')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wallets');
    }
};
