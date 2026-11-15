<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Competition;
use App\Models\MentorProfile;
use App\Models\ReviewRequest;
use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Tanggal berakhir beasiswa dan lomba.
 * Hilang dari siswa setelah lewat (akhir hari, zona Asia/Jakarta), tetap ada untuk admin.
 */
class ExpiryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        // Patokan waktu: 15 Nov 2026 pukul 10.00 WIB.
        Carbon::setTestNow(Carbon::parse('2026-11-15 10:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function user(string $email, string $role = 'user'): User
    {
        $user = new User(['name' => ucfirst($role).' Uji', 'email' => $email, 'password' => 'rahasia123']);
        $user->role = $role;
        $user->email_verified_at = now();
        $user->save();

        return $user;
    }

    private function student(): User
    {
        return $this->user('siswa-tanggal@contoh.test');
    }

    private function admin(): User
    {
        return $this->user('admin-tanggal@contoh.test', 'admin');
    }

    private function scholarship(string $nama, ?string $endsOn): Scholarship
    {
        return Scholarship::create(['nama' => $nama, 'ends_on' => $endsOn, 'website' => 'https://contoh.test/resmi']);
    }

    private function competition(string $nama, ?string $endsOn): Competition
    {
        return Competition::create(['nama' => $nama, 'ends_on' => $endsOn, 'website' => 'https://contoh.test/resmi']);
    }

    // ---------- Yang sudah berakhir hilang dari siswa ----------

    public function test_expired_scholarship_is_gone_from_student_pages(): void
    {
        $old = $this->scholarship('Beasiswa Kemarin Uji', '2026-11-14');
        $student = $this->student();

        $this->actingAs($student)->get('/find-scholarship')->assertOk()->assertDontSee('Beasiswa Kemarin Uji');
        $this->actingAs($student)->get('/')->assertOk()->assertDontSee('Beasiswa Kemarin Uji');
        $this->actingAs($student)->get('/find-scholarship/'.$old->id)->assertNotFound();
        $this->actingAs($student)->get('/go/scholarship/'.$old->id)->assertNotFound();
    }

    public function test_expired_competition_is_gone_from_student_pages(): void
    {
        $old = $this->competition('Lomba Kemarin Uji', '2026-11-14');
        $student = $this->student();

        $this->actingAs($student)->get('/lomba')->assertOk()->assertDontSee('Lomba Kemarin Uji');
        $this->actingAs($student)->get('/')->assertOk()->assertDontSee('Lomba Kemarin Uji');
        $this->actingAs($student)->get('/lomba/'.$old->id)->assertNotFound();
        $this->actingAs($student)->get('/go/competition/'.$old->id)->assertNotFound();
    }

    public function test_cannot_ask_mentor_about_expired_scholarship(): void
    {
        $old = $this->scholarship('Beasiswa Kemarin Uji', '2026-11-14');
        $mentor = MentorProfile::first();

        $this->actingAs($this->student())->post('/review-requests', [
            'target_type' => 'scholarship', 'target_id' => $old->id,
            'mentor_profile_id' => $mentor->id, 'submissions' => [1],
        ])->assertNotFound();
    }

    // ---------- Yang belum berakhir atau tanpa tanggal tetap tampil ----------

    public function test_today_tomorrow_and_empty_date_stay_visible(): void
    {
        $this->scholarship('Beasiswa Hari Ini Uji', '2026-11-15');
        $this->scholarship('Beasiswa Besok Uji', '2026-11-16');
        $this->scholarship('Beasiswa Tanpa Tanggal Uji', null);
        $this->competition('Lomba Hari Ini Uji', '2026-11-15');
        $this->competition('Lomba Tanpa Tanggal Uji', null);
        $student = $this->student();

        $this->actingAs($student)->get('/find-scholarship')->assertOk()
            ->assertSee('Beasiswa Hari Ini Uji')->assertSee('Beasiswa Besok Uji')->assertSee('Beasiswa Tanpa Tanggal Uji');
        $this->actingAs($student)->get('/lomba')->assertOk()
            ->assertSee('Lomba Hari Ini Uji')->assertSee('Lomba Tanpa Tanggal Uji');
    }

    public function test_seeded_data_without_date_is_still_visible(): void
    {
        $first = Scholarship::first();

        $this->actingAs($this->student())->get('/find-scholarship/'.$first->id)->assertOk();
    }

    // ---------- Batas hari memakai waktu Jakarta ----------

    public function test_deadline_day_ends_at_midnight_jakarta_not_utc(): void
    {
        $item = $this->scholarship('Beasiswa Batas Uji', '2026-11-30');
        $student = $this->student();

        // 30 Nov pukul 23.30 WIB: masih tampil.
        Carbon::setTestNow(Carbon::parse('2026-11-30 23:30:00', 'Asia/Jakarta'));
        $this->actingAs($student)->get('/find-scholarship/'.$item->id)->assertOk();

        // 1 Des pukul 00.30 WIB = 30 Nov pukul 17.30 UTC. Tanggal UTC masih 30 Nov,
        // tapi di Jakarta sudah 1 Des, jadi harus hilang.
        Carbon::setTestNow(Carbon::parse('2026-12-01 00:30:00', 'Asia/Jakarta'));
        $this->assertSame('2026-11-30', now('UTC')->toDateString());
        $this->actingAs($student)->get('/find-scholarship/'.$item->id)->assertNotFound();
    }

    // ---------- Tampilan tanggal untuk siswa ----------

    public function test_cards_and_details_show_end_date(): void
    {
        $s = $this->scholarship('Beasiswa Bertanggal Uji', '2026-11-30');
        $c = $this->competition('Lomba Bertanggal Uji', '2026-12-05');
        $student = $this->student();

        $this->actingAs($student)->get('/find-scholarship')->assertSee('Berakhir 30 Nov 2026');
        $this->actingAs($student)->get('/find-scholarship/'.$s->id)->assertSee('Berakhir 30 Nov 2026');
        $this->actingAs($student)->get('/lomba')->assertSee('Berakhir 5 Des 2026');
        $this->actingAs($student)->get('/lomba/'.$c->id)->assertSee('Berakhir 5 Des 2026');
    }

    public function test_item_without_date_shows_no_end_label(): void
    {
        $this->scholarship('Beasiswa Terbuka Uji', null);

        $this->actingAs($this->student())->get('/find-scholarship')->assertOk()
            ->assertSee('Beasiswa Terbuka Uji')->assertDontSee('Berakhir ');
    }

    // ---------- Sisi admin ----------

    public function test_admin_still_sees_expired_items_with_label(): void
    {
        $this->scholarship('Beasiswa Kemarin Uji', '2026-11-14');
        $this->competition('Lomba Kemarin Uji', '2026-11-14');
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/scholarships')->assertOk()
            ->assertSee('Beasiswa Kemarin Uji')->assertSee('Berakhir')->assertSee('14 Nov 2026');
        $this->actingAs($admin)->get('/admin/competitions')->assertOk()
            ->assertSee('Lomba Kemarin Uji')->assertSee('Berakhir');
    }

    public function test_admin_dashboard_counts_expired_and_links_to_lists(): void
    {
        $this->scholarship('Beasiswa Lama Satu', '2026-11-01');
        $this->scholarship('Beasiswa Lama Dua', '2026-11-14');
        $this->competition('Lomba Lama Satu', '2026-11-10');
        $this->scholarship('Beasiswa Masih Buka', '2026-12-31');

        $this->actingAs($this->admin())->get('/admin')->assertOk()
            ->assertSee('2 beasiswa')->assertSee('1 lomba')
            ->assertSee('berakhir=1', false);
    }

    public function test_admin_dashboard_hides_notice_when_nothing_expired(): void
    {
        $this->scholarship('Beasiswa Masih Buka', '2026-12-31');

        $this->actingAs($this->admin())->get('/admin')->assertOk()
            ->assertDontSee('Sudah berakhir dan tidak tampil lagi ke siswa');
    }

    public function test_admin_list_can_filter_expired_only(): void
    {
        $this->scholarship('Beasiswa Lama Uji', '2026-11-01');
        $this->scholarship('Beasiswa Baru Uji', '2026-12-31');
        $this->scholarship('Beasiswa Terbuka Uji', null);

        $this->actingAs($this->admin())->get('/admin/scholarships?berakhir=1')->assertOk()
            ->assertSee('Beasiswa Lama Uji')
            ->assertDontSee('Beasiswa Baru Uji')
            ->assertDontSee('Beasiswa Terbuka Uji');
    }

    public function test_admin_can_set_and_clear_end_date(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/scholarships', ['nama' => 'Beasiswa Form Uji', 'ends_on' => '2026-12-20'])
            ->assertSessionHasNoErrors();
        $s = Scholarship::withoutGlobalScopes()->where('nama', 'Beasiswa Form Uji')->firstOrFail();
        $this->assertSame('2026-12-20', $s->ends_on->format('Y-m-d'));

        $this->actingAs($admin)->put('/admin/scholarships/'.$s->id, ['nama' => 'Beasiswa Form Uji', 'ends_on' => ''])
            ->assertSessionHasNoErrors();
        $this->assertNull($s->fresh()->ends_on);

        $this->actingAs($admin)->post('/admin/competitions', ['nama' => 'Lomba Form Uji', 'ends_on' => '2026-12-21'])
            ->assertSessionHasNoErrors();
        $c = Competition::withoutGlobalScopes()->where('nama', 'Lomba Form Uji')->firstOrFail();
        $this->assertSame('2026-12-21', $c->ends_on->format('Y-m-d'));
    }

    public function test_admin_rejects_invalid_end_date(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/scholarships', ['nama' => 'Beasiswa Salah Uji', 'ends_on' => 'bukan-tanggal'])
            ->assertSessionHasErrors('ends_on');
        $this->actingAs($admin)->post('/admin/competitions', ['nama' => 'Lomba Salah Uji', 'ends_on' => '31-31-2026'])
            ->assertSessionHasErrors('ends_on');
    }

    public function test_extending_end_date_makes_item_visible_again(): void
    {
        $item = $this->scholarship('Beasiswa Diperpanjang Uji', '2026-11-14');
        $student = $this->student();

        $this->actingAs($student)->get('/find-scholarship/'.$item->id)->assertNotFound();

        $this->actingAs($this->admin())->put('/admin/scholarships/'.$item->id, [
            'nama' => 'Beasiswa Diperpanjang Uji', 'ends_on' => '2026-12-31', 'is_visible' => '1',
        ])->assertSessionHasNoErrors();

        $this->actingAs($student)->get('/find-scholarship/'.$item->id)->assertOk();
    }

    public function test_expired_item_is_not_deleted_from_database(): void
    {
        $item = $this->scholarship('Beasiswa Kemarin Uji', '2026-11-14');

        $this->assertNull(Scholarship::find($item->id));
        $this->assertNotNull(Scholarship::withoutGlobalScopes()->find($item->id));
        $this->assertTrue(Scholarship::withoutGlobalScopes()->find($item->id)->isExpired());
    }

    // ---------- Riwayat dan pengajuan mentor tidak rusak ----------

    public function test_history_keeps_expired_items_without_detail_link(): void
    {
        $old = $this->scholarship('Beasiswa Riwayat Uji', '2026-11-14');
        $student = $this->student();

        Application::forceCreate([
            'user_id' => $student->id, 'target_type' => Application::SCHOLARSHIP,
            'target_id' => $old->id, 'last_opened_at' => now()->subDays(3),
        ]);

        $this->actingAs($student)->get('/riwayat')->assertOk()
            ->assertSee('Beasiswa Riwayat Uji')
            ->assertSee('Sudah berakhir')
            ->assertDontSee('/find-scholarship/'.$old->id, false);
    }

    public function test_history_still_links_to_active_items(): void
    {
        $item = $this->scholarship('Beasiswa Aktif Riwayat Uji', '2026-12-31');
        $student = $this->student();

        Application::forceCreate([
            'user_id' => $student->id, 'target_type' => Application::SCHOLARSHIP,
            'target_id' => $item->id, 'last_opened_at' => now(),
        ]);

        $this->actingAs($student)->get('/riwayat')->assertOk()
            ->assertSee('Beasiswa Aktif Riwayat Uji')
            ->assertSee('/find-scholarship/'.$item->id, false)
            ->assertDontSee('Sudah berakhir');
    }

    public function test_open_mentor_request_survives_expiry(): void
    {
        $item = $this->scholarship('Beasiswa Pengajuan Uji', '2026-12-01');
        $student = $this->student();
        $mentor = MentorProfile::first();

        $request = ReviewRequest::forceCreate([
            'user_id' => $student->id, 'mentor_profile_id' => $mentor->id,
            'scholarship_id' => $item->id, 'status' => ReviewRequest::PENDING,
        ]);

        // Beasiswanya berakhir (tanggal lewat), pengajuan tetap bisa dibaca dan tidak dibatalkan.
        Carbon::setTestNow(Carbon::parse('2026-12-05 09:00:00', 'Asia/Jakarta'));

        $this->assertNull(Scholarship::find($item->id));
        $this->assertSame('Beasiswa Pengajuan Uji', $request->fresh()->scholarship->nama);
        $this->assertSame(ReviewRequest::PENDING, $request->fresh()->status);

        $this->actingAs($student)->get('/riwayat')->assertOk()->assertSee('Beasiswa Pengajuan Uji');
    }

    // ---------- Pembersihan data contoh tidak terganggu ----------

    public function test_sample_purge_still_reaches_expired_samples(): void
    {
        $item = $this->scholarship('Beasiswa Contoh Berakhir Uji', '2026-11-01');
        $item->is_sample = true;
        $item->save();

        $this->artisan('samples:purge')->assertSuccessful();

        $this->assertNull(Scholarship::withoutGlobalScopes()->find($item->id));
    }
}
