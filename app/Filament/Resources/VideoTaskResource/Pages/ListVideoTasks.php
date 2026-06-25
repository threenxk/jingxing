<?php

namespace App\Filament\Resources\VideoTaskResource\Pages;

use App\Filament\Resources\VideoTaskResource;
use App\Filament\Resources\VideoTaskResource\Widgets\VideoTaskStats;
use App\Models\User;
use App\Models\VideoTask;
use Filament\Actions\CreateAction;
use Filament\Pages\Concerns\ExposesTableToWidgets;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListVideoTasks extends ListRecords
{
    use ExposesTableToWidgets;

    protected static string $resource = VideoTaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            VideoTaskStats::class,
        ];
    }

    public function getTabs(): array
    {
        if (! auth()->user()?->is_super_admin) {
            return [];
        }

        $tabs = [
            'all' => Tab::make('全部')
                ->badge(VideoTask::query()->whereDate('uploaded_at', today())->count()),
        ];

        User::query()
            ->withCount([
                'videoTasks' => fn (Builder $query): Builder => $query->whereDate('uploaded_at', today()),
            ])
            ->orderBy('name')
            ->get()
            ->each(function (User $user) use (&$tabs): void {
                $tabs['user-' . $user->getKey()] = Tab::make($user->name)
                    ->badge($user->video_tasks_count)
                    ->modifyQueryUsing(
                        fn (Builder $query): Builder => $query->where('user_id', $user->getKey()),
                    );
            });

        return $tabs;
    }

    public function getDefaultActiveTab(): string | int | null
    {
        return auth()->user()?->is_super_admin ? 'all' : null;
    }
}
