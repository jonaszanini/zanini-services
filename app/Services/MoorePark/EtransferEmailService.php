<?php

namespace App\Services\MoorePark;

use App\Models\MoorePark\EtransferEmail;

class EtransferEmailService
{
    public static function validationRules(): array
    {
        return [
            'label' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function create(array $data): EtransferEmail
    {
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        return EtransferEmail::create($data);
    }

    public function update(EtransferEmail $email, array $data): EtransferEmail
    {
        $data['is_active'] = (bool) ($data['is_active'] ?? false);
        $email->update($data);

        return $email;
    }

    public function delete(EtransferEmail $email): void
    {
        $email->delete();
    }
}
