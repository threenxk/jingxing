<?php

namespace App\Filament\Resources\PersonalShortDramaAssetResource\Pages;

use App\Filament\Resources\PersonalShortDramaAssetResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Storage;

class ViewPersonalShortDramaAsset extends ViewRecord
{
    protected static string $resource = PersonalShortDramaAssetResource::class;

    protected Width | string | null $maxContentWidth = Width::Full;

    public function getTitle(): string | Htmlable
    {
        return $this->getRecord()->name;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download')
                ->label('下载原文件')
                ->icon('heroicon-o-arrow-down-tray')
                ->url(fn (): string => route('shared-assets.download', $this->getRecord())),

            EditAction::make()
                ->visible(fn (): bool => PersonalShortDramaAssetResource::canEdit($this->getRecord())),
        ];
    }

    public function content(Schema $schema): Schema
    {
        $record = $this->getRecord();
        $disk = Storage::disk('public');

        return $schema->components([
            View::make('filament.resources.shared-asset-resource.asset-preview')
                ->viewData([
                    'record' => $record,
                    'previewType' => $record->previewType(),
                    'fileUrl' => $disk->url($record->file_path),
                    'fileExists' => $disk->exists($record->file_path),
                    'downloadUrl' => route('shared-assets.download', $record),
                ]),
        ]);
    }
}
