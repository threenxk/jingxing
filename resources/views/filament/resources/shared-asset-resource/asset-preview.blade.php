<div style="display: grid; gap: 1.5rem;">
    <x-filament::section>
        <div style="display: grid; gap: 0.5rem; font-size: 0.875rem;">
            <div><strong>文件名：</strong>{{ $record->original_file_name ?: basename($record->file_path) }}</div>
            <div><strong>素材文件夹：</strong>{{ $record->folder?->name ?? '-' }}</div>
            <div><strong>上传人：</strong>{{ $record->uploader?->name ?? '-' }}</div>
            <div><strong>文件大小：</strong>{{ \App\Filament\Resources\SharedAssetResource::formatFileSize($record->file_size) }}</div>
            @if ($record->description)
                <div><strong>说明：</strong>{{ $record->description }}</div>
            @endif
        </div>
    </x-filament::section>

    <x-filament::section heading="素材预览">
        @if (! $fileExists)
            <div style="padding: 3rem 1rem; text-align: center; color: rgb(220 38 38);">
                素材文件不存在或已被移动。
            </div>
        @elseif ($previewType === 'image')
            <img
                src="{{ $fileUrl }}"
                alt="{{ $record->name }}"
                style="display: block; max-width: 100%; max-height: 75vh; margin: 0 auto; object-fit: contain;"
            >
        @elseif ($previewType === 'video')
            <video
                controls
                preload="metadata"
                style="display: block; width: 100%; max-height: 75vh; background: #000;"
            >
                <source src="{{ $fileUrl }}" type="{{ $record->mime_type }}">
                当前浏览器不支持播放此视频。
            </video>
        @elseif (in_array($previewType, ['pdf', 'text'], true))
            <iframe
                src="{{ $fileUrl }}"
                title="{{ $record->name }}"
                style="display: block; width: 100%; height: 75vh; border: 1px solid rgba(120, 120, 120, 0.25);"
            ></iframe>
        @else
            <div style="display: grid; justify-items: center; gap: 1rem; padding: 4rem 1rem; text-align: center;">
                <x-filament::icon icon="heroicon-o-document" style="width: 4rem; height: 4rem; color: rgb(113 113 122);" />
                <div>
                    <strong>{{ $record->original_file_name ?: $record->name }}</strong>
                    <p style="margin-top: 0.5rem; color: rgb(113 113 122);">
                        该文档类型暂不支持浏览器内预览，请下载后查看。
                    </p>
                </div>
                <x-filament::button
                    tag="a"
                    :href="$downloadUrl"
                    icon="heroicon-o-arrow-down-tray"
                >
                    下载原文件
                </x-filament::button>
            </div>
        @endif
    </x-filament::section>
</div>
