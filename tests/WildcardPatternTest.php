<?php

declare(strict_types=1);

namespace Yiisoft\Strings\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiisoft\Strings\WildcardPattern;

final class WildcardPatternTest extends TestCase
{
    /**
     * Data provider for {@see testMatchWildcard()}.
     *
     * @return array test data.
     */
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
            'empty, ? matches a character' => ['begin?end', 'begin1end', [], true],
            'empty, ? matches a slash' => ['begin?end', 'begin/end', [], true],
            'empty, ? needs a character' => ['begin?end', 'beginend', [], false],
            'empty, ? does not make the previous character optional' => ['begin?end', 'begiend', [], false],
            'empty, ? at the start' => ['?end', '1end', [], true],
            'empty, several ?' => ['begin??end', 'begin12end', [], true],
            'empty, escaped ?' => ['begin\\?end', 'begin?end', [], true],
            'empty, ? in brackets' => ['begin[?]end', 'begin?end', [], true],
            'empty, ? in brackets does not match another character' => ['begin[?]end', 'begin.end', [], false],
            'empty, * in brackets does not match another character' => ['begin[*]end', 'begin.end', [], false],
            'empty, ? in negated brackets' => ['begin[!?]end', 'begin?end', [], false],
            '? in brackets' => ['begin[?]end', 'begin?end', ['/'], true],
            '* in brackets' => ['begin[a*]end', 'begin*end', ['/'], true],
            '? after escaped brackets' => ['\\[?\\]', '[a]', ['/'], true],
            'dot' => ['begin*end', 'begin.end', ['.'], false],
            'multiple' => ['begin*end', 'begin$end', ['.', '$'], false],
        ];
    }

    #[DataProvider('customDelimitersProvider')]
    public function testCustomDelimiters(string $pattern, string $string, array $delimiters, bool $expected): void
    {
        $wildcardPattern = $wildcardPattern = new WildcardPattern($pattern, $delimiters);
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
        $wildcardPattern = new WildcardPattern($pattern);
        if (isset($options['caseSensitive']) && $options['caseSensitive'] === false) {
            $wildcardPattern = $wildcardPattern->ignoreCase();
        }

        return $wildcardPattern;
    }
}
