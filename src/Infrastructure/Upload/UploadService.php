<?php

declare(strict_types=1);

namespace App\Infrastructure\Upload;

use App\Support\Config;
use finfo;
use Psr\Http\Message\UploadedFileInterface;
use RuntimeException;

final class UploadService
{
    private const MIME_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    public function __construct(private readonly Config $config)
    {
    }

    public function validate(UploadedFileInterface $file): ?string
    {
        $error = $file->getError();

        if ($error !== UPLOAD_ERR_OK) {
            return match ($error) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Файл превышает допустимый размер.',
                UPLOAD_ERR_PARTIAL => 'Файл был загружен не полностью.',
                default => 'Не удалось загрузить файл.',
            };
        }

        $size = $file->getSize();

        if ($size === null || $size <= 0) {
            return 'Загруженный файл пуст.';
        }

        if ($size > $this->config->uploadMaxSize) {
            return sprintf('Размер файла не должен превышать %s МБ.', $this->megabytes($this->config->uploadMaxSize));
        }

        $path = $this->temporaryPath($file);
        $mime = $path !== null ? $this->detectMime($path) : null;

        if ($mime === null || !isset(self::MIME_TYPES[$mime])) {
            return 'Допустимы только изображения JPEG, PNG, WebP и GIF.';
        }

        if (@getimagesize($path) === false) {
            return 'Файл не является корректным изображением.';
        }

        return null;
    }

    public function store(UploadedFileInterface $file): string
    {
        $message = $this->validate($file);

        if ($message !== null) {
            throw new RuntimeException($message);
        }

        $path = $this->temporaryPath($file);
        $mime = $path !== null ? $this->detectMime($path) : null;

        if ($mime === null || !isset(self::MIME_TYPES[$mime])) {
            throw new RuntimeException('Не удалось определить тип файла.');
        }

        $relativeDirectory = $this->config->uploadsPath . '/' . date('Y') . '/' . date('m');
        $directory = $this->config->publicPath . $relativeDirectory;

        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Не удалось создать директорию для загрузок.');
        }

        $name = bin2hex(random_bytes(16)) . '.' . self::MIME_TYPES[$mime];
        $file->moveTo($directory . '/' . $name);

        return $relativeDirectory . '/' . $name;
    }

    public function delete(?string $relativePath): void
    {
        if ($relativePath === null || $relativePath === '') {
            return;
        }

        $base = realpath($this->config->publicPath . $this->config->uploadsPath);
        $full = realpath($this->config->publicPath . $relativePath);

        if ($base === false || $full === false) {
            return;
        }

        if (!str_starts_with($full, $base . DIRECTORY_SEPARATOR) || !is_file($full)) {
            return;
        }

        @unlink($full);
    }

    private function temporaryPath(UploadedFileInterface $file): ?string
    {
        $path = $file->getStream()->getMetadata('uri');

        return is_string($path) && is_file($path) ? $path : null;
    }

    private function detectMime(string $path): ?string
    {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);

        return is_string($mime) ? $mime : null;
    }

    private function megabytes(int $bytes): string
    {
        return rtrim(rtrim(number_format($bytes / 1048576, 1, '.', ''), '0'), '.');
    }
}
