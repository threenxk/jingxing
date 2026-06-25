<?php

namespace App\Filament\Resources\SharedAssetFolderResource\Pages;

use App\Filament\Resources\SharedAssetFolderResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSharedAssetFolders extends ListRecords
{
    protected static string $resource = SharedAssetFolderResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('新建文件夹')];
    }
}
