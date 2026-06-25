<?php

namespace App\Filament\Resources\VideoTaskFolderResource\Pages;

use App\Filament\Resources\VideoTaskFolderResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditVideoTaskFolder extends EditRecord
{
    protected static string $resource = VideoTaskFolderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->visible(fn (): bool => ! $this->getRecord()->videoTasks()->exists()),
        ];
    }
}
