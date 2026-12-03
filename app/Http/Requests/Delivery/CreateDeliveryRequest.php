<?php

namespace App\Http\Requests\Delivery;

use Illuminate\Foundation\Http\FormRequest;

class CreateDeliveryRequest extends FormRequest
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
        $isCustomRoute = filter_var($request['is_custom_route'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $rules = [
            'delivery_number' => 'nullable|unique:deliveries,delivery_number',
            'trailer_id' => 'required',
            'trailer_check_id' => 'nullable|exists:trailer_checks,id',
            'driver_id' => 'required|exists:drivers,id',
            'assistant_driver_id' => 'nullable|exists:drivers,id|different:driver_id',
            'delivery_date' => 'required',
            'destionation_loading_id' => $isCustomRoute ? 'nullable|exists:location_pools,id' : 'required|exists:location_pools,id',
            'estimation_to_loading' => 'required',
            'destionation_unloading_id' => $isCustomRoute ? 'nullable|exists:location_pools,id' : 'required|exists:location_pools,id',
            'is_custom_route' => 'required|boolean',
            'operation_profile' => 'nullable|string',
            'operation_profile_code' => 'nullable|exists:operation_profiles,code',
            'trip_type' => 'nullable|in:round_trip,one_way,backhaul',
            'route_template_id' => 'nullable|exists:route_templates,id',
        ];

        if ($isCustomRoute) {
            $rules['custom_pool'] = 'required|array';
            $rules['custom_pool.*.location_pool_id'] = 'nullable|exists:location_pools,id';
            $rules['custom_pool.*.pool_type'] = 'required|in:keberangkatan,pool,pool_after_loading,loading,unloading,pulang';
            $rules['custom_pool.*.planned_arrival_at'] = 'nullable|date';
        } else {
            $rules['route_template'] = 'required_without:route_template_id';
        }

        return  $rules;
    }

    public function messages()
    {
        return [
            'custom_pool.required' => 'Custom route is required',
            'custom_pool.*.location_pool_id.required' => 'Location pool is required',
            'custom_pool.*.location_pool_id.exists' => 'Location pool is not exists',
            'custom_pool.*.pool_type.required' => 'Pool type is required',
            'custom_pool.*.pool_type.in' => 'Pool type is invalid',
            'route_template.required' => 'Route template is required',
            'route_template.in' => 'Route template is invalid',
        ];
    }
}
