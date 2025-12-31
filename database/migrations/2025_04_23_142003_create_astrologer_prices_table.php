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
        Schema::create('astrologer_prices', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('astrologer_id')->nullable();
            $table->string('chat_price')->nullable();
            $table->string('discount_chat_price')->nullable();
            $table->string('audio_call')->nullable();
            $table->string('anonymous_call')->nullable();
            $table->string('private_call')->nullable();
            $table->string('video_call')->nullable();
            $table->string('discount_video_call')->nullable();
            $table->string('discount_audio_call')->nullable();
            $table->string('discount_anonymous_call')->nullable();
            $table->string('discount_private_call')->nullable();
            $table->tinyInteger('status_video_call')->default(0);
            $table->tinyInteger('status_audio_call')->default(0);
            $table->tinyInteger('status_chat_price')->default(0);
            $table->tinyInteger('status_anonymous_call')->default(0);
            $table->tinyInteger('status_private_call')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('astrologer_prices');
    }
};
