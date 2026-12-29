<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\SmStudentCertificate;
use Illuminate\Support\Facades\Schema;

class Seed_2019_02_16_082050_create_sm_student_certificates_table extends Seeder
{
    public function run(): void
    {
            
            
                    $smStudentCertificate = new SmStudentCertificate();
                    $smStudentCertificate->name = 'Certificate in Technical Communication (PCTC)';
                    $smStudentCertificate->header_left_text = 'Since 2020';
                    $smStudentCertificate->date = '2020-05-17';
                    $smStudentCertificate->body = "Earning my UCR Extension professional certificate is one of the most beneficial things I've done for my career. Before even completing the program, I was contacted twice by companies who were interested in hiring me as a technical writer. This program helped me reach my career goals in a very short time";
                    $smStudentCertificate->footer_left_text = 'Advisor Signature';
                    $smStudentCertificate->footer_center_text = 'Instructor Signature';
                    $smStudentCertificate->footer_right_text = 'Principale Signature';
                    $smStudentCertificate->student_photo = 0;
                    $smStudentCertificate->body_font_family = 'Arial';
                    $smStudentCertificate->body_font_size = '2em';
                    $smStudentCertificate->file = 'public/uploads/certificate/c.jpg';
                    $smStudentCertificate->save();
    }
}
