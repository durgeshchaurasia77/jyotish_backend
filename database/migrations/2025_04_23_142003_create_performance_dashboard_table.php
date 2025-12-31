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
        Schema::create('performance_dashboard', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('astrologer_id')->nullable();
            $table->string('average_chat_availability')->nullable();
            $table->string('average_call_availability')->nullable();
            $table->string('average_video_availability')->nullable();
            $table->string('label')->nullable();
            $table->string('average_loyal_duration_time')->nullable()->default('0');
            $table->string('loyal_rank')->nullable()->default('0');
            $table->string('customer_satisfaction')->nullable()->default('0');
            $table->string('customer_satisfaction_rank')->nullable()->default('0');
            $table->string('po_served')->nullable()->default('0');
            $table->string('po_served_rank')->nullable()->default('0');
            $table->string('rank_call')->nullable();
            $table->string('average_rating_call')->nullable();
            $table->string('rank_chat')->nullable();
            $table->string('average_rating_chat')->nullable();
            $table->string('po_rating')->nullable();
            $table->string('po_rating_rank')->nullable();
            $table->string('rank_video')->nullable();
            $table->string('average_rating_video')->nullable();
            $table->string('repeat_frequency')->nullable();
            $table->string('rank_repeat_frequency')->nullable();
            $table->string('po_self_conversion')->nullable();
            $table->string('retention_rate')->nullable();
            $table->string('astrologer_po_rank')->nullable()->default('0');
            $table->string('astrologer_retention_rank')->nullable();
            $table->string('po_retention_rate')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('performance_dashboard');
    }
};
