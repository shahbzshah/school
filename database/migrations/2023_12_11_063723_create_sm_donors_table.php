<?php

use App\Models\SmBaseSetup;
use App\Models\SmDonor;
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
        if (! Schema::hasTable('sm_donors')) {
            Schema::create('sm_donors', function (Blueprint $blueprint): void {
                $blueprint->id();
                $blueprint->string('full_name', 200)->nullable();
                $blueprint->string('profession', 200)->nullable();
                $blueprint->date('date_of_birth')->nullable();
                $blueprint->string('email', 200)->nullable();
                $blueprint->string('mobile', 200)->nullable();
                $blueprint->string('photo')->nullable();
                $blueprint->string('age', 200)->nullable();
                $blueprint->string('current_address', 500)->nullable();
                $blueprint->string('permanent_address', 500)->nullable();
                $blueprint->tinyInteger('show_public')->default(1);
                $blueprint->text('custom_field')->nullable();
                $blueprint->string('custom_field_form_name')->nullable();
                $blueprint->timestamps();
    
                $blueprint->integer('bloodgroup_id')->nullable()->unsigned();
                $blueprint->foreign('bloodgroup_id')->references('id')->on('sm_base_setups')->onDelete('set null');
    
                $blueprint->integer('religion_id')->nullable()->unsigned();
                $blueprint->foreign('religion_id')->references('id')->on('sm_base_setups')->onDelete('set null');
    
                $blueprint->integer('gender_id')->nullable()->unsigned();
                $blueprint->foreign('gender_id')->references('id')->on('sm_base_setups')->onDelete('set null');
    
                $blueprint->integer('school_id')->nullable()->default(1)->unsigned();
                $blueprint->foreign('school_id')->references('id')->on('sm_schools')->onDelete('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sm_donors');
    }
};
