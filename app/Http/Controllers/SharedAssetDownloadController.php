<?php

namespace App\Http\Controllers;

use App\Models\SharedAsset;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\Support\Facades\Storage;

class SharedAssetDownloadController extends Controller
{
    public function __invoke(SharedAsset $sharedAsset): BinaryFileResponse
    {
        abort_unless($sharedAsset->canBeViewedBy(auth()->user()), 403);

        $disk = Storage::disk('public');

        abort_unless($disk->exists($sharedAsset->file_path), 404);

        return response()->download(
            $disk->path($sharedAsset->file_path),
            $sharedAsset->original_file_name ?: basename($sharedAsset->file_path),
        );
    }
}
