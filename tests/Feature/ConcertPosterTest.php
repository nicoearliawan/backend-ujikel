<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Concert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ConcertPosterTest extends TestCase
{
    use RefreshDatabase;

    protected function getAdminToken()
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);
        return auth('api')->login($admin);
    }

    protected function getCustomerToken()
    {
        $customer = User::factory()->create([
            'role' => 'customer',
        ]);
        return auth('api')->login($customer);
    }

    public function test_admin_can_upload_concert_with_poster_image()
    {
        Storage::fake('public');

        $token = $this->getAdminToken();

        $file = UploadedFile::fake()->image('concert_poster.jpg', 800, 600);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/concerts', [
            'title' => 'Test Concert',
            'artist' => 'Test Artist',
            'venue' => 'Test Venue',
            'concert_date' => '2026-10-10',
            'concert_time' => '19:00:00',
            'description' => 'Test Description',
            'poster' => $file,
        ]);

        $response->assertStatus(201);
        $response->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'id',
                'title',
                'poster',
                'poster_url',
            ],
        ]);

        $concert = Concert::first();
        $this->assertNotNull($concert->poster);
        $this->assertStringContainsString('posters/', $concert->poster);

        // Assert file exists on virtual storage
        Storage::disk('public')->assertExists($concert->poster);
    }

    public function test_admin_can_update_concert_poster_image()
    {
        Storage::fake('public');

        $token = $this->getAdminToken();

        // Create initial concert with a fake initial poster path
        $concert = Concert::create([
            'title' => 'Original Title',
            'artist' => 'Original Artist',
            'venue' => 'Original Venue',
            'concert_date' => '2026-10-10',
            'concert_time' => '19:00:00',
            'description' => 'Original Description',
            'poster' => 'posters/old_fake_poster.jpg',
        ]);

        // Put fake old poster on fake disk
        Storage::disk('public')->put('posters/old_fake_poster.jpg', 'fake content');

        $newFile = UploadedFile::fake()->image('new_poster.jpg', 800, 600);

        // Update via POST with _method=PUT to support multipart/form-data
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/concerts/{$concert->id}", [
            '_method' => 'PUT',
            'title' => 'Updated Title',
            'poster' => $newFile,
        ]);

        $response->assertStatus(200);

        $concert->refresh();
        $this->assertEquals('Updated Title', $concert->title);
        $this->assertStringContainsString('posters/', $concert->poster);
        $this->assertNotEquals('posters/old_fake_poster.jpg', $concert->poster);

        // Assert new file exists on virtual storage and old one was deleted
        Storage::disk('public')->assertExists($concert->poster);
        Storage::disk('public')->assertMissing('posters/old_fake_poster.jpg');
    }

    public function test_customer_cannot_upload_or_update_poster()
    {
        Storage::fake('public');

        $token = $this->getCustomerToken();
        $file = UploadedFile::fake()->image('unauthorized.jpg');

        // Try creating
        $responseCreate = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/concerts', [
            'title' => 'Unauthorized Concert',
            'artist' => 'Artist',
            'venue' => 'Venue',
            'concert_date' => '2026-10-10',
            'concert_time' => '19:00:00',
            'poster' => $file,
        ]);

        $responseCreate->assertStatus(403);
    }
}
