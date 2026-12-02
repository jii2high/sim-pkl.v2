<?php

namespace App\Http\Controllers\External;

use App\Actions\External\EndExternalSession;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

/**
 * AC-51: the session ends after the last task and the "selesai" screen shows.
 */
class FinishedController extends Controller
{
    public function __invoke(EndExternalSession $end): Response
    {
        $end->handle();

        return Inertia::render('portal/finished');
    }
}
