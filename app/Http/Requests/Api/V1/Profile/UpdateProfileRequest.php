<?php

namespace App\Http\Requests\Api\V1\Profile;

use App\Http\Requests\ApiBaseRequest;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends ApiBaseRequest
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
        $authUser = auth()->user();
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $authUser->id,
            'phone_number' => 'required|string|max:20',
            'born_city' => 'required|string|max:255',
            'born_date' => 'required|date',
            'ktp_number' => 'required|string|max:255',
            'address' => 'required|string',
        ];
    }
}
