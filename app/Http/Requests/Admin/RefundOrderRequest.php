<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\RejectsUnknownFields;
use Illuminate\Foundation\Http\FormRequest;

class RefundOrderRequest extends FormRequest
{
    use RejectsUnknownFields;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $order = $this->route('order');
        $max = is_object($order) ? max(0.01, (float) $order->grand_total) : 99999999.99;

        return [
            'amount' => ['required', 'numeric', 'min:0.01', 'max:'.$max],
            'reason' => ['required', 'string', 'max:500'],
            'confirm_refund' => ['accepted'],
        ];
    }
}
