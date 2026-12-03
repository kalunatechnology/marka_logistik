<?php

namespace App\Http\Requests\Api\V1\Delivery;

use App\Http\Requests\ApiBaseRequest;

class PictureOperatorRequest extends ApiBaseRequest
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
        $request = $this->request->all();


        $rules = [
            'pool_id' => 'required|exists:delivery_pools,id',
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'image_sjkb' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'is_another_operator' => 'required|boolean',
        ];

        if (isset($request['is_another_operator']) && $request['is_another_operator'] == true) {
            $rules['name'] = 'required|string';
        } else {
            $rules['operator_id'] = 'required|exists:users,id';
        }

        return $rules;
    }
}
