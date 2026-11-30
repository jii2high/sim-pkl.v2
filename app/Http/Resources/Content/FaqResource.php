<?php

namespace App\Http\Resources\Content;

use App\Models\Faq;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * FAQ row for both the public list and the Hubin editor. `answerHtml` is the
 * server-rendered Markdown: raw HTML is stripped and unsafe links are refused
 * (M2.4-1), so the client can render it without another sanitizer.
 *
 * @mixin Faq
 */
class FaqResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'question' => $this->question,
            'answer' => $this->answer,
            'answerHtml' => Str::markdown($this->answer, [
                'html_input' => 'strip',
                'allow_unsafe_links' => false,
            ]),
            'sort_order' => $this->sort_order,
            'is_published' => $this->is_published,
            'published_at' => $this->published_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}
