<?php

use App\Models\SmCurrency;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSmCurrenciesTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {

        if (! Schema::hasTable('sm_currencies')) {
            Schema::create('sm_currencies', function (Blueprint $blueprint): void {
                $blueprint->increments('id');
                $blueprint->string('name')->nullable();
                $blueprint->string('code')->nullable();
                $blueprint->string('symbol')->nullable();
                // $table->string('symbol')->nullable()->collation('utf8mb4_unicode_ci');
                $blueprint->timestamps();
    
                $blueprint->string('currency_type', 2)->nullable()->default(2)->comments('C=code, S= symbol');
                $blueprint->string('currency_position', 2)->nullable()->default(2)->comments('S=suffix, P= prefix');
                $blueprint->boolean('space')->nullable()->default(true);
                $blueprint->integer('decimal_digit')->nullable();
                $blueprint->string('decimal_separator', 1)->nullable();
                $blueprint->string('thousand_separator')->nullable();
    
                $blueprint->integer('school_id')->nullable()->default(1)->unsigned();
                $blueprint->foreign('school_id')->references('id')->on('sm_schools')->onDelete('cascade');
                $blueprint->integer('academic_id')->nullable()->unsigned();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sm_currencies');
    }
}
