<?php

namespace LibraryApp\Schemas;

use Warrant\Schema\Abilities\Ability;
use Warrant\Schema\Conditions\Row\RowCondition;
use Warrant\Schema\Conditions\Row\RowConditionContext;
use Warrant\Schema\Constants\Constant;
use Warrant\Schema\Relations\RowRelation;
use Warrant\Schema\Relations\RowRelationContext;
use Warrant\Schema\RuleTemplates\RuleTemplate;
use Warrant\Schema\RuleTemplates\RuleTemplateContext;

final class PageSchema extends PageBase implements PageConstants
{
    use DeclaresPageConstants;

    public const model = 'LibraryApp\Models\Page';

    public const NAME_SOURCE = 'renamed';

    #[Ability]
    public const VIEW = 'view';

    #[Ability]
    public const EDIT = 'edit';

    #[Constant]
    public const SHARED = 'pages';

    #[Constant]
    public const EDITORS = [self::VIEW, self::EDIT];

    #[Constant(self::NAME_SOURCE)]
    public const FROM_EXPRESSION = 'expression';

    #[Constant]
    public const HEX = 0x1F;

    #[Constant]
    public const BIG = 1_000;

    #[Constant]
    public const KEYED = ['a' => self::VIEW];

    #[Constant]
    public const COMPUTED = 'com'.'puted';

    #[Constant]
    public const NOTHING = null;

    #[Constant]
    public const SPREAD_KEYED = [...self::KEYED];

    #[Constant]
    public const HOLDS_COMPUTED = [self::COMPUTED, 'x'];

    #[Constant]
    public const SPREAD_LIST = [...self::EDITORS, 'archive'];

    #[Constant]
    public const UNICODE = "caf\u{e9}";

    #[Constant('in_scope')]
    public const NAMED_LIKE_A_CONDITION = 'scope';

    #[RowCondition]
    public function inScope(RowConditionContext $c, mixed $scope): mixed
    {
        return null;
    }

    #[RowRelation(ShelfSchema::class)]
    public function shelf(RowRelationContext $c): mixed
    {
        return $c->relatedQuery;
    }

    #[Constant]
    public const OCTAL = 0o17;

    #[Constant]
    public const LEGACY_OCTAL = 017;

    #[Constant]
    public const BINARY = 0b101;

    #[Constant]
    public const RATIO = 1_000.5;

    #[Constant]
    public const HUGE = 0xFFFFFFFFFFFFFFFF;

    #[Constant]
    public const NULLS = [null, 'x'];

    #[Constant]
    public const DOLLAR = "a\$b";

    #[Constant]
    private const OWN_PRIVATE = 'own';

    #[Constant(ShelfSchema::LABEL)]
    public const NAMED_FROM_SHELF = 'shelf-named';

    #[Constant('named_'.'by_expression')]
    public const NAMED_BY_EXPRESSION = 'expression-named';

    public const CONDITION_KEY = 'on_page';

    public const TEMPLATE_KEY = 'page_template';

    public const ONCE = true;

    public const SHELF_SCHEMA = ShelfSchema::class;

    public const RELATION_KEY = 'home_shelf';

    public const PUBLISH_CONTEXT = ['tenant'];

    #[Ability(requiredContext: self::PUBLISH_CONTEXT)]
    public const PUBLISH = 'publish';

    #[RowCondition(self::CONDITION_KEY)]
    public function keyedByConstant(RowConditionContext $c): mixed
    {
        return null;
    }

    #[RowCondition('keyed_'.'by_expression')]
    public function keyedByExpression(RowConditionContext $c): mixed
    {
        return null;
    }

    #[RuleTemplate(self::TEMPLATE_KEY, callOncePerAbility: self::ONCE)]
    public function templateKeyedByConstant(RuleTemplateContext $context): string
    {
        return 'if on_page they can';
    }

    #[RowRelation(self::SHELF_SCHEMA, self::RELATION_KEY)]
    public function relationKeyedByConstant(RowRelationContext $c): mixed
    {
        return $c->relatedQuery;
    }
}
