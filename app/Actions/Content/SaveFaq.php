<?php

namespace App\Actions\Content;

use App\Models\Faq;
use App\Models\User;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Creates or updates a FAQ entry (BR-82). Publishing stamps `published_at` the
 * first time; unpublishing keeps the stamp so the history stays readable.
 */
final class SaveFaq
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array{question: string, answer: string, sort_order?: int, is_published?: bool}  $data
     */
    public function handle(array $data, User $actor, ?Faq $faq = null): Faq
    {
        return DB::transaction(function () use ($data, $actor, $faq): Faq {
            $old = $faq?->only(['question', 'answer', 'sort_order', 'is_published', 'published_at']);

            $faq ??= new Faq;
            $publishing = (bool) ($data['is_published'] ?? false);

            $faq->fill([
                'question' => trim($data['question']),
                'answer' => trim($data['answer']),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'is_published' => $publishing,
                'published_at' => $faq->published_at ?? ($publishing ? now() : null),
                'created_by' => $faq->created_by ?: $actor->id,
            ])->save();

            $this->audit->log(
                action: $old === null ? 'faq.create' : 'faq.update',
                subjectType: Faq::class,
                subjectId: $faq->id,
                old: $old,
                new: $faq->only(['question', 'sort_order', 'is_published']),
            );

            return $faq;
        });
    }
}
