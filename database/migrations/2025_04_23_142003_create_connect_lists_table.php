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
        Schema::create('connect_lists', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('communication_id')->nullable();
            $table->string('order_pooja_id')->nullable();
            $table->string('pooja_id')->nullable();
            $table->string('astrologer_id')->nullable();
            $table->string('user_id')->nullable();
            $table->string('connect_token')->nullable();
            $table->string('channel_name')->nullable();
            $table->string('type')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->string('remedy_id')->nullable();
            $table->string('order_remedy_id')->nullable();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('connect_lists');
    }
};
