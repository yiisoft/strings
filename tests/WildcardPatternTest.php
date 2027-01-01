<?php

declare(strict_types=1);

namespace Yiisoft\Strings\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiisoft\Strings\WildcardPattern;

final class WildcardPatternTest extends TestCase
{
    public static function dataProviderMatchWildcard(): array
    {
        return [
            // *
            ['*', 'any', true],
            ['*', 'any/path', false],
            ['*', '.dotenv', true],
            ['*', '', true],
            ['begin*end', 'begin-middle-end', true],
            ['begin*end', 'beginend', true],
            ['begin*end', 'begin-d', false],
            ['*end', 'beginend', true],
            ['*end', 'begin', false],
            ['begin*', 'begin-end', true],
            ['begin*', 'end', false],
            ['begin*', 'before-begin', false],

            // * with slashes
            ['begin/*/end', 'begin/middle/end', true],
            ['begin/*/end', 'begin/two/steps/end', false],
            ['begin/*/end', 'begin/end', false],
            ['begin\\\\*\\\\end', 'begin\middle\end', true],
            ['begin\\\\*\\\\end', 'begin\two\steps\end', false],
            ['begin\\\\*\\\\end', 'begin\end', false],

            // **
            ['**', 'anything/really/anything', true],
            ['begin/**/end', 'begin/middle/end', true],
            ['begin/**/end', 'begin/two/steps/end', true],
            ['begin/**/end', 'begin/end', false],
            ['begin\\\\**\\\\end', 'begin\middle\end', true],
            ['begin\\\\**\\\\end', 'begin\two\steps\end', true],
            ['begin\\\\**\\\\end', 'begin\end', false],

            // ?
            ['begin?end', 'begin1end', true],
            ['begin?end', 'beginend', false],
            ['begin??end', 'begin12end', true],
            ['begin??end', 'begin1end', false],

            // []
            ['gr[ae]y', 'gray', true],
            ['gr[ae]y', 'grey', true],
            ['gr[ae]y', 'groy', false],
            ['a[2-8]', 'a1', false],
            ['a[2-8]', 'a3', true],
            ['[][!]', ']', true],
            ['[-1]', '-', true],
            ['[.-0]', 'any/path', false],

            // [!]
            ['gr[!ae]y', 'gray', false],
            ['gr[!ae]y', 'grey', false],
            ['gr[!ae]y', 'groy', true],
            ['a[!2-8]', 'a1', true],
            ['a[!2-8]', 'a3', false],

            // -
            ['a-z', 'a-z', true],
            ['a-z', 'a-c', false],

            // Dots
            ['begin.*.end', 'begin.middle.end', true],
            ['begin.*.end', 'begin.two.steps.end', true],
            ['begin.*.end', 'begin.end', false],

            // Special characters escaping
            ['\\\\', '\\', true],
            ['\\*', '*', true],
            ['\\?', '?', true],
            ['\\[', '[', true],
            ['\\]', ']', true],

            // Case insensitive matching
            ['begin*end', 'BEGIN-middle-END', false],
            ['begin*end', 'BEGIN-middle-END', true, ['caseSensitive' => false]],

            // Empty delimiters
            ['begin?end', 'begin1end', true, ['delimiters' => []]],
            ['begin?end', 'begin/end', true, ['delimiters' => []]],
            ['begin?end', 'beginend', false, ['delimiters' => []]],
            ['begin?end', 'begiend', false, ['delimiters' => []]],
            ['?end', '1end', true, ['delimiters' => []]],
            ['begin??end', 'begin12end', true, ['delimiters' => []]],
            ['begin\\?end', 'begin?end', true, ['delimiters' => []]],
            ['?', 'a', true, ['delimiters' => []]],
            ['?', 'ab', false, ['delimiters' => []]],

            // Custom delimiters
            ['begin?end', 'begin/end', false, ['delimiters' => ['/']]],

            // Bracket expressions
            ['begin[?]end', 'begin?end', true],
            ['begin[?]end', 'begin.end', false],
            ['begin[*]end', 'begin.end', false],
            ['begin[!?]end', 'begin?end', false],
            ['begin[!?]end', 'begin.end', true],
            ['begin[?]end', 'begin?end', true, ['delimiters' => ['/']]],
            ['begin[a*]end', 'begin*end', true, ['delimiters' => ['/']]],
            ['\\[?\\]', '[a]', true, ['delimiters' => ['/']]],
            ['[]?]', '?', true],
            ['[]?]', ']', true],
            ['[]?]', '.', false],
            ['[]*]', '*', true],
            ['[]*]', ']', true],
            ['[]*]', '.', false],
            ['[\\?]', '?', true],
            ['[\\?]', '.', false],
            ['[\\*]', '*', true],
            ['[\\*]', '.', false],
            ['[a\\?]', '?', true],
            ['[a\\?]', 'a', true],
            ['[a\\?]', '.', false],
            ['[a\\*]', '*', true],
            ['[a\\*]', 'a', true],
            ['[a\\*]', '.', false],
            ['[a\\-z]', '-', true],
            ['[a\\-z]', 'a', true],
            ['[a\\-z]', 'b', false],
            ['[a\\]]', ']', true],
            ['[\\\\]', '\\', true],
            ['[^a]', '^', true],
            ['[^a]', 'b', false],
            ['[a#]', '#', true],
            ['[a', '[a', true],
            ['[a', 'a', false],
            ['[a\\', '[a\\', true],
            ['[a][b-', 'a[b-', true],
            ['[a][b-', 'a', false],
            ['][a\\', '][a\\', true],
            ['[[:alpha:]', '[a', true],
            ['[[:alpha:]', '[:', true],
            ['[[:alpha:]', '[l', true],
            ['[[:alpha:]', 'a', false],
            ['[?[:alpha:]', '[?a', true],
            ['[?[:alpha:]', '[?1', false],
            ['[[:alpha:]', '[b', false],
            ['[[:alpha:]', '[1', false],
            ['[?[:alpha:]', '[aa', true],
            ['[?[:alpha:]', '[a:', true],
            ['[?[:alpha:]', '[a1', false],
            ['[[[:alpha:]', '[[a', true],
            ['[[[:alpha:]', '[[b', false],
            ['[[[:alpha:]', '[a', false],
            ['[*[:alpha:]', '[a', true],
            ['[*[:alpha:]', '[xyza', true],
            ['[*[:alpha:]', '[xyz1', false],
            ['[a-x:alpha:]', 'b', true],
            ['[a-x:alpha:]', '-', false],
            ['[0-9:digit:]', '5', true],
            ['[0-9:digit:]', '-', false],
            ['[a-z:upper:]', 'm', true],
            ['[a-z:upper:]', '-', false],
            ['[..]', '.', true],
            ['[..]', 'a', false],
            ['[.a.]', '.', true],
            ['[.a.]', 'a', true],
            ['[=a=]', '=', true],
            ['[=a=]', 'a', true],
            ['[=a=]', 'b', false],

            // POSIX character classes
            ['[[:alnum:]]', 'a', true],
            ['[[:alnum:]]', '1', true],
            ['[[:alnum:]]', '-', false],
            ['[[:alnum:]?]', 'a', true],
            ['[?[:alnum:]]', 'a', true],
            ['[[:alnum:]?]', '?', true],
            ['[?[:alnum:]]', '?', true],
            ['[[:alnum:]?]', '.', false],
            ['[?[:alnum:]]', '.', false],
            ['[[:alnum:]*]', 'a', true],
            ['[*[:alnum:]]', 'a', true],
            ['[[:alnum:]*]', '*', true],
            ['[*[:alnum:]]', '*', true],
            ['[[:alnum:]*]', '.', false],
            ['[*[:alnum:]]', '.', false],
            ['[[:alnum:]?]', '/', false, ['delimiters' => ['/']]],
            ['[?[:alnum:]]', '/', false, ['delimiters' => ['/']]],
            ['[[:^alpha:]]', 'a', false],
            ['[[:^alpha:]]', '1', true],
            ['[[:^alpha:]]', 'ж', false],
            ['[[:^digit:]]', '1', false],
            ['[[:^digit:]]', 'a', true],
            ['[a[:^digit:]]', 'a', true],
            ['[a[:^digit:]]', '1', false],
            ['[a[:^digit:]]', 'b', true],
            ['[![:^alpha:]]', 'a', true],
            ['[![:^alpha:]]', '1', false],
            ['[[:ascii:]]', 'a', true],
            ['[[:blank:]]', ' ', true],
            ['[[:cntrl:]]', "\n", true],
            ['[[:graph:]]', 'a', true],
            ['[[:lower:]]', 'a', true],
            ['[[:print:]]', 'a', true],
            ['[[:punct:]]', '!', true],
            ['[[:space:]]', ' ', true],
            ['[[:upper:]]', 'A', true],
            ['[[:word:]]', '_', true],
            ['[[:xdigit:]]', 'f', true],

            // Hyphen next to POSIX character classes
            ['[[:alpha:]-a]', 'a', true],
            ['[[:alpha:]-a]', '-', true],
            ['[[:alpha:]-a]', 'b', true],
            ['[[:alpha:]-a]', '1', false],
            ['[[:alpha:]-]', 'a', true],
            ['[[:alpha:]-]', '-', true],
            ['[[:alpha:]-]', '1', false],
            ['[-[:alpha:]]', 'a', true],
            ['[-[:alpha:]]', '-', true],
            ['[-[:alpha:]]', '1', false],
            ['[a-[:alpha:]]', 'a', true],
            ['[a-[:alpha:]]', '-', true],
            ['[a-[:alpha:]]', 'b', true],
            ['[a-[:alpha:]]', '1', false],
            ['[[:alpha:]-[:digit:]]', 'a', true],
            ['[[:alpha:]-[:digit:]]', '1', true],
            ['[[:alpha:]-[:digit:]]', '-', true],
            ['[[:alpha:]-[:digit:]]', '!', false],
            ['[[:alpha:]--]', 'a', true],
            ['[[:alpha:]--]', '-', true],
            ['[[:alpha:]--]', '1', false],

            // Range with escaped endpoint
            ['[a-\\z]', 'b', true],
            ['[a-\\z]', '?', false],

            // Unknown POSIX character class
            ['[[:foo:]]', '[]', true],
            ['[[:foo:]]', ':]', true],
            ['[[:foo:]]', 'a]', false],
            ['[[:^foo:]]', 'f]', true],
            ['[[:^foo:]]', 'a]', false],

            // Literal `[:` inside a bracket expression
            ['[[:a]:]', 'a:]', true],
            ['[[:a]:]', '[:]', true],
            ['[[:a]:]', '::]', true],
            ['[[:a]:]', '[a:]', false],

            // Trailing newline
            ['a', "a\n", false],
            ['?', "a\n", false],
            ['begin*end', "begin-end\n", false],
            ['*', "a\n", true],

            // Literal backslash
            ['\\', '\\', true],
            ['\\a', '\\a', true],
            ['\\.', '\\.', true],

            // UTF-8
            ['?', 'ж', true],
            ['?', '🚀', true],
            ['?', 'жж', false],
            ['a?c', 'a🚀c', true],
            ['*', 'Привет, мир! 🚀', true],
            ['привет*', 'привет, мир!', true],
            ['[жю]', 'ж', true],
            ['[жю]', 'ю', true],
            ['[жю]', 'a', false],
            ['[а-я]', 'ж', true],
            ['[а-я]', 'a', false],
            ['[!ж]', 'ю', true],
            ['[!ж]', 'ж', false],
            ['ПРИВЕТ*', 'привет, мир!', true, ['caseSensitive' => false]],
            ['??', 'ж🚀', true],
            ['??', '🚀', false],

            // UTF-8 with delimiters
            ['a?b', 'a🚀b', false, ['delimiters' => ['🚀']]],
            ['a?b', 'aжb', true, ['delimiters' => ['🚀']]],
            ['a*b', 'a🚀b', false, ['delimiters' => ['🚀']]],
            ['a**b', 'a🚀b', true, ['delimiters' => ['🚀']]],

            // UTF-8 with escaped characters
            ['ж\\?', 'ж?', true],
            ['ж\\*', 'ж*', true],
            ['[ж\\?]', '?', true],
            ['[ж\\?]', 'ж', true],
            ['[ж\\?]', 'a', false],
            ['[ж\\*]', '*', true],
            ['[ж\\*]', 'ж', true],
            ['[ж\\-я]', '-', true],
            ['[ж\\-я]', 'ж', true],
            ['[ж\\-я]', 'ю', false],
            ['[ж\\]]', ']', true],
            ['[ж\\]]', 'ж', true],
            ['[\\ж]', 'ж', true],
            ['[\\ж]', 'a', false],

            // UTF-8 with POSIX character classes
            ['[ж[:alnum:]]', 'ж', true],
            ['[ж[:alnum:]]', 'a', true],
            ['[ж[:alnum:]]', '?', false],
            ['[Ж]', 'ж', true, ['caseSensitive' => false]],

            // UTF-8 with ranges ending at multi-byte characters
            ['[a-€]', 'a', true],
            ['[a-€]', 'z', true],
            ['[a-€]', '€', true],
            ['[a-€]', 'A', false],
            ['[a-🚀]', 'a', true],
            ['[a-🚀]', 'z', true],
            ['[a-🚀]', '🚀', true],
            ['[a-🚀]', 'A', false],

            // UTF-8 with unclosed bracket expressions
            ['[ж', '[ж', true],
            ['[ж', 'ж', false],

            // UTF-8 with trailing newline
            ['ж', "ж\n", false],
            ['?', "ж\n", false],
            ['начало*конец', "начало-середина-конец\n", false],
            ['*', "ж\n", true],

            // UTF-8 with literal backslash
            ['\\ж', '\\ж', true],
            ['ж\\', 'ж\\', true],
        ];
    }

    #[DataProvider('dataProviderMatchWildcard')]
    public function testMatchWildcard(string $pattern, string $string, bool $expectedResult, array $options = []): void
    {
        $wildcardPattern = $this->getWildcardPattern($pattern, $options);
        $this->assertSame($expectedResult, $wildcardPattern->match($string));
    }

    public function testDisableOptions(): void
    {
        $wildcardPattern = (new WildcardPattern('abc42'))
            ->ignoreCase()
            ->ignoreCase(false);
        $this->assertFalse($wildcardPattern->match('ABC42'));
    }

    public function testPreparedPatternIsCachedBetweenMatchCalls(): void
    {
        $wildcardPattern = new WildcardPattern('begin*end');

        $this->assertTrue($wildcardPattern->match('begin-middle-end'));
        $this->assertFalse($wildcardPattern->match('begin-middle'));
    }

    public function testImmutability(): void
    {
        $original = new WildcardPattern('*');
        $this->assertNotSame($original, $original->ignoreCase());
    }

    #[DataProvider('isDynamicDataProvider')]
    public function testIsDynamic(string $pattern, bool $expected): void
    {
        $this->assertSame($expected, WildcardPattern::isDynamic($pattern));
    }

    public static function isDynamicDataProvider(): array
    {
        return [
            'not-dynamic' => ['just-some-string', false],
            'char' => ['just-some-string?', true],
            'escaped-1' => ['just-some-string?', true],
            'escaped-2' => ['just-some-string\\?', false],
            'escaped-3' => ['just-some-string\\\\?', true],
        ];
    }

    public static function customDelimitersProvider(): array
    {
        return [
            'empty' => ['begin*end', 'begin/end', [], true],
            'dot' => ['begin*end', 'begin.end', ['.'], false],
            'multiple' => ['begin*end', 'begin$end', ['.', '$'], false],
        ];
    }

    #[DataProvider('customDelimitersProvider')]
    public function testCustomDelimiters(string $pattern, string $string, array $delimiters, bool $expected): void
    {
        $wildcardPattern = new WildcardPattern($pattern, $delimiters);
        $this->assertSame($expected, $wildcardPattern->match($string));
    }

    public static function quoteDataProvider(): array
    {
        return [
            'no-pattern' => ['test', 'test'],
            'special-chars' => ['?[]*\\', '\\?\\[\\]\\*\\\\'],
        ];
    }

    #[DataProvider('quoteDataProvider')]
    public function testQuote(string $string, string $expected): void
    {
        $this->assertSame($expected, WildcardPattern::quote($string));
    }

    private function getWildcardPattern(string $pattern, array $options): WildcardPattern
    {
        $wildcardPattern = isset($options['delimiters'])
            ? new WildcardPattern($pattern, $options['delimiters'])
            : new WildcardPattern($pattern);
        if (isset($options['caseSensitive']) && $options['caseSensitive'] === false) {
            $wildcardPattern = $wildcardPattern->ignoreCase();
        }

        return $wildcardPattern;
    }
}
