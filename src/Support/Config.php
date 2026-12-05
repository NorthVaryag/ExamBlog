<?php

declare(strict_types=1);

namespace App\Support;

final readonly class Config
{
    public function __construct(
        public string $env,
        public bool $debug,
        public string $url,
        public string $name,
        public string $timezone,
        public string $rootPath,
        public string $publicPath,
        public string $templatesPath,
        public string $cachePath,
        public string $logPath,
        public string $uploadsPath,
        public int $uploadMaxSize,
        public int $perPage,
        public int $sessionLifetime,
        public string $dbDriver,
        public string $dbHost,
        public int $dbPort,
        public string $dbName,
        public string $dbUser,
        public string $dbPass,
    ) {
    }

    public static function fromArray(array $settings): self
    {
        return new self(...$settings);
    }

    public function isProduction(): bool
    {
        return $this->env === 'production';
    }

    public function isSecure(): bool
    {
        return str_starts_with($this->url, 'https://');
    }

    public function siteUrl(string $path = ''): string
    {
        return $this->url . $path;
    }
}
