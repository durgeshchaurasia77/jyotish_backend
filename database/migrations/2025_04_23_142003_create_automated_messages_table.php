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
        Schema::create('automated_messages', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('astrologer_id')->nullable();
            $table->string('question')->nullable();
            $table->string('answer')->nullable();
            $table->tinyInteger('is_selected')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('automated_messages');
    }
};
