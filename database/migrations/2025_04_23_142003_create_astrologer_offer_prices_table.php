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
        Schema::create('astrologer_offer_prices', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('astrologer_id')->nullable();
            $table->string('call_discount_price')->nullable()->default('0.00');
            $table->string('chat_discount_price')->nullable()->default('0.00');
            $table->string('video_discount_price')->nullable()->default('0.00');
            $table->string('call_price')->nullable()->default('0.00');
            $table->string('chat_price')->nullable()->default('0.00');
            $table->string('video_price')->nullable()->default('0.00');
            $table->string('call_offer_price')->nullable();
            $table->string('chat_offer_price')->nullable();
            $table->string('video_offer_price')->nullable();
            $table->tinyInteger('status')->nullable()->default(0)->comment('0 => Active, 1 => Inactive');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('astrologer_offer_prices');
    }
};
