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
        Schema::create('reviews', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('info_id')->nullable();
            $table->string('order_id')->nullable();
            $table->string('type')->nullable();
            $table->string('rate')->nullable();
            $table->string('customer_id')->nullable();
            $table->string('astrologer_id')->nullable();
            $table->tinyInteger('is_hide')->nullable()->default(0);
            $table->string('is_like')->nullable();
            $table->string('description')->nullable();
            $table->string('reply')->nullable();
            $table->tinyInteger('is_pin')->nullable()->default(0);
            $table->string('comment_r_delete')->nullable();
            $table->tinyInteger('status')->nullable()->default(0)->comment('0 => Inactive, 1 => Active, 2 => Deleted');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
