<?php

namespace App\Http\Requests\Delivery;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDeliveryRequest extends FormRequest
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
        return [
            'id' => 'required|exists:deliveries,id',
            'delivery_number' => 'required|unique:deliveries,delivery_number,' . $request['id'],
            'trailer_id' => 'required|exists:trailer_checks,id',
            'driver_id' => 'required|exists:drivers,id',
            'assistant_driver_id' => 'required|exists:drivers,id',
            'delivery_date' => 'required',
            'destionation_loading_id' => 'required|exists:location_pools,id',
            'estimation_to_loading' => 'required',
            'destionation_unloading_id' => 'required|exists:location_pools,id',
            'route_template' => 'required|in:template1,template2,custom'
        ];
    }
}
