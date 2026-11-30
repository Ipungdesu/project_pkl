<?php

namespace App\Http\Requests\Operator;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdminRequest extends FormRequest
{
    protected $errorBag = 'createAdmin';

    public function authorize(): bool
    {
        return $this->user() instanceof User && $this->user()->isOperator();
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            '_form' => ['required', Rule::in(['create-admin'])],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'lowercase', 'max:255', 'unique:users,email'],
        ];
    }
}
