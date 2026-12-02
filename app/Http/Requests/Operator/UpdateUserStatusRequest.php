<?php

namespace App\Http\Requests\Operator;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class UpdateUserStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $operator = $this->user();
        $target = $this->route('user');

        return $operator instanceof User
            && $operator->isOperator()
            && $target instanceof User
            && ! $target->isOperator()
            && $target->getKey() !== $operator->getKey();
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [];
    }
}
