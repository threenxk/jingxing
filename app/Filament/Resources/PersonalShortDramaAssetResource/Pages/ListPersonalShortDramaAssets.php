<?php

namespace App\Filament\Resources\PersonalShortDramaAssetResource\Pages;

use App\Filament\Resources\PersonalShortDramaAssetResource;
use App\Models\SharedAsset;
use App\Models\SharedAssetFolder;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListPersonalShortDramaAssets extends ListRecords
{
    protected static string $resource = PersonalShortDramaAssetResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('上传素材')];
    }

    public function getTabs(): array
    {
        if (auth()->user()?->is_super_admin) {
            return $this->getSuperAdminTabs();
        }

        return $this->getCurrentUserFolderTabs();
    }

    /**
     * @return array<string, Tab>
     */
    private function getSuperAdminTabs(): array
    {
        $tabs = [
            'all' => Tab::make('全部')
                ->badge(SharedAsset::query()->personal()->count()),
        ];

        User::query()
            ->where('is_super_admin', false)
            ->orderBy('name')
            ->get()
            ->each(function (User $user) use (&$tabs): void {
                $tabs['user-' . $user->getKey()] = Tab::make($user->name)
                    ->badge(SharedAsset::query()->personalForUser($user->getKey())->count())
                    ->modifyQueryUsing(
                        fn (Builder $query): Builder => $query
                            ->where('uploaded_by', $user->getKey())
                            ->whereHas('folder', fn (Builder $query): Builder => $query->ownedBy($user->getKey())),
                    );
            });

        return $tabs;
    }

    /**
     * @return array<string, Tab>
     */
    private function getCurrentUserFolderTabs(): array
    {
        $userId = (int) auth()->id();

        $tabs = [
            'all' => Tab::make('全部')
                ->badge(SharedAsset::query()->personalForUser($userId)->count()),
        ];

        SharedAssetFolder::query()
            ->personal()
            ->ownedBy($userId)
            ->withCount(['assets' => fn (Builder $query): Builder => $query->where('uploaded_by', $userId)])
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
