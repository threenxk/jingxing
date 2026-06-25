<?php

namespace App\Filament\Resources\SharedAssetFolderResource\Pages;

use App\Filament\Resources\SharedAssetFolderResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSharedAssetFolder extends CreateRecord
{
    protected static string $resource = SharedAssetFolderResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();

        return $data;
    }
}
