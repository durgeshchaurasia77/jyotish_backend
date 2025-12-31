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
        Schema::create('astrologers', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('user_id')->nullable();
            $table->integer('commision_percentage')->default(50);
            $table->string('display_name')->nullable();
            $table->string('order_count')->nullable()->default('0');
            $table->boolean('is_online')->nullable()->default(false);
            $table->tinyInteger('is_live_pooja')->default(0);
            $table->tinyInteger('is_live_pooja_o_t_o')->nullable()->default(0);
            $table->string('gender')->nullable();
            $table->string('image')->nullable();
            $table->string('dob')->nullable();
            $table->string('tob')->nullable();
            $table->string('pob')->nullable();
            $table->string('current_address')->nullable();
            $table->string('faith')->nullable();
            $table->string('degree_id')->nullable();
            $table->string('university')->nullable();
            $table->string('marital')->nullable();
            $table->string('state_id')->nullable();
            $table->string('address')->nullable();
            $table->string('city_id')->nullable();
            $table->string('country')->nullable();
            $table->string('pincode')->nullable();
            $table->string('primary_skill_id')->nullable();
            $table->string('all_skill_id')->nullable();
            $table->string('language_id')->nullable();
            $table->string('experience_year')->nullable()->default('0');
            $table->string('hours')->nullable();
            $table->string('hear_astrotalk')->nullable();
            $table->string('working_platform')->nullable();
            $table->string('onboard')->nullable();
            $table->string('source_income_id')->nullable();
            $table->string('qualification_id')->nullable();
            $table->string('learn_astrology')->nullable();
            $table->string('facebook_link')->nullable();
            $table->string('instagram_link')->nullable();
            $table->string('linkedin_link')->nullable();
            $table->string('youtube_link')->nullable();
            $table->string('website_link')->nullable();
            $table->string('refer_jyotish')->nullable();
            $table->string('minimum_earning')->nullable();
            $table->longText('bio')->nullable();
            $table->string('travel_countries')->nullable();
            $table->string('currently_working_stauts')->nullable();
            $table->string('challenges')->nullable();
            $table->tinyInteger('status')->nullable()->default(0)->comment('0 => Inactive, 1 => Active');
            $table->double('price', 10, 4)->nullable()->default(0);
            $table->double('discount_price', 10, 4)->nullable()->default(0);
            $table->tinyInteger('free_chat')->nullable()->default(0);
            $table->string('chat_price')->nullable()->default('0');
            $table->string('call_price')->nullable()->default('0');
            $table->string('video_price')->nullable()->default('0');
            $table->string('chat_discount_price')->nullable()->default('0');
            $table->string('call_discount_price')->nullable()->default('0');
            $table->string('video_discount_price')->nullable()->default('0');
            $table->tinyInteger('emergency_chat')->nullable()->default(0);
            $table->tinyInteger('emergency_call')->nullable()->default(0);
            $table->tinyInteger('status_video')->nullable()->default(0);
            $table->tinyInteger('status_call')->nullable()->default(0);
            $table->tinyInteger('status_chat')->nullable()->default(0);
            $table->tinyInteger('status_report')->nullable()->default(0);
            $table->tinyInteger('status_emergency_chat')->nullable()->default(0);
            $table->tinyInteger('status_emergency_call')->nullable()->default(0);
            $table->dateTime('chat_n_o_time')->nullable();
            $table->dateTime('call_n_o_time')->nullable();
            $table->dateTime('video_n_o_time')->nullable();
            $table->integer('offer_one_status')->default(0)->comment('25%');
            $table->integer('offer_two_status')->default(0)->comment('50%
');
            $table->integer('offer_three_status')->default(0)->comment('75%');
            $table->integer('missed_call')->default(0);
            $table->integer('flag_count')->default(0);
            $table->timestamp('offer_updated_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('astrologers');
    }
};
