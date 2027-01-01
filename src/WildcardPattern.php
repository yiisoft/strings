<?php

declare(strict_types=1);

namespace Yiisoft\Strings;

use function implode;
use function preg_match;
use function preg_quote;
use function preg_replace;
use function str_contains;
use function strcspn;
use function strlen;
use function strtr;
use function substr;

/**
 * A wildcard pattern to match strings against.
 *
 * - `\` escapes other special characters if usage of escape character is not turned off.
 * - `*` matches any string including the empty string except it has a delimiter (`/` and `\` by default).
 * - `**` matches any string including the empty string and delimiters.
 * - `?` matches any single character except delimiters (`/` and `\` by default).
 * - `[seq]` matches any character in seq.
 * - `[a-z]` matches any character from a to z.
 * - `[!seq]` matches any character not in seq.
 * - `[[:alnum:]]` matches POSIX style character classes,
 *   see {@see https://www.php.net/manual/en/regexp.reference.character-classes.php}.
 */
final class WildcardPattern
{
    private const POSIX_CHARACTER_CLASSES = [
        'alnum' => true,
        'alpha' => true,
        'ascii' => true,
        'blank' => true,
        'cntrl' => true,
        'digit' => true,
        'graph' => true,
        'lower' => true,
        'print' => true,
        'punct' => true,
        'space' => true,
        'upper' => true,
        'word' => true,
        'xdigit' => true,
    ];

    private const CHARACTER_CLASS_ESCAPE_MAP = [
        ':' => '\\:',
        '^' => '\\^',
        '#' => '\\#',
        '.' => '\\.',
        '=' => '\\=',
    ];

    private bool $ignoreCase = false;

    /**
     * @var non-empty-string|null
     */
    private ?string $patternPrepared = null;

    /**
     * @param string $pattern The shell wildcard pattern to match against.
     * @param string[] $delimiters Delimiters to consider for "*" (`/` and `\` by default).
     */
    public function __construct(
        private string $pattern,
        private array $delimiters = ['\\\\', '/'],
    ) {}

    /**
     * Checks if the passed string would match the given shell wildcard pattern.
     *
     * @param string $string The tested string.
     *
     * @return bool Whether the string matches pattern or not.
     */
    public function match(string $string): bool
    {
        if ($this->pattern === '**') {
            return true;
        }

        return preg_match($this->getPatternPrepared(), $string) === 1;
    }

    /**
     * Make pattern case insensitive.
     */
    public function ignoreCase(bool $flag = true): self
    {
        $new = clone $this;
        $new->patternPrepared = null;
        $new->ignoreCase = $flag;

        return $new;
    }

    /**
     * Returns whether the pattern contains a dynamic part i.e.
     * has unescaped "*",  "{", "?", or "[" character.
     *
     * @param string $pattern The pattern to check.
     *
     * @return bool Whether the pattern contains a dynamic part.
     */
    public static function isDynamic(string $pattern): bool
    {
        /** @var string $pattern `$rule` and `$replacement` always correct, so `preg_replace` always returns string */
        $pattern = preg_replace('/\\\\./', '', $pattern);
        return preg_match('/[*{?\[]/', $pattern) === 1;
    }

    /**
     * Escapes pattern characters in a string.
     *
     * @param string $string Source string.
     *
     * @return string String with pattern characters escaped.
     */
    public static function quote(string $string): string
    {
        /** @var string `$rule` and `$replacement` always correct, so `preg_replace` always returns string */
        return preg_replace('#([\\\\?*\\[\\]])#', '\\\\$1', $string);
    }

    /**
     * @return non-empty-string
     */
    private function getPatternPrepared(): string
    {
        if ($this->patternPrepared !== null) {
            return $this->patternPrepared;
        }

        $pattern = '#^' . $this->getRegexPattern() . '\z#us';

        if ($this->ignoreCase) {
            $pattern .= 'i';
        }

        $this->patternPrepared = $pattern;

        return $this->patternPrepared;
    }

    private function getRegexPattern(): string
    {
        $pattern = $this->pattern;
        $length = strlen($pattern);

        if (strcspn($pattern, '\\*?[') === $length) {
            return preg_quote($pattern, '#');
        }

        $regex = '';
        $index = 0;
        $notDelimiters = $this->delimiters === []
            ? null
            : '[^' . preg_quote(implode('', $this->delimiters), '#') . ']';
        $hasClosingBracket = str_contains($pattern, ']');
        $bracketExpressionMayBeClosed = $hasClosingBracket;

        while ($index < $length) {
            $char = $pattern[$index];

            if ($char === '\\') {
                if ($index + 1 < $length) {
                    $next = $pattern[$index + 1];
                    if ($next === '\\' || $next === '*' || $next === '?' || $next === '[' || $next === ']') {
                        $regex .= '\\' . $next;
                        $index += 2;
                        continue;
                    }
                }

                $regex .= '\\\\';
                $index++;
                continue;
            }

            if ($char === '*') {
                if ($index + 1 < $length && $pattern[$index + 1] === '*') {
                    $regex .= '.*';
                    $index += 2;
                    continue;
                }

                $regex .= $notDelimiters === null ? '.*' : $notDelimiters . '*';
                $index++;
                continue;
            }

            if ($char === '?') {
                $regex .= $notDelimiters ?? '.';
                $index++;
                continue;
            }

            if (
                $char === '['
                && $hasClosingBracket
                && (
                    $bracketExpressionMayBeClosed
                    || $this->getPosixClassLength($pattern, $index, $length) !== null
                )
            ) {
                $bracketExpression = $this->processBracketExpression($index, $pattern, $length);
                if ($bracketExpression !== null) {
                    $regex .= $bracketExpression;
                    continue;
                }

                // Only a POSIX class opening bracket can still use its consumed closing bracket.
                $bracketExpressionMayBeClosed = false;
            }

            if ($char === '[') {
                $regex .= '\\[';
                $index++;
                continue;
            }

            $literalLength = strcspn($pattern, '\\*?[', $index);
            $regex .= preg_quote(substr($pattern, $index, $literalLength), '#');
            $index += $literalLength;
        }

        return $regex;
    }

    private function getPosixClassLength(string $pattern, int $index, int $length): ?int
    {
        if ($index >= $length || $pattern[$index] !== '[' || $index + 3 >= $length || $pattern[$index + 1] !== ':') {
            return null;
        }

        $nameStart = $index + 2;
        if ($pattern[$nameStart] === '^') {
            $nameStart++;
        }

        $nameLength = strcspn($pattern, ':]', $nameStart);
        $nameEnd = $nameStart + $nameLength;
        if (
            $nameEnd + 1 >= $length
            || $pattern[$nameEnd] !== ':'
            || $pattern[$nameEnd + 1] !== ']'
            || !isset(self::POSIX_CHARACTER_CLASSES[substr($pattern, $nameStart, $nameLength)])
        ) {
            return null;
        }

        return $nameEnd + 2 - $index;
    }

    /**
     * @param int $index Position of the opening bracket. Updated to the position after the closing bracket.
     *
     * @return string|null Regular expression fragment or `null` if the bracket expression is not closed.
     */
    private function processBracketExpression(int &$index, string $pattern, int $length): ?string
    {
        $position = $index + 1;
        $negated = false;

        if ($position < $length && $pattern[$position] === '!') {
            $negated = true;
            $position++;
        }

        $content = '';
        $hasContent = false;
        $previousIsPosixClass = false;

        while ($position < $length) {
            $literalLength = strcspn($pattern, '\\[]-', $position);
            if ($literalLength > 0) {
                $content .= strtr(substr($pattern, $position, $literalLength), self::CHARACTER_CLASS_ESCAPE_MAP);
                $position += $literalLength;
                $hasContent = true;
                $previousIsPosixClass = false;
                continue;
            }

            $char = $pattern[$position];

            if ($char === ']') {
                if ($hasContent) {
                    $index = $position + 1;

                    return '[' . ($negated ? '^' : '') . $content . ']';
                }

                $content .= '\\]';
                $position++;
                $hasContent = true;
                $previousIsPosixClass = false;
                continue;
            }

            if ($char === '-') {
                $isNextToPosixClass = $previousIsPosixClass
                    || $this->getPosixClassLength($pattern, $position + 1, $length) !== null;
                $content .= $isNextToPosixClass ? '\\-' : '-';
                $position++;
                $hasContent = true;
                $previousIsPosixClass = false;
                continue;
            }

            if ($char === '\\') {
                if ($position + 1 < $length) {
                    $content .= preg_quote($pattern[$position + 1], '#');
                    $position += 2;
                } else {
                    $content .= '\\\\';
                    $position++;
                }
                $hasContent = true;
                $previousIsPosixClass = false;
                continue;
            }

            $posixClassLength = $this->getPosixClassLength($pattern, $position, $length);
            if ($posixClassLength !== null) {
                $content .= substr($pattern, $position, $posixClassLength);
                $position += $posixClassLength;
                $hasContent = true;
                $previousIsPosixClass = true;
                continue;
            }

            $content .= '\\[';
            $position++;
            $hasContent = true;
            $previousIsPosixClass = false;
        }

        return null;
    }
}
