<?php

namespace LibraryApp\Schemas;

use Warrant\Schema\Abilities\Ability;
use Warrant\Schema\Conditions\Row\RowCondition;
use Warrant\Schema\Conditions\Row\RowConditionContext;
use Warrant\Schema\Constants\Constant;
use Warrant\Schema\Types\Classes\ModelSchema;

final class ShelfSchema extends ModelSchema
{
    public const model = 'LibraryApp\Models\Shelf';

    public const LABEL = 'from_shelf';

    public const PAGE_CONDITION_KEY = 'shelved';

    #[Ability]
    public const SHARE = 'share';

    #[Constant]
    public const SHARED = 'shelves';

    #[Constant]
    public const ONE = self::SHARE;

    #[RowCondition]
    public function onShelf(RowConditionContext $c, mixed $value): mixed
    {
        return null;
    }

    public function matchKey(RowConditionContext $c, mixed $id): mixed
    {
        return null;
    }
}
