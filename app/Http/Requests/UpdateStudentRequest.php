<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole('admin');
    }

    public function rules(): array
    {
        return [
            'section_id'     => ['required', 'exists:sections,id'],
            'admission_no'   => [
                'required', 'string', 'max:50',
                // Ignore the current student so saving doesn't fail on its own number
                Rule::unique('students', 'admission_no')->ignore($this->route('student')),
            ],
            'first_name'     => ['required', 'string', 'max:100'],
            'last_name'      => ['required', 'string', 'max:100'],
            'date_of_birth'  => ['required', 'date', 'before:today'],
            'gender'         => ['required', 'in:male,female'],
            'guardian_name'  => ['required', 'string', 'max:150'],
            'guardian_phone' => ['required', 'string', 'max:20'],
            'address'        => ['nullable', 'string'],
            'status'         => ['required', 'in:active,graduated,transferred,suspended'],
        ];
    }
}