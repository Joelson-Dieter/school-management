<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTeacherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole('admin');
    }

    public function rules(): array
    {
        $teacher = $this->route('teacher');

        return [
            'name'          => ['required', 'string', 'max:150'],
            'email'         => [
                'required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($teacher->user_id),
            ],
            // Leave blank to keep the current password
            'password'      => ['nullable', 'string', 'min:8'],
            'staff_no'      => [
                'required', 'string', 'max:50',
                Rule::unique('teachers', 'staff_no')->ignore($teacher->id),
            ],
            'gender'        => ['required', 'in:male,female'],
            'phone'         => ['required', 'string', 'max:20'],
            'qualification' => ['nullable', 'string', 'max:255'],
            'hire_date'     => ['nullable', 'date', 'before_or_equal:today'],
            'address'       => ['nullable', 'string', 'max:500'],
            'status'        => ['required', 'in:active,on_leave,resigned'],
        ];
    }
}