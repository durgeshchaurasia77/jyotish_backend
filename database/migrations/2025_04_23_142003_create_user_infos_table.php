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
        Schema::create('user_infos', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('user_id')->nullable();
            $table->string('astrologer_id')->nullable();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('rashi')->nullable();
            $table->string('image')->nullable();
            $table->string('gender')->nullable();
            $table->string('dob')->nullable();
            $table->string('dob_place')->nullable();
            $table->string('lat')->default('0.0000');
            $table->string('lon')->default('0.0000');
            $table->string('dob_time')->nullable();
            $table->boolean('not_exact_dob_time')->nullable()->default(false);
            $table->string('occupation')->nullable();
            $table->string('topic_concern')->nullable();
            $table->string('other_text')->nullable();
            $table->string('relationship_status')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_infos');
    }
};
