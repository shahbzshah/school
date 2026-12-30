<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2019_06_01_113053_create_sm_contact_pages_table extends Seeder
{
    public function run(): void
    {
            
                    DB::table('sm_contact_pages')->insert([
                        [
                            'title' => 'Contact Us',
                            'description' => 'Have any questions? We’d love to hear from you! Here’s how to get in touch with us.',
                            'image' => 'public/uploads/contactPage/contact.jpg',
                            'button_text' => 'Learn More About Us',
                            'button_url' => 'about',
                            'address' => 'Al Khuwair, Muscat, Oman',
                            'address_text' => 'Santa monica bullevard',
                            'phone' => '+96897002784',
                            'phone_text' => 'Mon to Fri 9am to 6 pm',
                            'email' => 'info@megahschool.com',
                            'email_text' => 'Send us your query anytime!',
                            'latitude' => '23.707310',
                            'longitude' => '90.415480',
                            'zoom_level' => 15,
                            'google_map_address' => 'Al Khuwair, Muscat, Oman',
                            'school_id' => 1,
                        ],
                    ]);
    }
}
