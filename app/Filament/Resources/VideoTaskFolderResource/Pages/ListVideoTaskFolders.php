<?php

namespace App\Filament\Resources\VideoTaskFolderResource\Pages;

use App\Filament\Resources\VideoTaskFolderResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListVideoTaskFolders extends ListRecords
{
    protected static string $resource = VideoTaskFolderResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
