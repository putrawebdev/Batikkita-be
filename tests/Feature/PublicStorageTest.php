<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicStorageTest extends TestCase
{
    public function test_public_storage_files_are_served_from_the_public_disk(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('motifs/example.webp', 'image contents');

        $response = $this->get('/storage/motifs/example.webp')
            ->assertOk()
            ->assertHeader('content-type', 'image/webp');

        $this->assertSame('image contents', $response->streamedContent());
    }

    public function test_missing_public_storage_files_return_not_found(): void
    {
        Storage::fake('public');

        $this->get('/storage/motifs/missing.webp')->assertNotFound();
    }
}
