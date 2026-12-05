<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class StorageFallbackTest extends TestCase
{
    public function test_storage_fallback_serves_public_file_and_blocks_path_traversal(): void
    {
        $testDir = storage_path('app/public/test-fallback');
        $testFile = $testDir . DIRECTORY_SEPARATOR . 'sample.txt';

        File::ensureDirectoryExists($testDir);
        File::put($testFile, 'cbt-fallback-ok');

        try {
            $response = $this->get('/storage/test-fallback/sample.txt');
            $response->assertOk();
            $this->assertSame('cbt-fallback-ok', $response->streamedContent() ?: file_get_contents($response->getFile()->getPathname()));

            $this->get('/storage/../.gitignore')->assertNotFound();
            $this->get('/storage/../../.env')->assertNotFound();
            $this->get('/storage/test-fallback')->assertNotFound();
            $this->get('/storage/does-not-exist.png')->assertNotFound();
        } finally {
            File::deleteDirectory($testDir);
        }
    }
}
