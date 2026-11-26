<?php

namespace App\Http\Requests\Operator;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexAuditRequest extends FormRequest
{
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
            'time' => ['nullable', Rule::in(['all', '1h', 'today', '7d'])],
            'category' => ['nullable', Rule::in(['auth', 'security', 'application', 'document', 'admin'])],
            'search' => ['nullable', 'string', 'max:255'],
        ];
    }
}
