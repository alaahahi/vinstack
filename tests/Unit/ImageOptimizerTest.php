<?php

namespace Tests\Unit;

use App\Services\ImageOptimizer;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ImageOptimizerTest extends TestCase
{
    #[Test]
    public function it_reduces_large_jpeg_dimensions_and_file_size(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('GD is not installed.');
        }

        $path = tempnam(sys_get_temp_dir(), 'optimizer-test-').'.jpg';
        $image = imagecreatetruecolor(3200, 2000);

        for ($x = 0; $x < 3200; $x += 40) {
            $color = imagecolorallocate($image, $x % 255, ($x * 3) % 255, ($x * 7) % 255);
            imagefilledrectangle($image, $x, 0, min($x + 39, 3199), 1999, $color);
        }

        imagejpeg($image, $path, 100);
        unset($image);
        $originalBytes = filesize($path);

        try {
            $result = app(ImageOptimizer::class)->optimize($path);
            [$width, $height] = getimagesize($path);

            $this->assertTrue($result['optimized']);
            $this->assertLessThanOrEqual(ImageOptimizer::MAX_DIMENSION, max($width, $height));
            $this->assertLessThan($originalBytes, filesize($path));
        } finally {
            @unlink($path);
        }
    }

    #[Test]
    public function it_leaves_unsupported_files_unchanged(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'optimizer-test-');
        file_put_contents($path, 'not-an-image');

        try {
            $result = app(ImageOptimizer::class)->optimize($path);

            $this->assertFalse($result['optimized']);
            $this->assertSame('not-an-image', file_get_contents($path));
        } finally {
            @unlink($path);
        }
    }
}
