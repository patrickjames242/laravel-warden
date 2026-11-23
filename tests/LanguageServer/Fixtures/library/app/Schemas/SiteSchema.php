<?php

namespace LibraryApp\Schemas;

use Warrant\Schema\Conditions\Global\GlobalCondition;
use Warrant\Schema\Conditions\Global\GlobalConditionContext;
use Warrant\Schema\Constants\Constant;
use Warrant\Schema\RuleTemplates\RuleTemplate;
use Warrant\Schema\Types\Classes\GlobalSchema;

final class SiteSchema extends GlobalSchema
{
    #[Constant]
    public const SITE_WIDE = 'site';

    #[Constant]
    public const SHARED = 'site';

    #[GlobalCondition]
    public function siteOpen(GlobalConditionContext $c, mixed $value): bool
    {
        return true;
    }

    #[RuleTemplate]
    public function siteTemplate(): string
    {
        return 'if site_open(1) they can';
    }
}
