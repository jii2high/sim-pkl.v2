<?php

namespace App\Http\Resources\Report;

use App\Models\File;
use App\Models\ReportVersion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One stored version of the final report (M6.1). The PDF previews inline; the
 * SHA-256 is shown so a version can be identified.
 *
 * @mixin ReportVersion
 */
class ReportVersionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'version_no' => $this->version_no,
            'uploaded_at' => $this->uploaded_at->toIso8601String(),
            'sha256' => $this->sha256,
            'file' => $this->fileInfo($this->file),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function fileInfo(?File $file): ?array
    {
        if ($file === null) {
            return null;
        }

        $url = route('files.show', ['file' => $file->uuid]);

        return [
            'name' => $file->original_name,
            'extension' => $file->extension,
            'url' => $url,
            'preview_url' => $url,
        ];
    }
}
