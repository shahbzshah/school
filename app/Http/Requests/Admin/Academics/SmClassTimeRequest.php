<?php

namespace App\Http\Requests\Admin\Academics;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SmClassTimeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'period' => ['required', 'max:200', Rule::unique('sm_class_times', 'period')
                ->when(moduleStatusCheck('Branch'), function ($query) {
                    $query->where('branch_id', $this->branch_id);
                })
                ->ignore($this->id)],
            'start_time' => 'required|before:end_time',
            'is_break' => 'nullable',
            'end_time' => 'required',
        ];
    }
}
