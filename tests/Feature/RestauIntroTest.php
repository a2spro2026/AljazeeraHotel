<?php

namespace Tests\Feature;

use App\Support\RestauIntro;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RestauIntroTest extends TestCase
{
    private array $direction = [
        'space_admin' => true,
        'space_admin_login' => 'dir.test',
        'space_admin_profil' => 'Direction',
        'space_admin_auth' => null,
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        config(['services.ffmpeg.bin' => 'ffmpeg-absent-pour-test']);
        @unlink(storage_path('app/restau_intro.json'));
    }

    protected function tearDown(): void
    {
        @unlink(storage_path('app/restau_intro.json'));
        parent::tearDown();
    }

    public function test_guest_and_restricted_users_cannot_change_video(): void
    {
        $this->getJson('/admin/api/habillage/restau-video')->assertForbidden();

        $this->withSession(['space_admin' => true, 'space_admin_login' => 'recep.x', 'space_admin_profil' => 'Réception', 'space_admin_auth' => []])
            ->postJson('/admin/api/habillage/restau-video', ['video' => UploadedFile::fake()->create('a.mp4', 100, 'video/mp4')])
            ->assertForbidden();
    }

    public function test_default_video_is_used_by_the_app(): void
    {
        $this->withSession($this->direction)->getJson('/admin/api/habillage/restau-video')
            ->assertOk()->assertJson(['custom' => false, 'convert' => false]);

        $this->get('/restau-aljazeera')->assertOk()->assertSee('/videos/restau-intro.mp4', false);
    }

    public function test_upload_replaces_video_and_reset_restores_default(): void
    {
        $res = $this->withSession($this->direction)
            ->post('/admin/api/habillage/restau-video', ['video' => UploadedFile::fake()->create('soiree.mp4', 500, 'video/mp4')], ['Accept' => 'application/json'])
            ->assertOk()->assertJson(['custom' => true, 'name' => 'soiree.mp4']);

        $file = RestauIntro::meta()['file'];
        $this->assertNotNull($file);
        Storage::disk('public')->assertExists($file);
        $this->get('/restau-aljazeera')->assertOk()->assertSee('/storage/'.$file, false);
        $this->assertStringStartsWith('/storage/restau/intro-', $res->json('url'));

        $this->withSession($this->direction)->deleteJson('/admin/api/habillage/restau-video')
            ->assertOk()->assertJson(['custom' => false]);
        Storage::disk('public')->assertMissing($file);
    }

    public function test_unplayable_format_is_refused_without_ffmpeg_and_non_video_rejected(): void
    {
        $this->withSession($this->direction)
            ->post('/admin/api/habillage/restau-video', ['video' => UploadedFile::fake()->create('clip.avi', 200, 'video/x-msvideo')], ['Accept' => 'application/json'])
            ->assertStatus(422);

        $this->withSession($this->direction)
            ->post('/admin/api/habillage/restau-video', ['video' => UploadedFile::fake()->create('menu.pdf', 50, 'application/pdf')], ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonValidationErrors('video');

        $this->assertNull(RestauIntro::meta()['file']);
    }
}
