<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTeacherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole('admin');
    }

    public function rules(): array
    {
        return [
            'name'          => ['required', 'string', 'max:150'],
            'email'         => ['required', 'email', 'max:255', 'unique:users,email'],
            'password'      => ['required', 'string', 'min:8'],
            'staff_no'      => ['required', 'string', 'max:50', 'unique:teachers,staff_no'],
            'gender'        => ['required', 'in:male,female'],
            'phone'         => ['required', 'string', 'max:20'],
            'qualification' => ['nullable', 'string', 'max:255'],
            'hire_date'     => ['nullable', 'date', 'before_or_equal:today'],
            'address'       => ['nullable', 'string', 'max:500'],
            'status'        => ['required', 'in:active,on_leave,resigned'],
        ];
    }
}