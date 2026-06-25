<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VideoTask extends Model
{
    /** @use HasFactory<\Illuminate\Database\Eloquent\Factories\Factory<static>> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'video_task_folder_id',
        'title',
        'file_path',
        'original_file_name',
        'mime_type',
        'file_size',
        'duration_seconds',
        'duration_source',
        'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'uploaded_at' => 'datetime',
            'duration_seconds' => 'integer',
            'file_size' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<VideoTaskFolder, $this>
     */
    public function folder(): BelongsTo
    {
        return $this->belongsTo(VideoTaskFolder::class, 'video_task_folder_id');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeUploadedOn(Builder $query, string $date): Builder
    {
        return $query->whereDate('uploaded_at', $date);
    }

    public static function formatDuration(?int $seconds): string
    {
        $seconds = max(0, (int) $seconds);

        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $remainingSeconds = $seconds % 60;

        if ($hours > 0) {
            return sprintf('%d:%02d:%02d', $hours, $minutes, $remainingSeconds);
        }

        return sprintf('%02d:%02d', $minutes, $remainingSeconds);
    }

    public static function titleFromFileName(string $fileName): string
    {
        $baseName = basename(str_replace('\\', '/', $fileName));
        $title = trim((string) pathinfo($baseName, PATHINFO_FILENAME));

        return $title !== '' ? $title : $baseName;
    }
}
