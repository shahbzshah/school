<?php

use App\Models\SmsTemplate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sm_events', function (Blueprint $blueprint): void {
            if (! Schema::hasColumn('sm_events', 'role_ids')) {
                $blueprint->text('role_ids')->nullable();
            }

            if (! Schema::hasColumn('sm_events', 'url')) {
                $blueprint->text('url')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_menus');
    }
};
