<?php
declare(strict_types=1);
namespace App\Infrastructure\Image;
final class ImageService
{
    public function __construct(
            private readonly string $uploadsDir,   // BASE_PATH . '/public/uploads'
            private readonly int $maxWidth = 800,
            private readonly int $maxHeight = 800,
    ) {}

    /**
     * @param array $file $_FILES['photo']
     * @return string относительный путь для БД: 'uploads/authors/abc123.jpg'
     */
    public function saveAuthorPhoto(array $file): string
    {
        return $this->saveImage($file, 'authors');
    }

    public function saveBookCover(array $file): string
    {
        return $this->saveImage($file, 'books');
    }

    public function saveSeriesCover(array $file): string
    {
        return $this->saveImage($file, 'series');
    }

    private function saveImage(array $file, string $subdir): string
    {
        // 1. Проверка MIME
        $allowed = ['image/jpeg', 'image/png', 'image/webp'];
        $mime = mime_content_type($file['tmp_name']);
        if (!in_array($mime, $allowed, true)) {
            throw new \InvalidArgumentException('Unsupported image type');
        }

        // 2. Проверка размера (5 MB)
        if ($file['size'] > 5 * 1024 * 1024) {
            throw new \InvalidArgumentException('Image too large (max 5 MB)');
        }

        // 3. Открыть изображение
        $image = $this->createImageFromFile($file['tmp_name'], $mime);
        if ($image === null) {
            throw new \InvalidArgumentException('Cannot read image');
        }

        // 4. Ресайз (если больше max)
        $image = $this->resizeIfNeeded($image, $this->maxWidth, $this->maxHeight);

        // 5. Сохранить в /public/uploads/{subdir}/{random}.jpg
        $filename = bin2hex(random_bytes(16)) . '.jpg';
        $relDir = 'uploads/' . $subdir;
        $absDir = $this->uploadsDir . '/' . $subdir;

        if (!is_dir($absDir)) {
            mkdir($absDir, 0755, true);
        }

        imagejpeg($image, $absDir . '/' . $filename, 85);
        imagedestroy($image);

        return $relDir . '/' . $filename;
    }

    private function createImageFromFile(string $path, string $mime)
    {
        return match ($mime) {
            'image/jpeg' => imagecreatefromjpeg($path),
            'image/png'  => imagecreatefrompng($path),
            'image/webp' => imagecreatefromwebp($path),
            default      => null,
        };
    }

    private function resizeIfNeeded($image, int $maxW, int $maxH)
    {
        $w = imagesx($image);
        $h = imagesy($image);

        if ($w <= $maxW && $h <= $maxH) {
            return $image;
        }

        $ratio = min($maxW / $w, $maxH / $h);
        $newW = (int) round($w * $ratio);
        $newH = (int) round($h * $ratio);

        $resized = imagecreatetruecolor($newW, $newH);

        // Прозрачность для PNG
        imagealphablending($resized, false);
        imagesavealpha($resized, true);

        imagecopyresampled($resized, $image, 0, 0, 0, 0, $newW, $newH, $w, $h);
        imagedestroy($image);

        return $resized;
    }
}