<?php

namespace Tests\Feature;

use App\Models\JobListing;
use App\Models\Training;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class LandingAndBerandaTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_landing_page_renders_without_seeded_content(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Temukan peluang yang membawamu lebih maju.')
            ->assertSee('Belum ada lowongan. Pantau terus ya!')
            ->assertSee('Belum ada program magang.')
            ->assertSee('Belum ada pelatihan yang dijadwalkan. Pantau terus ya!');
    }

    public function test_landing_only_displays_published_jobs_and_trainings(): void
    {
        $publishedJob = JobListing::factory()->published()->create([
            'title' => 'Posisi Terbit',
            'is_featured' => true,
        ]);
        JobListing::factory()->create(['title' => 'Posisi Draft']);
        JobListing::factory()->internship()->published()->create(['title' => 'Magang Terbit']);

        $publishedTraining = Training::factory()->published()->create(['title' => 'Kelas Terbit']);
        Training::factory()->create(['title' => 'Kelas Draft']);

        $this->get('/')
            ->assertOk()
            ->assertSee($publishedJob->title)
            ->assertSee('Magang Terbit')
            ->assertSee($publishedTraining->title)
            ->assertDontSee('Posisi Draft')
            ->assertDontSee('Kelas Draft');
    }

    public function test_landing_excludes_expired_opportunities_and_finished_trainings(): void
    {
        $this->travelTo(now()->setTime(12, 0));
        Cache::forget('landing.statistics.v1');

        $openJob = JobListing::factory()->published()->create([
            'title' => 'Lowongan Masih Terbuka',
            'is_featured' => true,
        ]);
        JobListing::factory()->published()->create([
            'title' => 'Lowongan Sudah Lewat',
            'is_featured' => true,
            'deadline' => today()->subDay(),
        ]);
        $openInternship = JobListing::factory()->internship()->published()->create([
            'title' => 'Magang Masih Terbuka',
        ]);
        JobListing::factory()->internship()->published()->create([
            'title' => 'Magang Sudah Lewat',
            'deadline' => today()->subDay(),
        ]);

        $upcomingTraining = Training::factory()->published()->create([
            'title' => 'Pelatihan Mendatang',
        ]);
        $ongoingTraining = Training::factory()->published()->create([
            'title' => 'Pelatihan Sedang Berlangsung',
            'schedule_date' => today(),
            'start_time' => now()->subHour()->format('H:i:s'),
            'end_time' => now()->addHour()->format('H:i:s'),
        ]);
        Training::factory()->published()->create([
            'title' => 'Pelatihan Selesai',
            'schedule_date' => today()->subDay(),
        ]);

        $response = $this->get('/')
            ->assertOk()
            ->assertSee($openJob->title)
            ->assertSee($openInternship->title)
            ->assertSee($upcomingTraining->title)
            ->assertSee($ongoingTraining->title)
            ->assertDontSee('Lowongan Sudah Lewat')
            ->assertDontSee('Magang Sudah Lewat')
            ->assertDontSee('Pelatihan Selesai');

        $response->assertViewHas('featuredTrainings', function ($trainings) use ($upcomingTraining, $ongoingTraining): bool {
            return $trainings->pluck('id')->sort()->values()->all()
                === collect([$upcomingTraining->id, $ongoingTraining->id])->sort()->values()->all();
        });
        $response->assertViewHas('statistics', function ($statistics): bool {
            return $statistics->get('Lowongan tersedia') === 1
                && $statistics->get('Program magang') === 1
                && $statistics->get('Pelatihan') === 2;
        });
    }

    public function test_authenticated_user_visiting_landing_is_redirected_to_beranda(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertRedirect(route('beranda'));
    }

    public function test_guest_cannot_access_beranda_and_user_can_see_empty_sections(): void
    {
        $this->get('/beranda')->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get('/beranda')
            ->assertOk()
            ->assertSee('Halo,')
            ->assertSee('Lowongan terbaru')
            ->assertSee('Program magang')
            ->assertSee('Pelatihan mendatang')
            ->assertSee('Belum ada lowongan.')
            ->assertSee('Riwayat Pendaftaran')
            ->assertSee('Keluar');
    }

    public function test_job_details_require_login_and_use_slug(): void
    {
        $job = JobListing::factory()->published()->create(['title' => 'Detail Posisi Terbit']);
        $draft = JobListing::factory()->create(['title' => 'Detail Posisi Draft']);
        $internship = JobListing::factory()->internship()->published()->create();

        $this->get(route('lowongan.show', $job))
            ->assertRedirect(route('login'))
            ->assertSessionHas('url.intended', route('lowongan.show', $job));

        $this->get(route('magang.show', $internship))
            ->assertRedirect(route('login'))
            ->assertSessionHas('url.intended', route('magang.show', $internship));

        $this->get(route('lowongan.show', $draft))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_published_job_details_and_closed_job_state(): void
    {
        $job = JobListing::factory()->published()->create(['title' => 'Detail Posisi Terbit']);
        $internship = JobListing::factory()->internship()->published()->create();
        $expiredJob = JobListing::factory()->published()->create([
            'title' => 'Posisi Kedaluwarsa',
            'deadline' => today()->subDay(),
        ]);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('lowongan.show', $job))
            ->assertOk()
            ->assertSee($job->title)
            ->assertSee('aria-label="Breadcrumb"', false)
            ->assertDontSee('Lamar Sekarang');

        $this->get(route('magang.show', $internship))
            ->assertOk()
            ->assertSee($internship->title)
            ->assertDontSee('Lamar Sekarang');

        $this->get(route('lowongan.show', $expiredJob))
            ->assertOk()
            ->assertSee('Ditutup')
            ->assertDontSee('Lamar Sekarang');
    }

    public function test_training_pages_require_authentication_and_unpublished_training_is_not_public(): void
    {
        $training = Training::factory()->create();
        $this->get('/pelatihan')->assertRedirect(route('login'));
        $this->get(route('pelatihan.show', $training))->assertRedirect(route('login'));

        $publishedTraining = Training::factory()->published()->create();
        $this->actingAs(User::factory()->create())
            ->get(route('pelatihan.show', $publishedTraining))
            ->assertOk()
            ->assertSee($publishedTraining->title);
    }
}
