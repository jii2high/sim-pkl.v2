<?php

namespace App\Http\Controllers\Hubin;

use App\Actions\Content\DeleteFaq;
use App\Actions\Content\SaveFaq;
use App\Http\Controllers\Controller;
use App\Http\Requests\Content\SaveFaqRequest;
use App\Http\Resources\Content\FaqResource;
use App\Models\Faq;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Hubin FAQ editor (K1). The public menu points at /faq; this screen is the
 * writable twin at /kelola-faq.
 */
class FaqController extends Controller
{
    public function index(): Response
    {
        $faqs = Faq::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(20);

        return Inertia::render('hubin/faq/index', [
            'faqs' => FaqResource::collection($faqs),
        ]);
    }

    public function store(SaveFaqRequest $request, SaveFaq $saveFaq): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $saveFaq->handle($this->payload($request), $actor);

        return $this->saved('FAQ ditambahkan.');
    }

    public function update(
        SaveFaqRequest $request,
        SaveFaq $saveFaq,
        Faq $faq,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        $saveFaq->handle($this->payload($request), $actor, $faq);

        return $this->saved('FAQ diperbarui.');
    }

    public function destroy(Faq $faq, DeleteFaq $deleteFaq): RedirectResponse
    {
        $deleteFaq->handle($faq);

        return $this->saved('FAQ dihapus.');
    }

    /**
     * @return array{question: string, answer: string, sort_order: int, is_published: bool}
     */
    private function payload(SaveFaqRequest $request): array
    {
        $data = $request->validated();

        return [
            'question' => (string) $data['question'],
            'answer' => (string) $data['answer'],
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_published' => (bool) ($data['is_published'] ?? false),
        ];
    }

    private function saved(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
