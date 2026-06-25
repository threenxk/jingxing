<?php

namespace App\Filament\Resources\VideoTaskResource\Widgets;

use App\Filament\Resources\VideoTaskResource\Pages\ListVideoTasks;
use App\Models\VideoTask;
use Filament\Widgets\Concerns\InteractsWithPageTable;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class VideoTaskStats extends StatsOverviewWidget
{
    use InteractsWithPageTable;

    protected function getStats(): array
    {
        $todayQuery = $this->getPageTableQuery()
            ->whereDate('uploaded_at', today());

        $todayCount = (clone $todayQuery)->count();
        $todayDuration = (int) (clone $todayQuery)->sum('duration_seconds');

        return [
            Stat::make('今日上传数量', $todayCount),
            Stat::make('今日总时长', VideoTask::formatDuration($todayDuration)),
        ];
    }

    protected function getTablePage(): string
    {
        return ListVideoTasks::class;
    }
}
