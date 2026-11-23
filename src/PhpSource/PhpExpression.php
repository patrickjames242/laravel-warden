<?php

namespace Warrant\PhpSource;

/**
 * A value written in source as an expression the reader does not work out, such
 * as `'com'.'puted'` or a keyed array. It stands where the value would, so a
 * value read as null is the literal `null` and never one that could not be read.
 */
final readonly class PhpExpression
{
    /**
     * @param string $source The expression as written.
     */
    public function __construct(public string $source)
    {
    }
}
