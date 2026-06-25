<?php

namespace App\Filament\Resources\SharedAssetFolderResource\Pages;

use App\Filament\Resources\SharedAssetFolderResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSharedAssetFolder extends EditRecord
{
    protected static string $resource = SharedAssetFolderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->before(function (): void {
                    SharedAssetFolderResource::deleteAssetsBeforeDeleting($this->getRecord());
                })
                ->visible(fn (): bool => SharedAssetFolderResource::canDelete($this->getRecord())),
        ];
    }
}
