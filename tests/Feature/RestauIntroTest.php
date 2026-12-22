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
        Storage::disk('public')->assertExists($file);
        $this->get('/restau-aljazeera')->assertOk()->assertSee('/videos/restau-intro.mp4', false);
    }

    public function test_library_keeps_every_video_with_its_status(): void
    {
        $api = '/admin/api/habillage/restau-video';
        $up = fn (string $name, array $extra = []) => $this->withSession($this->direction)
            ->post($api, ['video' => UploadedFile::fake()->create($name, 300, 'video/mp4')] + $extra, ['Accept' => 'application/json'])
            ->assertOk();

        $up('premiere.mp4');
        $up('deuxieme.mp4');
        $res = $up('attente.mp4', ['mode' => 'wait']);

        $lib = collect($res->json('library'))->keyBy('name');
        $this->assertSame('aired', $lib['premiere.mp4']['status']);
        $this->assertSame('live', $lib['deuxieme.mp4']['status']);
        $this->assertSame('pending', $lib['attente.mp4']['status']);
        $this->assertSame('aired', $lib[RestauIntro::DEFAULT_NAME]['status']);
        $this->assertSame('deuxieme.mp4', $res->json('name'));

        $first = $lib['premiere.mp4']['id'];
        $this->withSession($this->direction)->postJson("$api/$first/activate")
            ->assertOk()->assertJson(['name' => 'premiere.mp4']);

        $live = RestauIntro::meta()['file'];
        $this->withSession($this->direction)->deleteJson($api.'/'.pathinfo($live, PATHINFO_FILENAME))->assertStatus(422);

        $pending = $lib['attente.mp4']['id'];
        $this->withSession($this->direction)->postJson("$api/$pending/schedule", ['scheduled_at' => now()->subHour()->toIso8601String()])
            ->assertStatus(422);
        $this->withSession($this->direction)->postJson("$api/$pending/schedule", ['scheduled_at' => now()->addHour()->toIso8601String()])
            ->assertOk();

        $this->travel(2)->hours();
        $this->assertSame('attente.mp4', RestauIntro::meta()['name']);
        $this->travelBack();

        $second = $lib['deuxieme.mp4']['id'];
        $this->withSession($this->direction)->deleteJson("$api/$second")->assertOk();
        $this->assertCount(3, RestauIntro::library());
    }

    public function test_old_single_video_format_is_migrated(): void
    {
        Storage::disk('public')->put('restau/intro-20260101-000000-abc123.mp4', str_repeat('x', 2048));
        file_put_contents(storage_path('app/restau_intro.json'), json_encode([
            'file' => 'restau/intro-20260101-000000-abc123.mp4', 'name' => 'ancienne.mp4', 'updated_at' => '2026-01-01T00:00:00+00:00',
        ]));

        $info = RestauIntro::info();
        $this->assertTrue($info['custom']);
        $this->assertSame('ancienne.mp4', $info['name']);
        $this->assertSame('live', $info['library'][0]['status']);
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
