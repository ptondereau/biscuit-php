<?php

declare(strict_types=1);

namespace Biscuit\Auth;

/**
 * Type of a Datalog map key, for {@see BlockLimits} `$allowedMapKeyTypes`.
 *
 * Each case is the biscuit-auth `MapKeyType` case of the same name with a
 * `Key` suffix, because PHP reserves `String`.
 */
enum MapKeyType
{
    /** Integer key, such as `{1: "a"}`. */
    case IntegerKey;

    /** String key, such as `{"a": 1}`. */
    case StringKey;
}
