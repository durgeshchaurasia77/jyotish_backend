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
        Schema::create('communications', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('info_id')->nullable();
            $table->string('order_id')->nullable();
            $table->string('user_id')->nullable();
            $table->string('astrologer_id')->nullable();
            $table->bigInteger('order_count')->nullable()->default(0);
            $table->string('type')->nullable();
            $table->bigInteger('accept_by_astrologer')->nullable()->default(0);
            $table->bigInteger('accept_by_customer')->nullable()->default(0);
            $table->string('update_start_time')->nullable();
            $table->string('start_time')->nullable();
            $table->string('end_time')->nullable();
            $table->string('duration_time')->nullable();
            $table->string('wait_time')->nullable()->default('0.00');
            $table->string('total_price')->nullable()->default('0.00');
            $table->integer('is_freechat')->default(0);
            $table->tinyInteger('online_offline_status_astrologer')->default(0);
            $table->integer('call_count')->default(0);
            $table->tinyInteger('is_online_customer')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->softDeletes();
            $table->timestamp('updated_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('communications');
    }
};
