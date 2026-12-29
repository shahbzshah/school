<?php

namespace App\View\Components;

use App\Models\SmCourse;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Course extends Component
{
    public $count;

    public $column;

    public $sorting;

    /**
     * Create a new component instance.
     */
    public function __construct($count = 3, $column = 4, $sorting = 'asc')
    {
        $this->count = $count;
        $this->column = $column;
        $this->sorting = $sorting;
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        $isRandom = ! in_array($this->sorting, ['asc', 'desc'], true);

        $loader = function () {
            $courses = SmCourse::query();
            $courses->where('school_id', app('school')->id)->with('courseCategory');
            if ($this->sorting === 'asc') {
                $courses->orderBy('id', 'asc');
            } elseif ($this->sorting === 'desc') {
                $courses->orderBy('id', 'desc');
            } else {
                $courses->inRandomOrder();
            }

            $courseCount = SmCourse::where('school_id', app('school')->id)->count();

            return ['courses' => $courses->take($this->count)->get(), 'courseCount' => $courseCount];
        };

        $data = $isRandom ? $loader() : frontendContentCache('course_'.$this->count.'_'.$this->sorting, 600, $loader);

        return view('components.'.activeTheme().'.course', $data);
    }
}
