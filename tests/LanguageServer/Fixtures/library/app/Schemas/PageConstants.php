<?php

namespace LibraryApp\Schemas;

use Warrant\Schema\Constants\Constant;

interface PageConstants extends PageInnerConstants
{
    #[Constant]
    public const FROM_INTERFACE = 'interface';

    public const INTERFACE_CONDITION_KEY = 'interface_condition';
}
