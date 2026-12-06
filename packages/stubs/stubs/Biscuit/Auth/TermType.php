<?php

declare(strict_types=1);

namespace Biscuit\Auth;

/**
 * Type of a Datalog term, for {@see BlockLimits} `$allowedTermTypes`.
 *
 * Each case is the biscuit-auth `TermType` case of the same name with a
 * `Term` suffix, because PHP reserves `String`, `Bool`, `Null` and `Array`.
 */
enum TermType
{
    /** Integer, such as `42`. */
    case IntegerTerm;

    /** String, such as `"alice"`. */
    case StringTerm;

    /** Date, such as `2026-01-01T00:00:00Z`. */
    case DateTerm;

    /** Bytes, such as `hex:00ff`. */
    case BytesTerm;

    /** Boolean, `true` or `false`. */
    case BoolTerm;

    /** Set, such as `{1, 2}`. */
    case SetTerm;

    /** `null` */
    case NullTerm;

    /** Array, such as `[1, 2]`. */
    case ArrayTerm;

    /** Map, such as `{"a": 1}`. */
    case MapTerm;
}
