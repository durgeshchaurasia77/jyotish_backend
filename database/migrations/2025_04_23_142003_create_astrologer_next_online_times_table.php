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
        Schema::create('astrologer_next_online_times', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('astrologer_id')->nullable();
            $table->string('type')->nullable();
            $table->string('chat_n_o_date')->nullable();
            $table->string('chat_n_o_time')->nullable();
            $table->string('video_n_o_date')->nullable();
            $table->string('video_n_o_time')->nullable();
            $table->string('call_n_o_date')->nullable();
            $table->string('call_n_o_time')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('astrologer_next_online_times');
    }
};
