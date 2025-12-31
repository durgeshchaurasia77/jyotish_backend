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
        Schema::create('astrologer_gallery', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('astrologer_id')->nullable();
            $table->string('image')->nullable();
            $table->string('type')->nullable();
            $table->tinyInteger('is_verfiy')->nullable()->default(0);
            $table->tinyInteger('status')->nullable()->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('astrologer_gallery');
    }
};
