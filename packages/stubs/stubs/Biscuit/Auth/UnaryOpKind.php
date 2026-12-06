<?php

declare(strict_types=1);

namespace Biscuit\Auth;

/**
 * Kind of a Datalog unary operation, for {@see BlockLimits} `$allowedUnaryOps`.
 *
 * Cases have the names of the biscuit-auth `UnaryOpKind` cases.
 */
enum UnaryOpKind
{
    /** `!` */
    case Negate;

    /** Parentheses. */
    case Parens;

    /** `.length()` */
    case Length;

    /** `.type()` */
    case TypeOf;

    /** Call to an external function with no argument, `.extern::name()`. */
    case Ffi;
}
