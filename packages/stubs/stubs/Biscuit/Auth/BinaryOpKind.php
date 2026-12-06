<?php

declare(strict_types=1);

namespace Biscuit\Auth;

/**
 * Kind of a Datalog binary operation, for {@see BlockLimits} `$allowedBinaryOps`.
 *
 * Cases have the names of the biscuit-auth `BinaryOpKind` cases, except
 * {@see BinaryOpKind::EagerAnd} and {@see BinaryOpKind::EagerOr}.
 */
enum BinaryOpKind
{
    /** `<` */
    case LessThan;

    /** `>` */
    case GreaterThan;

    /** `<=` */
    case LessOrEqual;

    /** `>=` */
    case GreaterOrEqual;

    /** `===` */
    case Equal;

    /** `.contains()` */
    case Contains;

    /** `.starts_with()` */
    case Prefix;

    /** `.ends_with()` */
    case Suffix;

    /** `.matches()` */
    case Regex;

    /** `+` */
    case Add;

    /** `-` */
    case Sub;

    /** `*` */
    case Mul;

    /** `/` */
    case Div;

    /** `&&` that evaluates both operands. `And` in biscuit-auth, a reserved word in PHP. */
    case EagerAnd;

    /** `||` that evaluates both operands. `Or` in biscuit-auth, a reserved word in PHP. */
    case EagerOr;

    /** `.intersection()` */
    case Intersection;

    /** `.union()` */
    case Union;

    /** `&` */
    case BitwiseAnd;

    /** `|` */
    case BitwiseOr;

    /** `^` */
    case BitwiseXor;

    /** `!==` */
    case NotEqual;

    /** `==` */
    case HeterogeneousEqual;

    /** `!=` */
    case HeterogeneousNotEqual;

    /** `&&` that evaluates the right operand only if needed. */
    case LazyAnd;

    /** `||` that evaluates the right operand only if needed. */
    case LazyOr;

    /** `.all()` */
    case All;

    /** `.any()` */
    case Any;

    /** `.get()` */
    case Get;

    /** Call to an external function with one argument, `.extern::name(arg)`. */
    case Ffi;

    /** `.try_or()` */
    case TryOr;
}
