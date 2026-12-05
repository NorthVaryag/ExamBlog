<?php

declare(strict_types=1);

namespace App\Support;

use App\Support\Exception\BadRequestException;

final class Pagination
{
    public readonly int $pages;

    public readonly int $offset;

    public function __construct(
        public readonly int $page,
        public readonly int $perPage,
        public readonly int $total,
        private readonly string $basePath,
        private readonly array $query = [],
    ) {
        $this->pages = max(1, (int) ceil($total / max(1, $perPage)));
        $this->offset = ($page - 1) * $perPage;
    }

    public static function parsePage(array $query): int
    {
        if (!array_key_exists('page', $query)) {
            return 1;
        }

        $value = $query['page'];

        if (!is_string($value) || preg_match('/^[1-9][0-9]{0,6}$/', $value) !== 1) {
            throw new BadRequestException('Некорректный номер страницы.');
        }

        return (int) $value;
    }

    public function hasPrev(): bool
    {
        return $this->page > 1;
    }

    public function hasNext(): bool
    {
        return $this->page < $this->pages;
    }

    public function url(int $page): string
    {
        $query = $this->query;

        if ($page > 1) {
            $query['page'] = $page;
        }

        return $this->basePath . ($query === [] ? '' : '?' . http_build_query($query));
    }

    public function window(): array
    {
        if ($this->pages <= 7) {
            return range(1, $this->pages);
        }

        $numbers = array_unique([
            1,
            $this->page - 1,
            $this->page,
            $this->page + 1,
            $this->pages,
        ]);

        $numbers = array_values(array_filter(
            $numbers,
            fn (int $number): bool => $number >= 1 && $number <= $this->pages,
        ));
        sort($numbers);

        $result = [];
        $previous = 0;

        foreach ($numbers as $number) {
            if ($previous !== 0 && $number - $previous > 1) {
                $result[] = 0;
            }

            $result[] = $number;
            $previous = $number;
        }

        return $result;
    }
}
