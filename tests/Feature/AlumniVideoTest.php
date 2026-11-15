<?php

namespace Tests\Feature;

use App\Models\MentorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Video alumni di Beranda siswa: dipilih otomatis dari profil alumni, tanpa pengaturan admin.
 * Mode klik dulu baru dimuat, jadi HTML awal tidak boleh memuat iframe atau gambar dari YouTube.
 */
class AlumniVideoTest extends TestCase
{
    use RefreshDatabase;

    private const VIDEO_A = 'abcDEF12345';
    private const VIDEO_B = 'ghiJKL67890';
    private const VIDEO_C = 'mnoPQR_-abc';
    private const VIDEO_D = 'stuVWX12-_9';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    private function student(): User
    {
        $user = new User(['name' => 'Siswa Video', 'email' => 'siswa-video@contoh.test', 'password' => 'rahasia123']);
        $user->role = User::ROLE_USER;
        $user->email_verified_at = now();
        $user->save();

        return $user;
    }

    private function alumni(string $nama, ?string $youtube, bool $visible = true, ?string $beasiswa = null): MentorProfile
    {
        return MentorProfile::withoutGlobalScopes()->create([
            'nama' => $nama, 'youtube' => $youtube, 'is_visible' => $visible, 'beasiswa' => $beasiswa,
        ]);
    }

    public function test_section_is_hidden_when_no_alumni_has_video(): void
    {
        // Data contoh dari seeder belum punya video.
        $this->actingAs($this->student())->get('/')->assertOk()
            ->assertDontSee('Dengar cerita kakak alumni')
            ->assertDontSee('data-video-id', false);
    }

    public function test_alumni_with_video_appears_automatically(): void
    {
        $this->alumni('Kak Rina Uji', self::VIDEO_A, true, 'Beasiswa Contoh Uji');

        $this->actingAs($this->student())->get('/')->assertOk()
            ->assertSee('Dengar cerita kakak alumni')
            ->assertSee('Kak Rina Uji')
            ->assertSee('Beasiswa Contoh Uji')
            ->assertSee('data-video-id="'.self::VIDEO_A.'"', false)
            ->assertSee('Tonton di YouTube')
            ->assertSee('https://www.youtube.com/watch?v='.self::VIDEO_A, false);
    }

    public function test_video_is_not_loaded_until_clicked(): void
    {
        $this->alumni('Kak Rina Uji', self::VIDEO_A);

        $response = $this->actingAs($this->student())->get('/')->assertOk();

        // Belum ada iframe, tidak ada gambar sampul dari situs luar.
        $response->assertDontSee('<iframe', false)
            ->assertDontSee('youtube-nocookie.com', false)
            ->assertDontSee('ytimg.com', false);
    }

    public function test_at_most_two_videos_are_shown(): void
    {
        foreach ([self::VIDEO_A, self::VIDEO_B, self::VIDEO_C, self::VIDEO_D] as $i => $id) {
            $this->alumni('Alumni Uji '.($i + 1), $id);
        }

        $html = $this->actingAs($this->student())->get('/')->assertOk()->getContent();

        $this->assertSame(2, substr_count($html, 'data-video-id='));
    }

    public function test_selection_is_random_across_page_loads(): void
    {
        foreach ([self::VIDEO_A, self::VIDEO_B, self::VIDEO_C, self::VIDEO_D] as $i => $id) {
            $this->alumni('Alumni Uji '.($i + 1), $id);
        }
        $student = $this->student();

        $seen = [];
        for ($i = 0; $i < 25; $i++) {
            $html = $this->actingAs($student)->get('/')->getContent();
            foreach ([self::VIDEO_A, self::VIDEO_B, self::VIDEO_C, self::VIDEO_D] as $id) {
                if (str_contains($html, 'data-video-id="'.$id.'"')) {
                    $seen[$id] = true;
                }
            }
        }

        // Dua video per muatan dari empat alumni: dalam 25 muatan harus lebih dari dua video berbeda yang pernah tampil.
        $this->assertGreaterThan(2, count($seen));
    }

    public function test_hidden_alumni_video_is_not_used(): void
    {
        $this->alumni('Alumni Tersembunyi Uji', self::VIDEO_A, false);

        $this->actingAs($this->student())->get('/')->assertOk()
            ->assertDontSee('Alumni Tersembunyi Uji')
            ->assertDontSee('Dengar cerita kakak alumni');
    }

    public function test_alumni_without_video_or_with_blank_video_is_skipped(): void
    {
        $this->alumni('Tanpa Video Uji', null);
        $this->alumni('Video Kosong Uji', '');

        // Nama mereka boleh tetap ada di kartu alumni biasa, tapi tidak ada pemutar video.
        $this->actingAs($this->student())->get('/')->assertOk()
            ->assertDontSee('Dengar cerita kakak alumni')
            ->assertDontSee('data-video-id', false)
            ->assertDontSee('Kenalan dengan Tanpa Video Uji')
            ->assertDontSee('Kenalan dengan Video Kosong Uji');
    }

    public function test_malformed_video_id_is_never_rendered(): void
    {
        // Bukan ID YouTube 11 karakter, jadi tidak boleh sampai ke pemutar.
        $this->alumni('Id Salah Uji', 'abc123');
        $this->alumni('Id Aneh Uji', 'a"onload="x1');

        $this->actingAs($this->student())->get('/')->assertOk()
            ->assertDontSee('Dengar cerita kakak alumni')
            ->assertDontSee('data-video-id', false)
            ->assertDontSee('onload=', false)
            ->assertDontSee('Kenalan dengan Id Salah Uji')
            ->assertDontSee('Kenalan dengan Id Aneh Uji');
    }

    public function test_guest_landing_page_has_no_video_section(): void
    {
        $this->alumni('Kak Rina Uji', self::VIDEO_A);

        $this->get('/')->assertOk()
            ->assertDontSee('Dengar cerita kakak alumni')
            ->assertDontSee('data-video-id', false);
    }

    public function test_mentor_and_admin_do_not_get_the_beranda(): void
    {
        $this->alumni('Kak Rina Uji', self::VIDEO_A);

        $mentor = new User(['name' => 'Mentor Uji', 'email' => 'mentor-video@contoh.test', 'password' => 'rahasia123']);
        $mentor->role = User::ROLE_MENTOR;
        $mentor->email_verified_at = now();
        $mentor->save();

        $this->actingAs($mentor)->get('/')->assertRedirect('/mentor');
    }

    public function test_video_script_is_in_the_bundle_source(): void
    {
        // Pemutar dimuat lewat resources/js/app.js; pastikan skripnya memakai mode privasi dan memeriksa ID.
        $js = file_get_contents(base_path('resources/js/app.js'));

        $this->assertStringContainsString('youtube-nocookie.com/embed/', $js);
        $this->assertStringContainsString('[A-Za-z0-9_-]{11}', $js);
    }
}
