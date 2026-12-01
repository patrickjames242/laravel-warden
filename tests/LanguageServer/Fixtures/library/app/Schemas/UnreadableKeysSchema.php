<?php

namespace LibraryApp\Schemas;

use Warrant\Schema\Conditions\Row\RowCondition;
use Warrant\Schema\Conditions\Row\RowConditionContext;
use Warrant\Schema\Constants\Constant;
use Warrant\Schema\Types\Classes\ModelSchema;

/**
 * Read only from source, never loaded: PHP would refuse its empty key, its
 * missing constants and its reference cycle.
 */
final class UnreadableKeysSchema extends ModelSchema
{
    public const model = 'LibraryApp\Models\Page';

    public const EMPTY = '';

    #[Constant]
    public const LOOP_A = self::LOOP_B;

    #[Constant]
    public const LOOP_B = self::LOOP_A;

    #[Constant(Missing::NAME)]
    public const NAMED_BY_MISSING = 'missing-named';

    #[RowCondition]
    public function readable(RowConditionContext $c): mixed
    {
        return null;
    }

    #[RowCondition(self::EMPTY)]
    public function emptyKeyed(RowConditionContext $c): mixed
    {
        return null;
    }

    #[RowCondition(self::MISSING)]
    public function keyedByMissing(RowConditionContext $c): mixed
    {
        return null;
    }

    #[RowCondition(Nowhere::KEY)]
    public function keyedByUnknownClass(RowConditionContext $c): mixed
    {
        return null;
    }
}
