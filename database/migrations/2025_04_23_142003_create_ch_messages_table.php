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
        Schema::create('ch_messages', function (Blueprint $table) {
            $table->char('id', 36)->index('id_index');
            $table->string('chat_id')->nullable();
            $table->bigInteger('from_id');
            $table->bigInteger('to_id');
            $table->string('reference_id')->nullable();
            $table->string('body', 5000)->nullable();
            $table->string('attachment')->nullable();
            $table->boolean('seen')->default(false);
            $table->string('chat_info_id')->nullable();
            $table->string('order_pooja_id')->nullable();
            $table->string('remedy_order_id')->nullable();
            $table->string('message_type')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->primary(['id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ch_messages');
    }
};
