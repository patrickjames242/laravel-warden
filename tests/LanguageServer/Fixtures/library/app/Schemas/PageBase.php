<?php

namespace LibraryApp\Schemas;

use Warrant\Schema\Constants\Constant;

abstract class PageBase extends PageRoot
{
    #[Constant]
    public const FROM_PARENT = 'parent';

    #[Constant]
    private const PARENT_PRIVATE = 'private';

    #[Constant]
    protected const PARENT_PROTECTED = 'protected';

    public const PARENT_TEMPLATE_KEY = 'parent_template';

    use DeclaresBaseConstants;
}
