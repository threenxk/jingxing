<?php

namespace App\Services;

use Symfony\Component\Process\Process;
use Throwable;

class VideoDurationProbe
{
    public function durationInSeconds(string $path): ?int
    {
        if (! is_file($path)) {
            return null;
        }

        $binary = (string) config('video.ffprobe_binary', 'ffprobe');

        try {
            $process = new Process([
                $binary,
                '-v',
                'error',
                '-show_entries',
                'format=duration',
                '-of',
                'default=noprint_wrappers=1:nokey=1',
                $path,
            ]);

            $process->setTimeout(30);
            $process->run();

            if (! $process->isSuccessful()) {
                return null;
            }

            $duration = trim($process->getOutput());

            if (! is_numeric($duration)) {
                return null;
            }

            return max(1, (int) round((float) $duration));
        } catch (Throwable) {
            return null;
        }
    }
}
