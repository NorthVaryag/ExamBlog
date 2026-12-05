<?php

declare(strict_types=1);

namespace Tests;

use App\Support\Exception\BadRequestException;
use App\Support\Pagination;
use PHPUnit\Framework\TestCase;

final class PaginationTest extends TestCase
{
    public function testCalculatesPagesAndOffset(): void
    {
        $pagination = new Pagination(3, 10, 45, '/');

        $this->assertSame(5, $pagination->pages);
        $this->assertSame(20, $pagination->offset);
        $this->assertTrue($pagination->hasPrev());
        $this->assertTrue($pagination->hasNext());
    }

    public function testEmptyListHasSinglePage(): void
    {
        $pagination = new Pagination(1, 10, 0, '/');

        $this->assertSame(1, $pagination->pages);
        $this->assertFalse($pagination->hasNext());
    }

    public function testBuildsUrls(): void
    {
        $pagination = new Pagination(1, 10, 50, '/search', ['q' => 'php']);

        $this->assertSame('/search?q=php', $pagination->url(1));
        $this->assertSame('/search?q=php&page=2', $pagination->url(2));
    }

    public function testWindowContainsGaps(): void
    {
        $pagination = new Pagination(5, 10, 200, '/');

        $this->assertSame([1, 0, 4, 5, 6, 0, 20], $pagination->window());
    }

    public function testParsePage(): void
    {
        $this->assertSame(1, Pagination::parsePage([]));
        $this->assertSame(7, Pagination::parsePage(['page' => '7']));
    }

    public function testParsePageRejectsInvalidValue(): void
    {
        $this->expectException(BadRequestException::class);

        Pagination::parsePage(['page' => '-1']);
    }
}
