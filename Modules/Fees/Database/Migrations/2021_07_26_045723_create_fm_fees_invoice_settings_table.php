<?php

use App\Models\SmSchool;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Modules\Fees\Entities\FmFeesInvoiceSettings;
use Modules\RolePermission\Entities\InfixModuleInfo;

class CreateFmFeesInvoiceSettingsTable extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('fm_fees_invoice_settings')) {
            Schema::create('fm_fees_invoice_settings', function (Blueprint $blueprint): void {
                $blueprint->id();
                $blueprint->text('invoice_positions')->nullable();
                $blueprint->string('uniq_id_start')->nullable();
                $blueprint->string('prefix')->nullable();
                $blueprint->integer('class_limit')->nullable();
                $blueprint->integer('section_limit')->nullable();
                $blueprint->integer('admission_limit')->nullable();
                $blueprint->string('weaver')->nullable();
                $blueprint->integer('school_id')->nullable();
                $blueprint->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('fm_fees_invoice_settings');
    }
}
