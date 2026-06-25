<?php

namespace App\Filament\Resources\SharedAssetResource\Pages;

use App\Filament\Resources\SharedAssetResource;
use App\Models\SharedAsset;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Storage;

class EditSharedAsset extends EditRecord
{
    protected static string $resource = SharedAssetResource::class;

    private ?string $oldFilePath = null;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->visible(fn (): bool => SharedAssetResource::canDelete($this->getRecord())),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $path = (string) $data['file_path'];
        $this->oldFilePath = $this->getRecord()->file_path;

        if ($path === $this->oldFilePath) {
            return $data;
        }

        $disk = Storage::disk('public');
        $mime = $disk->mimeType($path);

        $data['mime_type'] = $mime;
        $data['file_size'] = $disk->size($path);
        $data['asset_type'] = SharedAsset::typeFromMime($mime);

        return $data;
    }

    protected function afterSave(): void
    {
        if ($this->oldFilePath && $this->oldFilePath !== $this->getRecord()->file_path) {
            Storage::disk('public')->delete($this->oldFilePath);
        }
    }
}
