<?php

namespace App\Services\MoorePark;

use App\Models\MoorePark\Utility;
use Illuminate\Validation\Rule;

class UtilityService
{
    public static function validationRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'is_variable_amount' => ['nullable', 'boolean'],
            'amount' => [
                'exclude_if:is_variable_amount,1',
                'nullable',
                'numeric',
                'min:0.01',
                'max:99999.99',
                Rule::requiredIf(function () {
                    return ! filter_var(request('is_variable_amount'), FILTER_VALIDATE_BOOLEAN);
                }),
            ],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function create(array $data): Utility
    {
        return Utility::create($this->normalize($data));
    }

    public function update(Utility $utility, array $data): Utility
    {
        $utility->update($this->normalize($data));

        return $utility;
    }

    public function delete(Utility $utility): void
    {
        $utility->delete();
    }

    protected function normalize(array $data): array
    {
        $isVariable = (bool) ($data['is_variable_amount'] ?? false);

        return [
            'name' => $data['name'],
            'is_variable_amount' => $isVariable,
            'amount' => $isVariable ? 0 : (float) ($data['amount'] ?? 0),
            'is_active' => (bool) ($data['is_active'] ?? false),
        ];
    }
}
