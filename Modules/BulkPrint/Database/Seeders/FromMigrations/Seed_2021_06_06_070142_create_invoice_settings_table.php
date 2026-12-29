<?php

namespace Modules\BulkPrint\Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\SmLanguagePhrase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Modules\BulkPrint\Entities\InvoiceSetting;
use Modules\RolePermission\Entities\InfixModuleInfo;
use Modules\RolePermission\Entities\InfixPermissionAssign;

class Seed_2021_06_06_070142_create_invoice_settings_table extends Seeder
{
    public function run(): void
    {
            
            
                    try {
                        // code...
                        $invoiceSetting = new InvoiceSetting;
                        $invoiceSetting->per_th = 2;
                        $invoiceSetting->prefix = 'SPN';
                        $invoiceSetting->save();
            
                        $d = [
                            [0, 'bulk_print', 'Bulk Print', 'Bulk Print', 'বাল্ক প্রিন্ট', 'Bulk Print'],
                            [0, 'fees_invoice_settings', 'Fees invoice Settings', 'Fees invoice Settings', 'ফি চালানের সেটিংস', 'Fees invoice Settings'],
                            [0, 'fees_invoice_bulk_print', 'Fees invoice Bulk Print', 'Fees invoice Bulk Print', 'ফি চালানের বাল্ক প্রিন্ট', 'Fees invoice Bulk Print'],
                            [0, 'payroll_bulk_print', 'Payroll Bulk Print', 'Payroll Bulk Print', 'পেওরোল বাল্ক প্রিন্ট', 'Payroll Bulk Print'],
                            [0, 'bulk', 'Bulk', 'Bulk', 'বাল্ক', 'Bulk'],
                            [0, 'per', 'Per', 'Per', 'প্রতি', 'Per'],
                            [0, 'part', 'Part', 'Part', 'অংশ', 'Part'],
                            [0, 'is_showing', 'Is Showing', 'Is Showing', 'দেখাচছ', 'Is Showing'],
                            [0, 'format_standard_three_character', 'Standard Format 3 Character', 'Standard Format 3 Character', 'স্ট্যান্ডার্ড ফরমেট ৩ ক্যারেক্টার', 'Standard Format 3 Character'],
                            [0, 'prefix', 'Prefix', 'Prefix', 'প্রারম্ভে স্থাপন করা', 'Prefix'],
                            [0, 'staff_id_card', 'Staff ID Card', 'Credencial de personaro', 'কর্মী আইডি কার্ড', 'Carde didentité personnelle'],
            
                        ];
                        foreach ($d as $row) {
                            $s = SmLanguagePhrase::where('default_phrases', trim($row[1]))->first();
                            if (empty($s)) {
                                $s = new SmLanguagePhrase();
                            }
            
                            $s->modules = $row[0];
                            $s->default_phrases = trim($row[1]);
                            $s->en = trim($row[2]);
                            $s->es = trim($row[3]);
                            $s->bn = trim($row[4]);
                            $s->fr = trim($row[5]);
                            $s->save();
                        }
            
                        $admins = [920, 921, 922, 923, 924, 925, 926];
            
                        foreach ($admins as $admin) {
                            $check = InfixModuleInfo::find($admin);
                            if ($check) {
            
                                $permission = new InfixPermissionAssign();
                                $permission->module_id = $admin;
                                $permission->module_info = InfixModuleInfo::find($admin)->name;
                                $permission->role_id = 5;
                                $permission->save();
                            }
                        }
            
                    } catch (Throwable $throwable) {
            
                        Log::info($throwable);
                    }
    }
}
