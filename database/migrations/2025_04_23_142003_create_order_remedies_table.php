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
        Schema::create('order_remedies', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('category_id')->nullable();
            $table->string('astrologer_id')->nullable();
            $table->string('suggested_astro_id')->nullable();
            $table->string('user_id')->nullable();
            $table->string('user_info_id')->nullable();
            $table->string('order_id')->nullable();
            $table->string('remedy_id')->nullable();
            $table->string('remedy_name')->nullable();
            $table->string('image')->nullable();
            $table->longText('description')->nullable();
            $table->string('type')->nullable();
            $table->tinyInteger('status')->default(0);
            $table->tinyInteger('is_seen')->default(0);
            $table->tinyInteger('is_approved')->default(0)->comment('pending=0, pproved=1,reject=2');
            $table->string('price')->nullable()->default('0');
            $table->string('discount_price')->nullable()->default('0');
            $table->string('note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_remedies');
    }
};
