<?php

namespace Database\Factories;

use App\Models\Model;
use App\Models\SmStudent;
use Illuminate\Database\Eloquent\Factories\Factory;

class SmStudentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array
     */
    public $i = 1;

    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = SmStudent::class;

    public function definition()
    {
        $first_name = $this->faker->firstName($gender = 'male' | 'female');
        $last_name = $this->faker->lastName;

        $i = $this->i++;

        return [
            'admission_no' => $this->faker->numberBetween($min = 10000, $max = 90000),
            'roll_no' => $this->faker->numberBetween($min = 10000, $max = 90000),
            'academic_id' => 1,
            'student_category_id' => null,
            'session_id' => null,
            'caste' => 'Asian',
            'bloodgroup_id' => null,
            // transport section
            'religion_id' => null,
            'height' => 56,
            'weight' => 45,
            'dormitory_id' => null,
            'room_id' => null,
            // 'route_list_id'           => 1,
            'vechile_id' => null,

            'first_name' => $first_name,
            'last_name' => $last_name,
            'full_name' => $first_name.' '.$last_name,

            'date_of_birth' => $this->faker->date($format = 'Y-m-d', $max = 'now'),
            'admission_date' => $this->faker->date($format = 'Y-m-d', $max = 'now'),

            'gender_id' => null,
            'role_id' => 2,
            'email' => 'student_'.uniqid().'@megahent.com',
            'mobile' => '+8801234567'.$i,
            'bank_account_no' => '+8801234567'.$i,

            'bank_name' => 'DBBL',
            'current_address' => 'Bangladesh',
            'previous_school_details' => 'Bangladesh',
            'aditional_notes' => 'Bangladesh',

            'permanent_address' => 'Bangladesh',
            'created_at' => date('Y-m-d h:i:s'),
        ];
    }
}
