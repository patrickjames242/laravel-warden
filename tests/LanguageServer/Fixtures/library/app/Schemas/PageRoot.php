<?php

namespace LibraryApp\Schemas;

use Warrant\Schema\Constants\Constant;
use Warrant\Schema\Types\Classes\ModelSchema;

abstract class PageRoot extends ModelSchema
{
    #[Constant]
    public const FROM_ROOT = 'root';

    #[Constant]
    private const ROOT_PRIVATE = 'root-private';
}
