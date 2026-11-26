<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreStudentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
{
    return $this->user()->hasRole('admin');
}

public function rules(): array
{
    return [
        'section_id'     => 'required|exists:sections,id',
        'admission_no'   => 'required|unique:students,admission_no',
        'first_name'     => 'required|string|max:100',
        'last_name'      => 'required|string|max:100',
        'date_of_birth'  => 'required|date|before:today',
        'gender'         => 'required|in:male,female',
        'guardian_name'  => 'required|string|max:150',
        'guardian_phone' => 'required|string|max:20',
        'address'        => 'nullable|string',
    ];
}
}
