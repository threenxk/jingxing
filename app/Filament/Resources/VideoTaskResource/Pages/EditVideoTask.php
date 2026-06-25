<?php

namespace App\Filament\Resources\VideoTaskResource\Pages;

use App\Filament\Resources\VideoTaskResource;
use App\Services\VideoDurationProbe;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class EditVideoTask extends EditRecord
{
    protected static string $resource = VideoTaskResource::class;

    protected Width | string | null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $disk = Storage::disk('public');
        $filePath = (string) $data['file_path'];
        $fileChanged = $filePath !== $this->getRecord()->file_path;

        if ($fileChanged) {
            $absolutePath = $disk->path($filePath);
            $probedDuration = app(VideoDurationProbe::class)->durationInSeconds($absolutePath);

            if (! $probedDuration) {
                throw ValidationException::withMessages([
                    'data.file_path' => '无法自动读取视频时长，请检查 ffprobe 是否可用或更换视频文件。',
                ]);
            }

            $data['duration_seconds'] = $probedDuration;
            $data['duration_source'] = 'ffprobe';
            $data['mime_type'] = $disk->mimeType($filePath);
            $data['file_size'] = $disk->size($filePath);
        } else {
            $data['duration_seconds'] = $this->getRecord()->duration_seconds;
            $data['duration_source'] = $this->getRecord()->duration_source;
        }

        return $data;
    }
}
