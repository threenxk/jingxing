<?php

namespace App\Filament\Resources\SharedAssetResource\Pages;

use App\Filament\Resources\SharedAssetResource;
use App\Models\SharedAsset;
use App\Models\SharedAssetFolder;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListSharedAssets extends ListRecords
{
    protected static string $resource = SharedAssetResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('上传素材')];
    }

    public function getTabs(): array
    {
        $tabs = [
            'all' => Tab::make('全部')
                ->badge(SharedAsset::query()->shared()->count()),
        ];

        SharedAssetFolder::query()
            ->shared()
            ->withCount(['assets' => fn (Builder $query): Builder => $query->shared()])
            ->orderBy('name')
            ->get()
            ->each(function (SharedAssetFolder $folder) use (&$tabs): void {
                $tabs['folder-' . $folder->getKey()] = Tab::make($folder->name)
                    ->badge($folder->assets_count)
                    ->modifyQueryUsing(
                        fn (Builder $query): Builder => $query->where('shared_asset_folder_id', $folder->getKey()),
                    );
            });

        return $tabs;
    }

    public function getDefaultActiveTab(): string | int | null
    {
        return 'all';
    }
}
