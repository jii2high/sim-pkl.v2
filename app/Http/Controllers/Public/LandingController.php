<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\Content\FaqResource;
use App\Models\Faq;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public landing page (K1). The FAQ strip shows only published entries; the
 * full list lives at /faq.
 */
class LandingController extends Controller
{
    public function __invoke(): Response
    {
        $faqs = Faq::query()
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit(5)
            ->get();

        return Inertia::render('public/landing', [
            'faqs' => FaqResource::collection($faqs),
        ]);
    }
}
