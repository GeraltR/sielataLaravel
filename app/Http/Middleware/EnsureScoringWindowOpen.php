<?php

namespace App\Http\Middleware;

use App\Models\FestivalEdition;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureScoringWindowOpen
{
    /**
     * Block judges from assigning numbering or approving results once the
     * active festival edition's score_up deadline has passed. Admins are
     * exempt (admin bit 4, the same bit already used to bypass the
     * registration/edit-term checks on the frontend).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && ($user->admin & 4)) {
            return $next($request);
        }

        $festival = FestivalEdition::where('active', true)->first();

        if ($festival && $festival->score_up && now()->greaterThan($festival->score_up)) {
            abort(403, 'Czas na nadawanie numeracji i zatwierdzanie wyników już minął.');
        }

        return $next($request);
    }
}
