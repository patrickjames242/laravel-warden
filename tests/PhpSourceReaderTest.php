<?php

use Warrant\PhpSource\PhpClass;
use Warrant\PhpSource\PhpExpression;
use Warrant\PhpSource\PhpSourceReader;

/**
 * A class declaring `public const VALUE = $expression;`, as the reader reads it
 * from source and as PHP evaluates it.
 *
 * @return array{0: mixed, 1: mixed} What the reader reads, and what PHP holds.
 */
function readAndEvaluated(string $expression): array
{
    static $count = 0;
    $name = 'PhpSourceReaderLiteral'.++$count;
    $code = "<?php\nfinal class {$name}\n{\n    public const VALUE = {$expression};\n}\n";

    eval(substr($code, strlen('<?php')));

    return [PhpSourceReader::read('literal.php', $code)[0]->constants['VALUE']->value, constant("{$name}::VALUE")];
}

/**
 * The one class $code declares, read from source.
 */
function readClassFrom(string $code): PhpClass
{
    return PhpSourceReader::read('class.php', "<?php\n{$code}")[0];
}

it('reads every literal as PHP evaluates it', function (string $expression) {
    [$read, $evaluated] = readAndEvaluated($expression);

    expect($read)->toBe($evaluated);
})->with([
    'decimal' => '1234',
    'decimal with separators' => '1_000_000',
    'zero' => '0',
    'largest integer' => '9223372036854775807',
    'past the largest integer' => '9223372036854775808',
    'hexadecimal' => '0x1F',
    'hexadecimal in capitals with separators' => '0XFF_FF',
    'hexadecimal past the largest integer' => '0xFFFFFFFFFFFFFFFF',
    'hexadecimal holding an e' => '0x1E',
    'hexadecimal spelling a word' => '0xBEEF',
    'octal' => '0o17',
    'legacy octal' => '017',
    'binary' => '0b1010',
    'binary with separators' => '0b1111_0000',
    'float' => '1.5',
    'float with separators' => '1_000.25',
    'float with an exponent' => '1e3',
    'float with no leading digit' => '.5',
    'float with a leading zero' => '0.5',
    'zero with an exponent' => '0e1',
    'true' => 'true',
    'false in capitals' => 'FALSE',
    'null' => 'null',
    'null in capitals' => 'NULL',
    'single-quoted' => "'it\\'s a \\\\ back, \\n stays'",
    'double-quoted escapes' => '"tab\\t, newline\\n, dollar \\$, quote \\", backslash \\\\"',
    'double-quoted hex and octal escapes' => '"\\x41\\101\\7"',
    'double-quoted unicode escapes' => '"caf\\u{e9} \\u{1F600}"',
    'double-quoted one- and three-byte unicode escapes' => '"\\u{41}\\u{20AC}"',
    'double-quoted carriage return, vertical tab, escape and form feed' => '"\\r\\v\\e\\f"',
    'double-quoted hex and unicode escapes missing their digits' => '"\\xZ\\u"',
    'double-quoted escape PHP does not know' => '"\\q\\w"',
    'list' => "[1, 'two', 3.0, null, true]",
    'nested list' => "[['a'], [], ['b', ['c']]]",
    'class name' => 'stdClass::class',
]);

it('reads an expression it does not work out as one holding its source, whitespace and all', function (string $expression) {
    [$read] = readAndEvaluated($expression);

    expect($read)->toBeInstanceOf(PhpExpression::class)
        ->and($read->source)->toBe($expression);
})->with([
    'concatenation' => "'com' . 'puted'",
    'arithmetic' => '1 + 2',
    'negative number' => '-1',
    'keyed array' => "['a' => 1]",
    'list holding an expression' => "['x', 1 + 2]",
    'bare constant' => 'PHP_INT_MAX',
    'infinity' => 'INF',
]);

it('reads a reference to another constant as that reference, for the caller to follow', function () {
    $class = readClassFrom("final class Refers\n{\n    public const A = self::B;\n    public const B = [...self::C, 'x'];\n}\n");

    expect($class->constants['A']->value)->toBe(['class' => 'self', 'constant' => 'B'])
        ->and($class->constants['B']->value)->toBe([['spread' => ['class' => 'self', 'constant' => 'C']], 'x']);
});

it('keeps each constant\'s value as written', function () {
    $class = readClassFrom("final class Written\n{\n    public const A = 'com' . 'puted', B = [1,\n        2];\n}\n");

    expect($class->constants['A']->written)->toBe("'com' . 'puted'")
        ->and($class->constants['B']->written)->toBe("[1,\n        2]");
});

it('tells private constants and methods apart from protected and public ones', function () {
    $class = readClassFrom(<<<'PHP'
        class Visible
        {
            private const HIDDEN = 1;
            protected const SHARED = 2;
            public const OPEN = 3;
            const PLAIN = 4;

            private function hidden(): void {}
            protected function shared(): void {}
        }
        PHP);

    expect($class->constants['HIDDEN']->isPrivate)->toBeTrue()
        ->and($class->constants['HIDDEN']->isPublic)->toBeFalse()
        ->and($class->constants['SHARED']->isPrivate)->toBeFalse()
        ->and($class->constants['SHARED']->isPublic)->toBeFalse()
        ->and($class->constants['OPEN']->isPrivate)->toBeFalse()
        ->and($class->constants['PLAIN']->isPublic)->toBeTrue()
        ->and($class->methods['hidden']->isPrivate)->toBeTrue()
        ->and($class->methods['shared']->isPrivate)->toBeFalse();
});

it('reads an attribute argument it does not work out as an expression, and one that is null as null', function () {
    $class = readClassFrom(<<<'PHP'
        class Attributed
        {
            #[Marker('a' . 'b', null)]
            public const VALUE = 1;
        }
        PHP);

    $attribute = $class->constants['VALUE']->attributes[0];

    expect($attribute->positional[0])->toEqual(new PhpExpression("'a' . 'b'"))
        ->and($attribute->positional[1])->toBeNull();
});
