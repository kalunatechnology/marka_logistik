<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;

class UserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'email_verified_at' => 'nullable|date',
            'password' => 'required|string|min:8|confirmed',
            'phone_number' => 'required|string|max:20',
            'imgProfile' => 'nullable',
            'born_city' => 'required|string|max:255',
            'born_date' => 'required|date',
            'ktp_number' => 'required|string|max:255',
            'imgKtp' => 'nullable',
        ];
    }
}
