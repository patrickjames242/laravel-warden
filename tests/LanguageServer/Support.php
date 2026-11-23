<?php

/*
 * What the language server's tests share: the fixture projects under Fixtures,
 * and the server's view of them. `project` is the one most tests open; `library`
 * holds `pages`, a model schema that inherits constants from a parent class, a
 * trait and an interface, `shelves`, the target of its `shelf` row relation, and
 * two global schemas declaring the same names.
 */

use Warrant\LanguageServer\Documents\Document;
use Warrant\LanguageServer\Documents\Uri;
use Warrant\PhpSource\ClassFileLocator;
use Warrant\LanguageServer\Vocabulary\StaticSchemaScanner;
use Warrant\LanguageServer\Vocabulary\VocabularyIndex;
use Warrant\LanguageServer\VocabularyMode;
use Warrant\LanguageServer\Workspace;

/**
 * @param string $project The fixture project's directory under Fixtures.
 */
function fixtureRoot(string $project = 'project'): string
{
    return __DIR__.'/Fixtures/'.$project;
}

/**
 * The fixture project's schemas, read from its source.
 *
 * @param string $project The fixture project's directory under Fixtures.
 */
function fixtureVocabulary(string $project = 'project'): VocabularyIndex
{
    return (new StaticSchemaScanner(fixtureRoot($project), ClassFileLocator::forProject(fixtureRoot($project))))->scan();
}

/**
 * A workspace over the fixture project, with $text open as the document at
 * $relativePath.
 *
 * @param string $project The fixture project's directory under Fixtures.
 * @return array{0: Workspace, 1: Document}
 */
function openInFixture(string $relativePath, string $text, string $project = 'project'): array
{
    $workspace = new Workspace(fixtureRoot($project), VocabularyMode::Static, fixtureVocabulary($project));
    $path = fixtureRoot($project).'/'.$relativePath;
    $document = new Document(Uri::fromPath($path), $path, $text, 1);
    $workspace->open($document);

    return [$workspace, $document];
}

/**
 * The LSP position of the `|` in $text, and $text without it.
 *
 * @return array{0: string, 1: array{line: int, character: int}}
 */
function positionOfBar(string $text): array
{
    $offset = (int) strpos($text, '|');
    $before = substr($text, 0, $offset);
    $line = substr_count($before, "\n");
    $lineStart = strrpos($before, "\n");

    return [
        str_replace('|', '', $text),
        ['line' => $line, 'character' => $offset - ($lineStart === false ? 0 : $lineStart + 1)],
    ];
}
