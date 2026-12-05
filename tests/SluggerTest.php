<?php

declare(strict_types=1);

namespace Tests;

use App\Infrastructure\Slug\Slugger;
use PHPUnit\Framework\TestCase;

final class SluggerTest extends TestCase
{
    public function testTransliteratesCyrillic(): void
    {
        $this->assertSame('privet-mir', (new Slugger())->slugify('Привет, мир!'));
        $this->assertSame('shchuka', (new Slugger())->slugify('Щука'));
    }

    public function testNormalizesLatin(): void
    {
        $this->assertSame('hello-world', (new Slugger())->slugify('  Hello   World  '));
    }

    public function testReturnsEmptyStringForSymbolsOnly(): void
    {
        $this->assertSame('', (new Slugger())->slugify('!!! ???'));
    }

    public function testUniqueAddsSuffix(): void
    {
        $taken = ['post', 'post-2'];
        $slug = (new Slugger())->unique('post', static fn (string $s): bool => in_array($s, $taken, true));

        $this->assertSame('post-3', $slug);
    }
}
