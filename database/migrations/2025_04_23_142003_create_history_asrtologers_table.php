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
        Schema::create('history_asrtologers', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('astrologer_id')->nullable();
            $table->string('po_self_con_rating')->nullable();
            $table->string('po_self_rank')->nullable();
            $table->string('loyal_user_rating')->nullable();
            $table->string('loyal_user_rank')->nullable();
            $table->string('rank_chat')->nullable();
            $table->string('average_rating_chat')->nullable();
            $table->string('rank_call')->nullable();
            $table->string('average_rating_call')->nullable();
            $table->string('customer_satisfaction_rank')->nullable();
            $table->string('customer_satisfaction')->nullable();
            $table->string('customer_retained_rank')->nullable();
            $table->string('customer_retained')->nullable();
            $table->string('frequency_rank')->nullable();
            $table->string('frequency')->nullable();
            $table->string('average_avail_chat_hours')->nullable();
            $table->string('average_avail_call_hours')->nullable();
            $table->string('po_rating')->nullable();
            $table->string('po_ratention')->nullable();
            $table->string('label')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('history_asrtologers');
    }
};
