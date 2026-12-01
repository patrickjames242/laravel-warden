<?php

namespace LibraryApp\Schemas;

use Warrant\Schema\Constants\Constant;

trait DeclaresPageConstants
{
    #[Constant]
    public const FROM_TRAIT = 'trait';

    #[Constant]
    private const OWN_TRAIT_PRIVATE = 'own-trait-private';
}
