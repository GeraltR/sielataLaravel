<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Bits of the users.admin column.
 */
enum AdminFlag: int
{
    case Judge = 1;
    // Value the user management screen saves for "Sędzia".
    case JudgeAlternate = 2;
    case Admin = 4;
}
