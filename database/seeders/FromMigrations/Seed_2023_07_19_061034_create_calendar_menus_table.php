<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\SmsTemplate;
use Illuminate\Support\Facades\Schema;

class Seed_2023_07_19_061034_create_calendar_menus_table extends Seeder
{
    public function run(): void
    {
        $calendarMenus = [
                    'academic-calendar' => [
                        'module' => null,
                        'sidebar_menu' => 'communicate',
                        'name' => 'Calendar',
                        'lang_name' => 'communicate.calendar',
                        'icon' => null,
                        'svg' => null,
                        'route' => 'academic-calendar',
                        'parent_route' => 'communicate',
                        'is_admin' => 1,
                        'is_teacher' => 0,
                        'is_student' => 0,
                        'is_parent' => 0,
                        'position' => 0,
                        'is_saas' => 0,
                        'is_menu' => 1,
                        'status' => 1,
                        'menu_status' => 1,
                        'relate_to_child' => 0,
                        'alternate_module' => null,
                        'permission_section' => 0,
                        'user_id' => null,
                        'type' => 2,
                        'old_id' => 291,
                        'child' => [
                            'academic-calendar-settings-view' => [
                                'module' => null,
                                'sidebar_menu' => null,
                                'name' => 'Calendar Settings View',
                                'lang_name' => 'calendar_settings_view',
                                'icon' => null,
                                'svg' => null,
                                'route' => 'academic-calendar-settings-view',
                                'parent_route' => 'academic-calendar',
                                'is_admin' => 1,
                                'is_teacher' => 0,
                                'is_student' => 0,
                                'is_parent' => 0,
                                'position' => 1,
                                'is_saas' => 0,
                                'is_menu' => null,
                                'status' => 1,
                                'menu_status' => 1,
                                'relate_to_child' => 0,
                                'alternate_module' => null,
                                'permission_section' => 0,
                                'user_id' => null,
                                'type' => 3,
                                'old_id' => 88,
                            ],
                            'store-academic-calendar-settings' => [
                                'module' => null,
                                'sidebar_menu' => null,
                                'name' => 'Calendar Settings',
                                'lang_name' => 'calendar_settings',
                                'icon' => null,
                                'svg' => null,
                                'route' => 'store-academic-calendar-settings',
                                'parent_route' => 'academic-calendar',
                                'is_admin' => 1,
                                'is_teacher' => 0,
                                'is_student' => 0,
                                'is_parent' => 0,
                                'position' => 1,
                                'is_saas' => 0,
                                'is_menu' => null,
                                'status' => 1,
                                'menu_status' => 1,
                                'relate_to_child' => 0,
                                'alternate_module' => null,
                                'permission_section' => 0,
                                'user_id' => null,
                                'type' => 3,
                                'old_id' => 88,
                            ],
                        ],
                    ],
                ];

        $studentParentMenus = [
                    'academic-calendar' => [
                        'module' => null,
                        'sidebar_menu' => null,
                        'name' => 'Calendar',
                        'lang_name' => 'communicate.calendar',
                        'icon' => 'flaticon-poster',
                        'svg' => null,
                        'route' => 'academic-calendar',
                        'parent_route' => null,
                        'is_admin' => 0,
                        'is_teacher' => 0,
                        'is_student' => 1,
                        'is_parent' => 1,
                        'position' => 16,
                        'is_saas' => 0,
                        'is_menu' => 1,
                        'status' => 1,
                        'menu_status' => 1,
                        'relate_to_child' => 0,
                        'alternate_module' => null,
                        'permission_section' => 0,
                        'user_id' => null,
                        'type' => 1,
                        'old_id' => 48,
                    ],
                ];

        $homeworkReportMenus = [
                    'homework-report' => [
                        'module' => null,
                        'sidebar_menu' => 'homework',
                        'name' => 'Homework Report',
                        'lang_name' => 'homework.homework_report',
                        'icon' => null,
                        'svg' => null,
                        'route' => 'homework-report',
                        'parent_route' => 'homework',
                        'is_admin' => 1,
                        'is_teacher' => 0,
                        'is_student' => 0,
                        'is_parent' => 0,
                        'position' => 0,
                        'is_saas' => 0,
                        'is_menu' => 1,
                        'status' => 1,
                        'menu_status' => 1,
                        'relate_to_child' => 0,
                        'alternate_module' => null,
                        'permission_section' => 0,
                        'user_id' => null,
                        'type' => 2,
                        'old_id' => 284,
                        'child' => [
                            'view-homework-report' => [
                                'module' => null,
                                'sidebar_menu' => null,
                                'name' => 'View',
                                'lang_name' => null,
                                'icon' => null,
                                'svg' => null,
                                'route' => 'view-homework-report',
                                'parent_route' => 'homework-report',
                                'is_admin' => 1,
                                'is_teacher' => 0,
                                'is_student' => 0,
                                'is_parent' => 0,
                                'position' => 0,
                                'is_saas' => 0,
                                'is_menu' => 0,
                                'status' => 1,
                                'menu_status' => 1,
                                'relate_to_child' => 0,
                                'alternate_module' => null,
                                'permission_section' => 0,
                                'user_id' => null,
                                'type' => 3,
                                'old_id' => 285,
                            ],
                            'homework-report-search' => [
                                'module' => null,
                                'sidebar_menu' => null,
                                'name' => 'Search',
                                'lang_name' => null,
                                'icon' => null,
                                'svg' => null,
                                'route' => 'homework-report-search',
                                'parent_route' => 'homework-report',
                                'is_admin' => 1,
                                'is_teacher' => 0,
                                'is_student' => 0,
                                'is_parent' => 0,
                                'position' => 0,
                                'is_saas' => 0,
                                'is_menu' => 0,
                                'status' => 1,
                                'menu_status' => 1,
                                'relate_to_child' => 0,
                                'alternate_module' => null,
                                'permission_section' => 0,
                                'user_id' => null,
                                'type' => 3,
                                'old_id' => 285,
                            ],
                        ],
                    ],
                ];

        foreach ($calendarMenus as $calendarMenu) {
                    storePermissionData($calendarMenu);
                }

        foreach ($studentParentMenus as $studentParentMenu) {
                    storePermissionData($studentParentMenu);
                }

        foreach ($homeworkReportMenus as $homeworkReportMenu) {
                    storePermissionData($homeworkReportMenu);
                }

    }
}
