<?php

namespace App\Http\Requests\Drivers;

use Illuminate\Foundation\Http\FormRequest;

class CreateRequest extends FormRequest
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
            'password' => 'required|string|min:8|confirmed',
            'phone_number' => 'required|string|max:20',
            'born_city' => 'required|string|max:255',
            'born_date' => 'required|date',
            'ktp_number' => 'required|string|max:255',
            'address' => 'required|string',
            'profile_path' => 'nullable|file|max:3072|mimes:jpg,jpeg,png',
            'photo_ktp_path' => 'nullable|file|max:3072|mimes:jpg,jpeg,png',

            // SIM
            'license_number' => 'required|string|max:255',
            'license_category' => 'required|in:A,B1,B2,C,D,A Umum,B1 Umum,B2 Umum',
            'license_expires' => 'required|date',
            'license_file' => 'required|file|max:3072|mimes:jpg,jpeg,png',
        ];
    }
}
