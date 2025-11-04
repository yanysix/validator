<?php

namespace ImageHandler\Src;

use FileUploader\Src\FileUploader;
use Exception;

class ImageHandler
{
    protected FileUploader $uploader;
    protected ?string $savedFile = null;

    public function __construct(array $file)
    {
        $this->uploader = new FileUploader($file, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], 5 * 1024 * 1024);
    }

    /**
     * Загружает изображение в указанную директорию
     */
    public function upload(string $directory, ?string $fileName = null): bool
    {
        $saved = $this->uploader->save($directory, $fileName);
        if (!$saved) {
            return false;
        }
        $this->savedFile = rtrim($directory, '/') . '/' . $saved;
        return true;
    }

    /**
     * Возвращает путь к сохранённому файлу
     */
    public function getPath(): ?string
    {
        return $this->savedFile;
    }

    /**
     * Создаёт миниатюру изображения
     */
    public function resize(int $width, int $height, ?string $saveAs = null): ?string
    {
        if (!$this->savedFile || !file_exists($this->savedFile)) {
            throw new Exception('Файл не загружен');
        }

        $info = getimagesize($this->savedFile);
        if (!$info) {
            throw new Exception('Невозможно получить информацию о изображении');
        }

        [$srcWidth, $srcHeight] = $info;
        $mime = $info['mime'];

        switch ($mime) {
            case 'image/jpeg':
                $srcImage = imagecreatefromjpeg($this->savedFile);
                break;
            case 'image/png':
                $srcImage = imagecreatefrompng($this->savedFile);
                break;
            case 'image/gif':
                $srcImage = imagecreatefromgif($this->savedFile);
                break;
            case 'image/webp':
                $srcImage = imagecreatefromwebp($this->savedFile);
                break;
            default:
                throw new Exception('Недопустимый формат изображения');
        }

        $dstImage = imagecreatetruecolor($width, $height);

        // Сохраняем прозрачность для PNG и GIF
        if (in_array($mime, ['image/png', 'image/gif'])) {
            imagecolortransparent($dstImage, imagecolorallocatealpha($dstImage, 0, 0, 0, 127));
            imagealphablending($dstImage, false);
            imagesavealpha($dstImage, true);
        }

        imagecopyresampled($dstImage, $srcImage, 0, 0, 0, 0, $width, $height, $srcWidth, $srcHeight);

        $savePath = $saveAs ?: $this->savedFile;
        switch ($mime) {
            case 'image/jpeg':
                imagejpeg($dstImage, $savePath, 90);
                break;
            case 'image/png':
                imagepng($dstImage, $savePath);
                break;
            case 'image/gif':
                imagegif($dstImage, $savePath);
                break;
            case 'image/webp':
                imagewebp($dstImage, $savePath);
                break;
        }

        imagedestroy($srcImage);
        imagedestroy($dstImage);

        return $savePath;
    }

    /**
     * Возвращает ошибки загрузки
     */
    public function errors(): array
    {
        return $this->uploader->errors();
    }
}
