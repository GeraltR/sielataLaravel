<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\FestivalEdition;
use Illuminate\Support\Carbon;

/**
 * Deadlines of the active festival edition.
 */
class FestivalTerms
{
    /** The admin panel stores dates as Polish wall-clock time, while the app runs in UTC. */
    private const TIMEZONE = 'Europe/Warsaw';

    public function isRegistrationOpen(): bool
    {
        return $this->isNowBetween('registration_start', 'registration_end');
    }

    public function isEditingOpen(): bool
    {
        return $this->isNowBetween('registration_start', 'edit_cutoff');
    }

    /** A missing deadline means scoring is not limited. */
    public function isScoringClosed(): bool
    {
        $scoreUp = FestivalEdition::where('active', true)->first()?->score_up;

        return $scoreUp !== null && Carbon::now()->greaterThan(Carbon::parse($scoreUp, self::TIMEZONE));
    }

    private function isNowBetween(string $fromColumn, string $toColumn): bool
    {
        $festival = FestivalEdition::where('active', true)->first();

        if (! $festival?->{$fromColumn} || ! $festival->{$toColumn}) {
            return false;
        }

        return Carbon::now()->between(
            Carbon::parse($festival->{$fromColumn}, self::TIMEZONE),
            Carbon::parse($festival->{$toColumn}, self::TIMEZONE),
        );
    }
}
