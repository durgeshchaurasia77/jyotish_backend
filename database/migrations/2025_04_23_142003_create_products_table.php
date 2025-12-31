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
        Schema::create('products', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('type')->nullable();
            $table->string('astrologer_id')->nullable();
            $table->string('title')->nullable();
            $table->string('category')->nullable();
            $table->string('image')->nullable();
            $table->string('product_label')->default('0');
            $table->string('price')->nullable();
            $table->string('short_description')->nullable();
            $table->string('youtube_url')->nullable();
            $table->longText('heading')->nullable();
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
        Schema::dropIfExists('products');
    }
};
