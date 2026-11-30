<?php

namespace App\Actions\Content;

use App\Models\Faq;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Removes a FAQ entry. FAQ rows are small and content is not referenced by
 * other tables, so a hard delete is safe (BR-82).
 */
final class DeleteFaq
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(Faq $faq): void
    {
        DB::transaction(function () use ($faq): void {
            $old = $faq->only(['question', 'sort_order', 'is_published']);

            $faq->delete();

            $this->audit->log(
                action: 'faq.delete',
                subjectType: Faq::class,
                subjectId: $faq->id,
                old: $old,
                new: null,
            );
        });
    }
}
