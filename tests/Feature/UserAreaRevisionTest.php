<?php

namespace Tests\Feature;

use App\Models\JobListing;
use App\Models\Training;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAreaRevisionTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_jobs_are_hidden_from_user_lists_and_search_but_the_detail_stays_available(): void
    {
        $user = User::factory()->create(['role' => 'pengguna']);
        $expiredJob = JobListing::factory()->published()->create([
            'title' => 'Posisi Sudah Lewat',
            'is_featured' => true,
            'deadline' => today()->subDay(),
        ]);

        $this->actingAs($user)
            ->get(route('lowongan.index'))
            ->assertOk()
            ->assertDontSee($expiredJob->title);

        $this->get(route('beranda'))
            ->assertOk()
            ->assertDontSee($expiredJob->title);

        $this->get(route('cari.index', ['q' => 'Posisi Sudah Lewat']))
            ->assertOk()
            ->assertDontSee(route('lowongan.show', $expiredJob), false)
            ->assertSee("Tidak ada hasil untuk 'Posisi Sudah Lewat'.");

        $this->get(route('lowongan.show', $expiredJob))
            ->assertOk()
            ->assertSee('Lowongan ini sudah ditutup.')
            ->assertSee('disabled', false)
            ->assertSee('Lihat peluang lain');
    }

    public function test_completed_training_is_only_in_the_users_training_tab(): void
    {
        $user = User::factory()->create(['role' => 'pengguna']);
        $completed = Training::factory()->published()->create([
            'title' => 'Kelas Sudah Selesai',
            'schedule_date' => today()->subDay(),
        ]);
        $upcoming = Training::factory()->published()->create([
            'title' => 'Kelas Akan Datang',
            'schedule_date' => today()->addDay(),
        ]);
        $completed->enrollments()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get(route('pelatihan.index', ['tab' => 'akan-datang']))
            ->assertOk()
            ->assertSee($upcoming->title)
            ->assertDontSee($completed->title);

        $this->get(route('pelatihan.index', ['tab' => 'saya']))
            ->assertOk()
            ->assertSee($completed->title)
            ->assertSee('Selesai');

        $this->get(route('pelatihan.show', $completed))
            ->assertOk()
            ->assertSee('Pelatihan ini sudah selesai.')
            ->assertSee('disabled', false)
            ->assertSee('Lihat peluang lain');

        $finishedNotEnrolled = Training::factory()->published()->create([
            'schedule_date' => today()->subDay(),
        ]);
        $this->post(route('pelatihan.join', $finishedNotEnrolled), ['_token' => csrf_token()])
            ->assertForbidden();

        $draft = Training::factory()->create();
        $this->get(route('pelatihan.show', $draft))->assertNotFound();
    }

    public function test_training_schedule_methods_distinguish_upcoming_ongoing_and_finished(): void
    {
        $this->travelTo(now(config('app.timezone'))->setTime(12, 0));

        $upcoming = Training::factory()->published()->create([
            'schedule_date' => today()->addDay(),
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
        ]);
        $ongoing = Training::factory()->published()->create([
            'schedule_date' => today(),
            'start_time' => '11:00:00',
            'end_time' => '13:00:00',
        ]);
        $finished = Training::factory()->published()->create([
            'schedule_date' => today(),
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
        ]);

        $this->assertTrue($upcoming->isUpcoming());
        $this->assertFalse($upcoming->hasStarted());
        $this->assertFalse($upcoming->isOngoing());
        $this->assertFalse($upcoming->isFinished());

        $this->assertTrue($ongoing->hasStarted());
        $this->assertTrue($ongoing->isOngoing());
        $this->assertFalse($ongoing->isFinished());

        $this->assertTrue($finished->hasStarted());
        $this->assertFalse($finished->isOngoing());
        $this->assertTrue($finished->isFinished());
    }

    public function test_draft_job_details_remain_unavailable_to_non_admin_users(): void
    {
        $user = User::factory()->create(['role' => 'pengguna']);
        $draft = JobListing::factory()->create(['type' => 'lowongan']);

        $this->actingAs($user)
            ->get(route('lowongan.show', $draft))
            ->assertNotFound();
    }

    public function test_search_requires_authentication_and_limits_the_query_length(): void
    {
        $this->get(route('cari.index', ['q' => 'karier']))
            ->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create(['role' => 'pengguna']))
            ->get(route('cari.index', ['q' => str_repeat('a', 101)]))
            ->assertSessionHasErrors('q');
    }

    public function test_gender_accepts_only_the_two_supported_values_and_legacy_values_render_empty(): void
    {
        $user = User::factory()->create([
            'role' => 'pengguna',
            'gender' => 'Lainnya',
        ]);

        $this->actingAs($user)
            ->get(route('profil.edit'))
            ->assertOk()
            ->assertDontSee('Lainnya')
            ->assertSee('value="" selected', false);

        $this->assertSame('Lainnya', $user->fresh()->gender);

        $csrfToken = csrf_token();
        $this->from(route('profil.edit'))
            ->patch(route('profil.update'), [
                '_token' => $csrfToken,
                'name' => $user->name,
                'phone' => '08123456789',
                'gender' => 'Lainnya',
                'email' => $user->email,
                'location' => 'Bandung',
            ])->assertRedirect(route('profil.edit'))
            ->assertSessionHasErrors('gender');
    }
}
