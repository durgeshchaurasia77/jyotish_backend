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
        Schema::create('astrologer_lives', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('astrologer_id')->nullable();
            $table->string('live_token')->nullable();
            $table->string('pooja_id')->nullable();
            $table->string('channel_name')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('astrologer_lives');
    }
};
