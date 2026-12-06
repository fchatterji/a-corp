<?php

namespace Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HelpersTest extends TestCase
{
    /**
     * @return iterable<string, array{mixed, bool}>
     */
    public static function days(): iterable
    {
        yield 'valid day' => ['2017-02-09', true];
        yield 'leap day' => ['2024-02-29', true];
        yield 'not a leap year' => ['2023-02-29', false];
        yield 'month 13' => ['2017-13-01', false];
        yield 'no zero padding' => ['2017-2-9', false];
        yield 'trailing garbage' => ['2017-02-09x', false];
        yield 'words' => ['yesterday', false];
        yield 'empty' => ['', false];
        yield 'not a string' => [20170209, false];
        yield 'null' => [null, false];
    }

    #[DataProvider('days')]
    public function testIsValidDay(mixed $day, bool $expected): void
    {
        self::assertSame($expected, isValidDay($day));
    }

    public function testEscapeNeutralisesHtml(): void
    {
        self::assertSame(
            '&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt; &amp; &#039;',
            e('<script>alert("x")</script> & \''),
        );
    }

    public function testEscapeAcceptsNonStrings(): void
    {
        self::assertSame('42', e(42));
        self::assertSame('', e(null));
    }

    public function testEnvFallsBackToDefault(): void
    {
        self::assertSame('fallback', env('ACORP_TEST_UNSET_VARIABLE', 'fallback'));
        self::assertNull(env('ACORP_TEST_UNSET_VARIABLE'));
    }
}
