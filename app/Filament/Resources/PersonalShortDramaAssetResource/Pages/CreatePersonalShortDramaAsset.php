<?php

namespace App\Filament\Resources\PersonalShortDramaAssetResource\Pages;

use App\Filament\Resources\PersonalShortDramaAssetResource;
use App\Filament\Resources\SharedAssetResource;
use App\Models\SharedAsset;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class CreatePersonalShortDramaAsset extends CreateRecord
{
    protected static string $resource = PersonalShortDramaAssetResource::class;

    protected static bool $canCreateAnother = false;

    protected Width | string | null $maxContentWidth = Width::Full;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Select::make('shared_asset_folder_id')
                    ->label('素材文件夹')
                    ->options(fn (): array => PersonalShortDramaAssetResource::personalFolderOptions())
                    ->searchable()
                    ->preload()
                    ->live()
                    ->required()
                    ->validationMessages([
                        'required' => '请选择素材文件夹',
                    ])
                    ->columnSpanFull(),

                FileUpload::make('file_path')
                    ->label('素材文件')
                    ->extraAttributes(['class' => 'shared-asset-upload-grid'])
                    ->disk('public')
                    ->directory(fn (Get $get): string => sprintf(
                        'shared-assets/%s/%s',
                        $get('shared_asset_folder_id') ?: 'pending',
                        now()->format('Y/m'),
                    ))
                    ->visibility('public')
                    ->acceptedFileTypes(SharedAssetResource::acceptedMimeTypes())
                    ->maxSize((int) config('video.upload_max_kb', 512000))
                    ->helperText('单个文件最大 500MB，可一次上传多个文件。')
                    ->validationMessages([
                        'max' => '素材文件不能超过 500MB。',
                    ])
                    ->multiple()
                    ->panelLayout('grid')
                    ->itemPanelAspectRatio(16 / 9)
                    ->storeFileNamesIn('original_file_name')
                    ->downloadable()
                    ->openable()
                    ->required()
                    ->columnSpanFull(),

                Textarea::make('description')
                    ->label('说明')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $paths = $this->normalizeFilePaths($data['file_path'] ?? []);
        $originalNames = $this->normalizeOriginalFileNames($data['original_file_name'] ?? [], $paths);

        $records = collect($paths)
            ->map(fn (string $path): SharedAsset => $this->createPersonalAsset(
                $data,
                $path,
                $originalNames[$path] ?? basename($path),
            ));

        return $records->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $asset
     */
    private function createPersonalAsset(array $asset, string $path, string $originalName): SharedAsset
    {
        $disk = Storage::disk('public');
        $mime = $disk->mimeType($path);

        return SharedAsset::create([
            'shared_asset_folder_id' => (int) $asset['shared_asset_folder_id'],
            'uploaded_by' => auth()->id(),
            'name' => pathinfo($originalName, PATHINFO_FILENAME),
            'description' => $asset['description'] ?? null,
            'file_path' => $path,
            'original_file_name' => $originalName,
            'mime_type' => $mime,
            'file_size' => $disk->size($path),
            'asset_type' => SharedAsset::typeFromMime($mime),
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function normalizeFilePaths(mixed $state): array
    {
        return collect(is_array($state) ? $state : [$state])
            ->filter(fn (mixed $path): bool => is_string($path) && filled($path))
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $paths
     * @return array<string, string>
     */
    private function normalizeOriginalFileNames(mixed $state, array $paths): array
    {
        if (is_string($state) && filled($state)) {
            return [$paths[0] ?? '' => $state];
        }

        if (! is_array($state)) {
            return [];
        }

        $names = [];
        $indexedNames = array_values($state);

        foreach ($paths as $index => $path) {
            $keyedName = $state[$path] ?? null;
            $indexedName = $indexedNames[$index] ?? null;

            $names[$path] = is_string($keyedName) && filled($keyedName)
                ? $keyedName
                : (is_string($indexedName) && filled($indexedName) ? $indexedName : basename($path));
        }

        return $names;
    }

    protected function getRedirectUrl(): string
    {
        return PersonalShortDramaAssetResource::getUrl('index');
    }
}
