<?php

namespace LibraryApp\Schemas;

use Warrant\Schema\Constants\Constant;

interface PageConstants extends PageInnerConstants
{
    #[Constant]
    public const FROM_INTERFACE = 'interface';
}
