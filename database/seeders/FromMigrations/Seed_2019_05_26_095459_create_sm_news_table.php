<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\SmNews;
use Illuminate\Support\Facades\Schema;

class Seed_2019_05_26_095459_create_sm_news_table extends Seeder
{
    public function run(): void
    {
            
            
                    $i = 1;
                    $cid = [1, 1, 1, 1, 2, 2, 2, 2, 3, 3, 3, 3];
                    foreach (array_keys(range(1, 12)) as $key) {
                        $storeData = new SmNews();
                        if ($key === 0) {
                            $storeData->news_title = 'Digital Transformation in Education: Megah School Paving the Way';
                            $storeData->news_body = "As the education landscape continues to evolve, Megah School remains at the forefront of digital transformation. In this blog post, we explore how Megah School's innovative school management system is not just adapting to change but actively shaping the future of education. From online assessments to parent-teacher communication tools, discover the key elements driving this digital revolution in schools.";
                        } elseif ($key === 1) {
                            $storeData->news_title = 'Success Stories: How Megah School ERP Empowers Schools Worldwide';
                            $storeData->news_body = "In this blog series, we highlight success stories from schools around the globe that have embraced Megah School's school management system. From improving communication between stakeholders to boosting overall efficiency, these stories provide insights into the transformative impact of Megah School's technology. Join us in celebrating the achievements of schools that have elevated their educational experience with Megah School.";
                        } elseif ($key === 2) {
                            $storeData->news_title = 'Megah School Launches Enhanced Features for a Seamless School Year';
                            $storeData->news_body = 'In a recent update, Megah School, the leading school management system provider, unveiled a set of enhanced features aimed at optimizing administrative processes and fostering a smoother school year. From streamlined enrollment procedures to advanced reporting tools, schools can now benefit from an even more comprehensive and user-friendly platform. Read more to discover how these updates can positively impact your institution.';
                        } else {
                            $storeData->news_title = fake()->text(40);
                            $storeData->news_body = fake()->text(500);
                        }
            
                        $storeData->view_count = fake()->randomDigit;
                        $storeData->active_status = 1;
                        $storeData->image = 'public/uploads/news/news'.$i.'.jpg';
                        $storeData->publish_date = '2019-06-02';
                        $storeData->category_id = $cid[$i - 1];
                        $storeData->order = $i++;
                        $storeData->created_at = date('Y-m-d h:i:s');
                        $storeData->save();
                    }
    }
}
