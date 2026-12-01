<?php

require_once __DIR__.'/Support.php';

use Warrant\LanguageServer\Documents\Document;
use Warrant\LanguageServer\Documents\Uri;
use Warrant\LanguageServer\Features\CodeActions;
use Warrant\LanguageServer\Features\Completion;
use Warrant\LanguageServer\Features\Definition;
use Warrant\LanguageServer\Features\Diagnostics;
use Warrant\LanguageServer\Features\Hover;
use Warrant\LanguageServer\Features\SemanticTokens;
use Warrant\LanguageServer\Features\Usages;
use Warrant\LanguageServer\Vocabulary\ApplicationSchemaReader;
use Warrant\LanguageServer\Vocabulary\VocabularyIndex;
use Warrant\LanguageServer\VocabularyMode;
use Warrant\LanguageServer\Workspace;

/**
 * What hovering at the `|` in the `.warrant` text $source shows.
 *
 * @param string $project The fixture project the text is opened in.
 */
function constantHover(string $source, string $project = 'project'): ?string
{
    [$text, $position] = positionOfBar($source);
    [$workspace, $document] = openInFixture('rules.warrant', $text, $project);

    return Hover::at($workspace, $document, $position)['contents']['value'] ?? null;
}

/**
 * The labels completion offers at the `|` in the `.warrant` text $source.
 *
 * @param string $project The fixture project the text is opened in.
 * @return list<string>
 */
function constantCompletions(string $source, string $project = 'project'): array
{
    [$text, $position] = positionOfBar($source);
    [$workspace, $document] = openInFixture('rules.warrant', $text, $project);

    return array_column(Completion::at($workspace, $document, $position), 'label');
}

/**
 * The codes of the diagnostics of the `.warrant` text $text.
 *
 * @param string $project The fixture project the text is opened in.
 * @return list<string>
 */
function constantDiagnosticCodes(string $text, string $project = 'project'): array
{
    [$workspace, $document] = openInFixture('rules.warrant', $text, $project);

    return array_column(Diagnostics::of($workspace, $document), 'code');
}

/**
 * The titles of the quick fixes for the diagnostics of the `.warrant` text $text.
 *
 * @return list<string>
 */
function constantFixes(string $text): array
{
    [$workspace, $document] = openInFixture('rules.warrant', $text);

    return array_column(CodeActions::for($workspace, $document, ['diagnostics' => Diagnostics::of($workspace, $document)]), 'title');
}

it('offers the constants a bare name in an argument may mean, abilities included', function () {
    $labels = constantCompletions('for documents { if in_team(| }');

    expect($labels)->toContain('@context', 'tenant_source', 'view', 'edit')
        ->not->toContain('invoice_prefix');
});

it('offers a schema\'s own constants and abilities after its key and a dot', function () {
    expect(constantCompletions('for documents { if in_team(billing.| }'))
        ->toBe(['invoice_prefix', 'ledger', 'managers', 'computed', 'status', 'manage']);
});

it('offers abilities alone where abilities go, never constants', function () {
    expect(constantCompletions('for billing { they can | }'))->toBe(['manage', '*']);
});

it('describes a constant on hover, with its value and docblock', function () {
    expect(constantHover('for documents { if in_team(billing.invoice_pre|fix) they can view }'))
        ->toBe("**constant `invoice_prefix` on `billing`**\n\n`'inv'`\n\nThe prefix every invoice number starts with.")
        ->and(constantHover('for documents { if in_team(tenant_sour|ce) they can view }'))
        ->toBe("**constant `tenant_source` on global schema `App\\Schemas\\TenancySchema`**\n\n`'tenancy'`")
        ->and(constantHover('for documents { if in_team(billing.compu|ted) they can view }'))
        ->toBe("**constant `computed` on `billing`**\n\nWritten as `'in'.'voice'`, which is worked out when the application runs.");
});

it('describes a constant in an ability list as the undeclared ability it is, and a prefixed ability as the ability', function () {
    expect(constantHover('for billing { if in_current_tenant they can manag|ers }'))
        ->toBe('**ability `managers` on `billing`**')
        ->and(constantHover('for documents { if in_team(billing.man|age) they can view }'))
        ->toBe('**ability `manage` on `billing`**');
});

it('jumps to the PHP constant a constant names', function () {
    [$text, $position] = positionOfBar('for documents { if in_team(billing.manag|ers) they can view }');
    [$workspace, $document] = openInFixture('rules.warrant', $text);
    $location = Definition::at($workspace, $document, $position);

    expect($location['uri'])->toEndWith('BillingSchema.php')
        ->and($location['range']['start']['line'])->toBe(23);
});

it('does not take a constant\'s name in an ability list to the constant', function () {
    [$text, $position] = positionOfBar('for billing { if in_current_tenant they can manag|ers }');
    [$workspace, $document] = openInFixture('rules.warrant', $text);

    expect(Definition::at($workspace, $document, $position))->toBeNull()
        ->and(Usages::declarationAt($workspace, $document, $position))->toBeNull();
});

it('finds every use of a constant, but not a name in an ability list that matches it', function () {
    [$workspace] = openInFixture(
        'open.warrant',
        "for billing { if in_current_tenant they can managers }\nfor documents { if in_team(billing.managers) they can view }",
    );

    $found = Usages::of($workspace, fixtureRoot().'/app/Schemas/BillingSchema.php', 'MANAGERS');

    expect($found['kind'])->toBe('constant')
        ->and($found['name'])->toBe('managers')
        ->and($found['taken'])->toBe([])
        ->and(array_map(static fn (array $usage): array => $usage['range']['start'], $found['usages']))->toBe([
            ['line' => 1, 'character' => 35],
        ]);
});

it('offers the closest constants for one that is not declared, bare or prefixed', function () {
    expect(constantFixes('for documents { if in_team(tenant_sourc) they can view }'))->toBe(["Change to 'tenant_source'"])
        ->and(constantFixes('for documents { if in_team(billing.invoice_prefx) they can view }'))->toBe(["Change to 'invoice_prefix'"]);
});

it('colours constants and their schema prefixes, but not abilities', function () {
    [$workspace, $document] = openInFixture(
        'rules.warrant',
        "for billing { if in_current_tenant they can managers, manage }\nfor documents { if in_team(billing.invoice_prefix, tenant_source) they can view }",
    );

    expect(SemanticTokens::of($workspace, $document))->toBe([
        1, 27, 7, 1, 0,
        0, 8, 14, 0, 1,
        0, 16, 13, 0, 1,
    ]);
});

// -- the library fixture: inherited constants, check() handles and two globals --------

/**
 * The SiteSchema fixture's source with a derived condition answering $answer.
 */
function siteSchemaAnswering(string $answer): string
{
    $source = (string) file_get_contents(fixtureRoot('library').'/app/Schemas/SiteSchema.php');
    $method = "\n    #[\\Warrant\\Schema\\Conditions\\Derived\\DerivedCondition]\n    public function siteAnswer(): string\n    {\n        return '{$answer}';\n    }\n}\n";

    return substr($source, 0, (int) strrpos($source, '}')).ltrim($method, "\n");
}


enum HoverValuesRole: string
{
    case Admin = 'admin';
}


class HoverValuesSchema extends Warrant\Schema\Types\Classes\RowlessSchema
{
    #[Warrant\Schema\Constants\Constant]
    public const KEYED = ['a' => 'x', 2 => true];

    #[Warrant\Schema\Constants\Constant]
    public const NESTED = [['view'], []];

    #[Warrant\Schema\Constants\Constant]
    public const OFF = false;

    #[Warrant\Schema\Constants\Constant]
    public const RATIO = 1.5;

    #[Warrant\Schema\Constants\Constant]
    public const COUNT = 3;

    #[Warrant\Schema\Constants\Constant]
    public const NOTHING = null;

    #[Warrant\Schema\Constants\Constant]
    public const QUOTED = "it's a \\ back";

    #[Warrant\Schema\Constants\Constant]
    public const ROLES = ['x', HoverValuesRole::Admin];
}


/**
 * What hovering at the `|` in $source shows, against an index holding only
 * `values`, read from HoverValuesSchema as the application reader reads it,
 * with $extra constants beside.
 *
 * @param array<string, \Warrant\LanguageServer\Vocabulary\Declaration> $extra
 */
function valueHover(string $source, array $extra = []): ?string
{
    $described = (new ReflectionMethod(ApplicationSchemaReader::class, 'describe'))->invoke(null, HoverValuesSchema::class);
    $read = ApplicationSchemaReader::indexFrom(['values' => json_decode((string) json_encode($described), true)])->schema('values');
    $schema = new \Warrant\LanguageServer\Vocabulary\IndexedSchema('values', $read->className, hasRows: false, constants: [...$read->constants, ...$extra]);
    $workspace = new Workspace(fixtureRoot('library'), VocabularyMode::Static, new VocabularyIndex(['values' => $schema]));
    [$text, $position] = positionOfBar($source);
    $path = fixtureRoot('library').'/rules.warrant';
    $document = new Document(Uri::fromPath($path), $path, $text, 1);
    $workspace->open($document);

    return Hover::at($workspace, $document, $position)['contents']['value'] ?? null;
}

it('reads a constant written as null as one whose value is known, and reports it as an @sql body', function () {
    expect(fixtureVocabulary('library')->find('pages')->constant('nothing')?->valueIsKnown)->toBeTrue()
        ->and(constantDiagnosticCodes('for pages { if in_scope(@sql nothing) they can view }', 'library'))->toBe(['invalid-constant-value']);
});


it('reports a private parent constant the engine cannot see as unknown', function () {
    expect(constantDiagnosticCodes('for pages { if in_scope(parent_private) they can view }', 'library'))->toBe(['unknown-constant']);
});


it('shows the PHP expression of a constant whose value the scanner cannot evaluate', function () {
    expect(constantHover('for pages { if in_scope(compu|ted) they can view }', 'library'))->toContain("'com'.'puted'");
});


it('looks a constant in a check() handle\'s row selector up from the rule, and one in its predicate from the checked schema', function () {
    expect(constantHover('for pages { if check(on_shelf(shared) for shelves(shar|ed)) they can view }', 'library'))
        ->toStartWith('**constant `shared` on `pages`**')
        ->and(constantHover('for pages { if check(on_shelf(shar|ed) for shelves(shared)) they can view }', 'library'))
        ->toStartWith('**constant `shared` on `shelves`**');
});


it('looks a constant in a check() with map up from the rule', function () {
    expect(constantHover('for pages { if check(on_shelf(shared) for shelves(1) with scope = shar|ed) they can view }', 'library'))
        ->toStartWith('**constant `shared` on `pages`**');
});


it('describes a global constant reached by a bare name', function () {
    expect(constantHover('for pages { if in_scope(site_wi|de) they can view }', 'library'))
        ->toStartWith('**constant `site_wide` on global schema `LibraryApp\\Schemas\\SiteSchema`**');
});


it('jumps to a constant declared in a trait and in a parent class', function () {
    [$text, $position] = positionOfBar('for pages { if in_scope(from_tr|ait) they can view }');
    [$workspace, $document] = openInFixture('rules.warrant', $text, 'library');
    $location = Definition::at($workspace, $document, $position);

    expect($location['uri'])->toEndWith('DeclaresPageConstants.php')
        ->and($location['range']['start']['line'])->toBe(9);

    [$text, $position] = positionOfBar('for pages { if in_scope(pages.from_par|ent) they can view }');
    [$workspace, $document] = openInFixture('rules.warrant', $text, 'library');
    $location = Definition::at($workspace, $document, $position);

    expect($location['uri'])->toEndWith('PageBase.php')
        ->and($location['range']['start']['line'])->toBe(9);
});


it('finds every use of a constant declared in a trait', function () {
    [$workspace] = openInFixture('open.warrant', "for pages { if in_scope(from_trait) they can view }\nfor shelves { if on_shelf(pages.from_trait) they can share }", 'library');

    $found = Usages::of($workspace, fixtureRoot('library').'/app/Schemas/DeclaresPageConstants.php', 'FROM_TRAIT');

    expect($found['kind'] ?? null)->toBe('constant')
        ->and(count($found['usages'] ?? []))->toBe(2);
});


it('offers only the named schema\'s own constants and abilities after its key and a dot', function () {
    [$text, $position] = positionOfBar('for pages { if in_scope(shelves.| }');
    [$workspace, $document] = openInFixture('rules.warrant', $text, 'library');

    expect(array_column(Completion::at($workspace, $document, $position), 'label'))->toBe(['shared', 'one', 'share']);
});


it('offers nothing after a schema key and a dot where abilities go', function () {
    expect(constantCompletions('for pages { if site_open(1) they can pages.| }', 'library'))->toBe([]);
});

it('offers a schema\'s own constants and abilities after its key and a dot wherever an argument goes', function (string $source) {
    expect(constantCompletions($source, 'library'))->toBe(['shared', 'one', 'share']);
})->with([
    'a with map value' => 'for pages { if check(on_shelf(1) for shelves(1) with scope = shelves.| }',
    'an @sql body' => 'for pages { if in_scope(@sql shelves.| }',
    'a because message' => 'for pages { if site_open(1) they cannot view because shelves.| }',
    'an argument after a comma' => 'for pages { if in_scope(1, shelves.| }',
]);

it('offers nothing after a schema key and a dot where an ability goes in can() or after a comma in an ability list', function () {
    expect(constantCompletions('for pages { if can(shelves.| }', 'library'))->toBe([])
        ->and(constantCompletions('for pages { if site_open(1) they can view, shelves.| }', 'library'))->toBe([]);
});

it('offers abilities but no constants in an ability block header and an @include\'s for list', function (string $source) {
    expect(constantCompletions($source, 'library'))->toContain('view', 'edit')
        ->not->toContain('editors', 'shared', 'site_wide');
})->with([
    'an ability block header' => 'for pages { can they | }',
    'an @include\'s for list' => 'for pages { @include site_template for | }',
]);

it('colours no constant\'s name in an ability block header, an @include\'s for list or can()', function () {
    [$workspace, $document] = openInFixture(
        'rules.warrant',
        "for pages {\n can they editors { if site_open(1) they can }\n @include site_template for editors\n if can(editors) and can(one for shelves) they can view\n}",
        'library',
    );

    expect(SemanticTokens::of($workspace, $document))->toBe([]);
});

it('does not take a constant\'s name in an ability block header to the constant', function () {
    [$text, $position] = positionOfBar('for pages { can they edit|ors { if site_open(1) they can } }');
    [$workspace, $document] = openInFixture('rules.warrant', $text, 'library');

    expect(Definition::at($workspace, $document, $position))->toBeNull()
        ->and(Usages::declarationAt($workspace, $document, $position))->toBeNull();
});

it('reports a prefixed constant only a global declares, and accepts it bare', function () {
    expect(constantDiagnosticCodes('for pages { if in_scope(pages.site_wide) they can view }', 'library'))->toBe(['unknown-constant'])
        ->and(constantDiagnosticCodes('for pages { if in_scope(site_wide) they can view }', 'library'))->toBe([]);
});


it('reports a constant in a check() handle the rule cannot see, and accepts one it can', function () {
    expect(constantDiagnosticCodes('for pages { if check(on_shelf(1) for shelves(editors)) they can view }', 'library'))->toBe([])
        ->and(constantDiagnosticCodes('for pages { if check(on_shelf(1) for shelves(one)) they can view }', 'library'))->toBe(['unknown-constant']);
});


it('reports a constant\'s name in an ability list as an unknown ability', function () {
    expect(constantDiagnosticCodes('for pages { if site_open(1) they can editors }', 'library'))->toBe(['unknown-ability']);
});


it('offers the closest constant for a prefixed one that is misspelt', function () {
    [$workspace, $document] = openInFixture('rules.warrant', 'for pages { if in_scope(shelves.sharde) they can view }', 'library');

    expect(array_column(CodeActions::for($workspace, $document, ['diagnostics' => Diagnostics::of($workspace, $document)]), 'title'))
        ->toContain("Change to 'shared'");
});


it('analyses half-typed and over-long prefixed names without failing', function (string $text) {
    [$workspace, $document] = openInFixture('rules.warrant', $text, 'library');

    expect(Diagnostics::of($workspace, $document))->not->toBe([])
        ->and(SemanticTokens::of($workspace, $document))->toBeArray();
})->with([
    'for pages { if in_scope(shelves.) they can view }',
    'for pages { if in_scope(shelves.shared.more) they can view }',
    'for pages { if site_open(1) they can shelves. }',
    'for pages { if can(shelves. for shelves) they can view }',
    'for pages { if in_scope(.shared) they can view }',
]);


it('colours constants inside an indented WARRANT heredoc where they stand in the PHP file', function () {
    $code = "<?php\n\$rules = <<<'WARRANT'\n    for pages {\n        if in_scope(shared) they can editors\n    }\n    WARRANT;\n";
    [$workspace, $document] = openInFixture('app/Rules.php', $code, 'library');

    expect(SemanticTokens::of($workspace, $document))->toBe([
        3, 20, 6, 0, 1,
    ]);
});


it('colours a constant after an escaped quote in a single-quoted PHP string where it stands', function () {
    $code = "<?php\nwarrant('for pages { if in_scope(\\'x\\') or in_scope(shelves.shared) they can view }');\n";
    [$workspace, $document] = openInFixture('app/Rules.php', $code, 'library');
    $line = explode("\n", $code)[1];

    expect(SemanticTokens::of($workspace, $document))->toBe([
        1, strpos($line, 'shelves.'), 7, 1, 0,
        0, 8, 6, 0, 1,
    ]);
});


it('colours no ability of the rule\'s schema, bare or in can()', function () {
    [$workspace, $document] = openInFixture('rules.warrant', 'for pages { if can(view) and can(share for shelves) they can view, edit }', 'library');

    expect(SemanticTokens::of($workspace, $document))->toBe([]);
});


it('colours a constant named like a condition where it is an argument, and not the condition', function () {
    [$workspace, $document] = openInFixture('rules.warrant', 'for pages { if in_scope(in_scope) they can view }', 'library');

    expect(SemanticTokens::of($workspace, $document))->toBe([0, 24, 8, 0, 1]);
});


it('looks a bare constant in a global\'s rule text up in the globals alone', function () {
    $source = siteSchemaAnswering('site_open(shared) and site_open(editors)');
    [$workspace, $document] = openInFixture('app/Schemas/SiteSchema.php', $source, 'library');
    $diagnostics = Diagnostics::of($workspace, $document);

    expect(array_column($diagnostics, 'code'))->toBe(['unknown-constant'])
        ->and($diagnostics[0]['message'])->toContain('[editors]');

    $offset = strpos($source, 'shared)');
    $before = substr($source, 0, $offset);
    $position = ['line' => substr_count($before, "\n"), 'character' => $offset - strrpos($before, "\n") - 1 + 2];

    expect(Hover::at($workspace, $document, $position)['contents']['value'] ?? null)
        ->toStartWith('**constant `shared` on global schema `LibraryApp\\Schemas\\SiteSchema`**');
});


it('offers the checked schema\'s constants in a check() predicate, and the rule\'s in its handle', function () {
    expect(constantCompletions('for pages { if check(on_shelf(|) for shelves) they can view }', 'library'))->toContain('one', 'site_wide')
        ->not->toContain('editors')
        ->and(constantCompletions('for pages { if check(on_shelf(1) for shelves(|)) they can view }', 'library'))->toContain('editors', 'site_wide')
        ->not->toContain('one');
});


it('offers the target schema\'s abilities in a can(... for <schema>), not the rule\'s, and no constants', function () {
    expect(constantCompletions('for pages { if can(| for shelves) they can view }', 'library'))->toContain('share')
        ->not->toContain('one', 'editors', 'view');
});


it('offers abilities but no constants where abilities go', function () {
    expect(constantCompletions('for pages { if site_open(1) they can | }', 'library'))->toContain('view', 'edit', '*')
        ->not->toContain('editors', 'shared', 'site_wide');
});


it('marks a condition, template and constant a later global declares again, on that global\'s lines', function () {
    $path = 'app/Schemas/SiteAgainSchema.php';
    $source = (string) file_get_contents(fixtureRoot('library').'/'.$path);
    [$workspace, $document] = openInFixture($path, $source, 'library');
    $diagnostics = Diagnostics::of($workspace, $document);
    $lines = explode("\n", $source);
    $lineOf = static fn (string $needle): int => (int) array_key_first(array_filter($lines, static fn (string $line): bool => str_contains($line, $needle)));

    expect(array_column($diagnostics, 'code'))->toBe(['duplicate-global-name', 'duplicate-global-name', 'duplicate-global-name'])
        ->and(array_map(static fn (array $d): int => $d['range']['start']['line'], $diagnostics))
        ->toEqualCanonicalizing([$lineOf('function siteOpen'), $lineOf('function siteTemplate'), $lineOf('const SITE_WIDE')])
        ->and(implode("\n", array_column($diagnostics, 'message')))
        ->toContain('both declare condition [site_open]', 'both declare rule template [site_template]', 'both declare constant [site_wide]');
});


it('answers a bare constant two globals declare with the global listed first', function () {
    expect(constantHover('for pages { if in_scope(site_wi|de) they can view }', 'library'))->toContain("`'site'`");
});


it('writes every kind of value a constant may hold on hover as PHP writes it', function (string $name, string $written) {
    expect(valueHover("for values { if anything(values.{$name}|) they can view }"))
        ->toBe("**constant `{$name}` on `values`**\n\n`{$written}`");
})->with([
    ['keyed', "['a' => 'x', 2 => true]"],
    ['nested', "[['view'], []]"],
    ['off', 'false'],
    ['ratio', '1.5'],
    ['count', '3'],
    ['nothing', 'null'],
    ['quoted', "'it\\'s a \\\\ back'"],
]);


it('writes a list holding an enum case as not known, and so shows no value', function () {
    expect(valueHover('for values { if anything(values.roles|) they can view }'))->toBe('**constant `roles` on `values`**');
});


it('writes an enum case on hover by its class and case, when the value is known', function () {
    $role = new \Warrant\LanguageServer\Vocabulary\Declaration('role', new \Warrant\Schema\Constants\ConstantDefinition('role', HoverValuesRole::Admin));

    expect(valueHover('for values { if anything(values.ro|le) they can view }', ['role' => $role]))
        ->toBe("**constant `role` on `values`**\n\n`HoverValuesRole::Admin`");
});


it('describes the schema a constant\'s prefix names', function () {
    expect(constantHover('for pages { if in_scope(shel|ves.shared) they can view }', 'library'))->toStartWith('**schema `shelves`**');
});


it('offers no fix for an unknown constant written where no schema is known', function () {
    $text = 'if in_scope(nowhere) they can view';
    [$workspace, $document] = openInFixture('rules.warrant', $text, 'library');
    $start = strpos($text, 'nowhere');
    $diagnostic = ['code' => 'unknown-constant', 'range' => ['start' => ['line' => 0, 'character' => $start], 'end' => ['line' => 0, 'character' => $start + 7]], 'message' => 'x'];

    expect(CodeActions::for($workspace, $document, ['diagnostics' => [$diagnostic]]))->toBe([]);
});


it('colours no * in an ability list or block header', function () {
    [$workspace, $document] = openInFixture('rules.warrant', "for pages {\n    if site_open(1) they can *\n    can they * { if site_open(2) they cannot }\n}", 'library');

    expect(SemanticTokens::of($workspace, $document))->toBe([]);
});


it('colours constants on several lines, each delta from the one before it', function () {
    [$workspace, $document] = openInFixture('rules.warrant', "for pages {\n    if in_scope(shared, shelves.one)\n    they can editors\n}", 'library');

    expect(SemanticTokens::of($workspace, $document))->toBe([
        1, 16, 6, 0, 1,
        0, 8, 7, 1, 0,
        0, 8, 3, 0, 1,
    ]);
});


it('colours the prefix of a constant whose name is not yet written, and nothing for the missing name', function () {
    [$workspace, $document] = openInFixture('rules.warrant', 'for pages { if in_scope(shelves.) they can view }', 'library');

    expect(SemanticTokens::of($workspace, $document))->toBe([0, 24, 7, 1, 0]);
});

