<?php

namespace App\Http\Resources\Supervision;

use App\Models\File;
use App\Models\GuidanceEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One guidance interaction (M5.3). PDF previews inline and Word downloads as an
 * attachment through FileStreamer (AC-75); both point at the same private URL.
 *
 * @mixin GuidanceEntry
 */
class GuidanceEntryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'student_note' => $this->student_note,
            'teacher_feedback' => $this->teacher_feedback,
            'uploaded_at' => $this->uploaded_at->toIso8601String(),
            'replied_at' => $this->replied_at?->toIso8601String(),
            'archived_at' => $this->archived_at?->toIso8601String(),
            'student_file' => $this->fileInfo($this->studentFile),
            'feedback_file' => $this->fileInfo($this->feedbackFile),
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
