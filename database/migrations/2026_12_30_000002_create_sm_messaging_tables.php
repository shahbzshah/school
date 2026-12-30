<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sm_message_settings')) {
            Schema::create('sm_message_settings', function (Blueprint $table): void {
                $table->increments('id');
                $table->integer('school_id')->unsigned()->unique();
                $table->tinyInteger('sms_enabled')->default(1);
                $table->tinyInteger('whatsapp_enabled')->default(0);
                $table->decimal('sms_cost', 10, 2)->default(0.80);
                $table->decimal('whatsapp_cost', 10, 2)->default(0.50);
                $table->integer('monthly_message_cap')->default(1000);
                $table->decimal('monthly_cost_cap', 12, 2)->default(5000);
                $table->integer('rate_limit_per_minute')->default(60);
                $table->text('whatsapp_webhook')->nullable();
                $table->timestamps();

                $table->foreign('school_id')->references('id')->on('sm_schools')->onDelete('cascade');
            });
        }

        if (! Schema::hasTable('sm_message_templates')) {
            Schema::create('sm_message_templates', function (Blueprint $table): void {
                $table->increments('id');
                $table->integer('school_id')->unsigned()->default(1);
                $table->string('template_key', 40);
                $table->string('channel', 12)->default('sms');
                $table->string('subject', 120)->nullable();
                $table->text('body');
                $table->tinyInteger('active_status')->default(1);
                $table->timestamps();

                $table->unique(['school_id', 'template_key', 'channel'], 'sm_message_templates_unique');
                $table->foreign('school_id')->references('id')->on('sm_schools')->onDelete('cascade');
            });
        }

        if (! Schema::hasTable('sm_message_optouts')) {
            Schema::create('sm_message_optouts', function (Blueprint $table): void {
                $table->increments('id');
                $table->integer('school_id')->unsigned()->default(1);
                $table->string('phone', 30);
                $table->string('channel', 12)->default('all');
                $table->string('reason', 255)->nullable();
                $table->timestamps();

                $table->index(['school_id', 'phone'], 'sm_message_optouts_school_phone');
                $table->foreign('school_id')->references('id')->on('sm_schools')->onDelete('cascade');
            });
        }

        if (! Schema::hasTable('sm_message_logs')) {
            Schema::create('sm_message_logs', function (Blueprint $table): void {
                $table->increments('id');
                $table->integer('school_id')->unsigned()->default(1);
                $table->string('template_key', 40);
                $table->string('channel', 12);
                $table->string('recipient_phone', 30)->nullable();
                $table->string('recipient_name', 120)->nullable();
                $table->integer('student_id')->unsigned()->nullable();
                $table->string('dedupe_key', 120)->nullable();
                $table->text('message')->nullable();
                $table->longText('context')->nullable();
                $table->string('status', 16)->default('queued');
                $table->string('block_reason', 40)->nullable();
                $table->integer('attempts')->default(0);
                $table->integer('max_attempts')->default(3);
                $table->decimal('cost', 10, 2)->default(0);
                $table->string('provider_message_id', 120)->nullable();
                $table->text('error')->nullable();
                $table->timestamp('next_retry_at')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();

                $table->index(['school_id', 'status'], 'sm_message_logs_school_status');
                $table->index(['school_id', 'dedupe_key'], 'sm_message_logs_school_dedupe');
                $table->index(['school_id', 'created_at'], 'sm_message_logs_school_created');
                $table->foreign('school_id')->references('id')->on('sm_schools')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sm_message_logs');
        Schema::dropIfExists('sm_message_optouts');
        Schema::dropIfExists('sm_message_templates');
        Schema::dropIfExists('sm_message_settings');
    }
};
