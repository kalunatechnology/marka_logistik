<?php

namespace App\Http\Requests\Delivery\Pool;

use App\Models\DeliveryPool;
use Illuminate\Foundation\Http\FormRequest;

class CreatePoolRequest extends FormRequest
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
            'location_pool_id' => 'required|exists:location_pools,id',
            'pool_type' => 'required|in:keberangkatan,pool,pool_after_loading,loading,unloading,pulang',
            'order' => 'required|integer'
        ];
    }
}
