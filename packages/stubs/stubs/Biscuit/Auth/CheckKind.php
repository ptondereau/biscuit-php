<?php

declare(strict_types=1);

namespace Biscuit\Auth;

/**
 * Kind of a Datalog check, for {@see BlockLimits} `$allowedCheckKinds`.
 *
 * Cases have the names of the biscuit-auth `CheckKind` cases.
 */
enum CheckKind
{
    /** `check if` */
    case One;

    /** `check all` */
    case All;

    /** `reject if` */
    case Reject;
}
