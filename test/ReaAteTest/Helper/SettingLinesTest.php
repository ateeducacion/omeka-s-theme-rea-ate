<?php

declare(strict_types=1);

namespace ReaAteTest\Helper;

use OmekaTheme\Helper\SettingLines;
use PHPUnit\Framework\TestCase;

class SettingLinesTest extends TestCase
{
    public function testSkipsEmptyLinesAndComments(): void
    {
        $this->assertSame(
            ['schema:about', 'lrmi:teaches'],
            (new SettingLines())("# comment\r\n schema:about \r\n\r\nlrmi:teaches\n  # other")
        );
        $this->assertSame([], (new SettingLines())(''));
        $this->assertSame([], (new SettingLines())(null));
    }

    public function testSplitsOnTheLiteralLineBreakOldVersionsSaved(): void
    {
        $this->assertSame(['schema:about', 'lrmi:teaches'], (new SettingLines())('schema:about\nlrmi:teaches'));
    }
}
