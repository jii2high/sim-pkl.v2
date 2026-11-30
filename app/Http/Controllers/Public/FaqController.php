<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\Content\FaqResource;
use App\Models\Faq;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public FAQ (K1, AC-45): published entries only, ten per page, optional
 * search over the question and the raw Markdown answer.
 */
class FaqController extends Controller
{
    public function index(Request $request): Response
    {
        $query = trim((string) $request->query('q', ''));

        $faqs = Faq::query()
            ->where('is_published', true)
            ->when($query !== '', function ($builder) use ($query): void {
                $builder->where(function ($inner) use ($query): void {
                    $inner->where('question', 'like', "%{$query}%")
                        ->orWhere('answer', 'like', "%{$query}%");
                });
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('public/faq', [
            'faqs' => FaqResource::collection($faqs),
            'filters' => ['q' => $query],
        ]);
    }
}
