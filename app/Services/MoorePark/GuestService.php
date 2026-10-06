<?php

namespace App\Services\MoorePark;

use App\Models\MoorePark\Guest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class GuestService
{
    protected const PHOTO_DISK = 'public';
    protected const PHOTO_DIRECTORY = 'moore-park/photo-ids';

    public static function validationRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:190'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'photo_id' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:8192'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function create(array $data, ?UploadedFile $photo = null): Guest
    {
        $guest = new Guest();
        $guest->fill($this->withoutPhoto($data));

        if ($photo) {
            $guest->photo_id_path = $this->storePhoto($photo);
        }

        $guest->save();

        return $guest;
    }

    public function update(Guest $guest, array $data, ?UploadedFile $photo = null): Guest
    {
        $guest->fill($this->withoutPhoto($data));

        if ($photo) {
            $this->deletePhoto($guest->photo_id_path);
            $guest->photo_id_path = $this->storePhoto($photo);
        }

        $guest->save();

        return $guest;
    }

    /**
     * Delete a guest if they have no payment history, otherwise throw.
     */
    public function delete(Guest $guest): void
    {
        if ($guest->hasPaymentHistory()) {
            throw new \InvalidArgumentException(
                'Cannot delete a guest with payment history. Use archive instead.'
            );
        }

        $this->deletePhoto($guest->photo_id_path);
        $guest->delete();
    }

    public function archive(Guest $guest): void
    {
        $guest->archive();
    }

    public function unarchive(Guest $guest): void
    {
        $guest->unarchive();
    }

    protected function storePhoto(UploadedFile $photo): string
    {
        return $photo->store(self::PHOTO_DIRECTORY, self::PHOTO_DISK);
    }

    protected function deletePhoto(?string $path): void
    {
        if ($path) {
            Storage::disk(self::PHOTO_DISK)->delete($path);
        }
    }

    protected function withoutPhoto(array $data): array
    {
        unset($data['photo_id']);

        return $data;
    }
}
