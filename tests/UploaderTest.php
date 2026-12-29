<?php

namespace Tests;

use App\Core\Uploader;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class UploaderTest extends TestCase
{
    #[DataProvider('files')]
    public function testActiveContentIsRejectedEvenWhenConfigured(string $name, string $content, bool $accepted): void
    {
        $path = tempnam(sys_get_temp_dir(), 'upload');
        file_put_contents($path, $content);

        try {
            $errors = Uploader::validate(
                ['name' => $name, 'tmp_name' => $path, 'size' => strlen($content), 'error' => UPLOAD_ERR_OK],
                ['txt', 'svg', 'html', 'php']
            );
        } finally {
            unlink($path);
        }

        $this->assertSame($accepted, $errors === [], implode(' ', $errors));
    }

    public static function files(): array
    {
        return [
            ['note.txt', 'plain text', true],
            ['image.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>', false],
            ['page.HTML', '<p>x</p>', false],
            ['shell.php', '<?php echo 1;', false],
        ];
    }
}
