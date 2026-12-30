<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sm_mpesa_settings')) {
            Schema::create('sm_mpesa_settings', function (Blueprint $table): void {
                $table->increments('id');
                $table->integer('school_id')->unsigned()->unique();
                $table->string('shortcode', 20)->nullable();
                $table->string('shortcode_type', 10)->default('paybill');
                $table->text('consumer_key')->nullable();
                $table->text('consumer_secret')->nullable();
                $table->text('passkey')->nullable();
                $table->string('callback_token', 80)->nullable()->unique();
                $table->string('mode', 12)->default('sandbox');
                $table->tinyInteger('active_status')->default(0);
                $table->timestamps();

                $table->foreign('school_id')->references('id')->on('sm_schools')->onDelete('cascade');
            });
        }

        if (! Schema::hasTable('sm_mpesa_transactions')) {
            Schema::create('sm_mpesa_transactions', function (Blueprint $table): void {
                $table->increments('id');
                $table->integer('school_id')->unsigned()->default(1);
                $table->integer('mpesa_setting_id')->unsigned()->nullable();
                $table->integer('fm_fees_transaction_id')->unsigned()->nullable();
                $table->integer('student_id')->unsigned()->nullable();
                $table->integer('user_id')->unsigned()->nullable();
                $table->string('admission_no', 50)->nullable();
                $table->string('phone', 20)->nullable();
                $table->decimal('amount', 12, 2)->default(0);
                $table->decimal('balance_after', 12, 2)->nullable();
                $table->string('merchant_request_id', 80)->nullable();
                $table->string('checkout_request_id', 80)->nullable()->unique();
                $table->string('mpesa_receipt', 40)->nullable()->unique();
                $table->string('result_code', 10)->nullable();
                $table->text('result_desc')->nullable();
                $table->string('status', 20)->default('pending');
                $table->longText('stk_response')->nullable();
                $table->longText('raw_callback')->nullable();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();

                $table->index(['school_id', 'status']);
                $table->index('fm_fees_transaction_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sm_mpesa_transactions');
        Schema::dropIfExists('sm_mpesa_settings');
    }
};
