<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Exceptions\AvatarUploadException;
use App\Service\AvatarService;
use PHPUnit\Framework\TestCase;

final class AvatarServiceTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/mk-avatar-' . bin2hex(random_bytes(6));
        mkdir($this->directory, 0775, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/*') ?: [] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }

        if (is_dir($this->directory)) {
            rmdir($this->directory);
        }
    }

    private function service(): AvatarService
    {
        return new AvatarService($this->directory, '/uploads/avatars');
    }

    private function pngFixture(): string
    {
        $path = $this->directory . '/fixture.png';
        $bytes = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Wl5T8sAAAAASUVORK5CYII=',
            true,
        );

        $this->assertIsString($bytes);
        file_put_contents($path, $bytes);

        return $path;
    }

    public function testValidPngIsStoredWithRandomNameAndCanBeDeleted(): void
    {
        $source = $this->pngFixture();
        $service = $this->service();

        $publicPath = $service->storeFromPath($source, (int) filesize($source), 7);

        $this->assertStringStartsWith('/uploads/avatars/', $publicPath);
        $this->assertStringEndsWith('.png', $publicPath);
        $this->assertNotSame('/uploads/avatars/fixture.png', $publicPath);
        $this->assertFileExists($this->directory . '/' . basename($publicPath));

        $service->delete($publicPath);
        $this->assertFileDoesNotExist($this->directory . '/' . basename($publicPath));
    }

    public function testRejectsNonImageContent(): void
    {
        $path = $this->directory . '/not-image.txt';
        file_put_contents($path, 'to nie jest obraz');

        $this->expectException(AvatarUploadException::class);
        $this->service()->validateFile($path, (int) filesize($path));
    }

    public function testRejectsOversizedFileBeforeReadingIt(): void
    {
        $path = $this->directory . '/big.png';
        file_put_contents($path, 'x');

        $this->expectException(AvatarUploadException::class);
        $this->service()->validateFile($path, AvatarService::MAX_BYTES + 1);
    }

    public function testRejectsEmptyFile(): void
    {
        $path = $this->directory . '/empty.png';
        file_put_contents($path, '');

        $this->expectException(AvatarUploadException::class);
        $this->service()->validateFile($path, 0);
    }

    public function testDeleteIgnoresPathsOutsideUploadDirectory(): void
    {
        $protected = $this->directory . '/keep.txt';
        file_put_contents($protected, 'keep');

        $this->service()->delete('/images/keep.txt');
        $this->service()->delete('../keep.txt');

        $this->assertFileExists($protected);
    }
}
