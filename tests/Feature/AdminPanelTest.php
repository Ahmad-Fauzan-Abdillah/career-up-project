<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\JobListing;
use App\Models\Subscription;
use App\Models\Training;
use App\Models\TrainingEnrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_user_is_forbidden_and_admin_can_open_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Belum ada lamaran');
    }

    public function test_dashboard_published_job_count_excludes_expired_jobs_and_internships(): void
    {
        JobListing::factory()->published()->count(9)->create(['type' => 'lowongan']);
        JobListing::factory()->published()->count(4)->create([
            'type' => 'lowongan',
            'deadline' => today()->subDay(),
        ]);
        JobListing::factory()->internship()->published()->create();

        $softDeletedJob = JobListing::factory()->published()->create(['type' => 'lowongan']);
        $softDeletedJob->delete();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('aria-label="Lowongan terbit: 9"', false);
    }

    public function test_admin_created_job_is_public_only_after_it_is_published(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $payload = [
            'title' => 'Frontend Developer CareerUp',
            'company_name' => 'Perusahaan Tes',
            'location' => 'Jakarta',
            'work_system' => 'Full Time',
            'department' => 'Engineering',
            'description' => 'Membangun aplikasi yang bermanfaat.',
            'qualifications' => "Menguasai PHP\nMampu bekerja dalam tim",
            'status' => 'draft',
            'is_featured' => '0',
        ];

        $this->actingAs($admin)
            ->post(route('admin.jobs.store', ['type' => 'lowongan']), $payload)
            ->assertRedirect(route('admin.jobs.index', ['type' => 'lowongan']));

        $job = JobListing::query()->where('title', $payload['title'])->firstOrFail();
        $this->assertSame('draft', $job->status);

        $this->actingAs(User::factory()->create())
            ->get(route('lowongan.index'))
            ->assertOk()
            ->assertDontSee($payload['title']);

        $this->actingAs($admin);
        $this->patch(route('admin.jobs.publish', ['type' => 'lowongan', 'job' => $job]))
            ->assertRedirect();
        $this->assertSame('terbit', $job->fresh()->status);

        $this->actingAs(User::factory()->create())
            ->get(route('lowongan.index'))
            ->assertOk()
            ->assertSee($payload['title']);
    }

    public function test_featured_job_value_is_saved_when_created_and_updated_for_both_types(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        foreach (['lowongan', 'magang'] as $type) {
            foreach ([true, false] as $index => $isFeatured) {
                $payload = [
                    'title' => ucfirst($type).' peluang '.$index,
                    'company_name' => 'Perusahaan Tes',
                    'location' => 'Jakarta',
                    'work_system' => 'Full Time',
                    'duration' => $type === 'magang' ? '3 Bulan' : null,
                    'description' => 'Informasi posisi untuk pengujian.',
                    'qualifications' => 'Memiliki motivasi belajar.',
                    'status' => 'terbit',
                ];

                if ($isFeatured) {
                    $payload['is_featured'] = '1';
                }

                $this->post(route('admin.jobs.store', ['type' => $type]), $payload)
                    ->assertRedirect(route('admin.jobs.index', ['type' => $type]));

                $job = JobListing::query()->where('title', $payload['title'])->firstOrFail();
                $this->assertSame($isFeatured, (bool) $job->is_featured);

                if ($isFeatured) {
                    unset($payload['is_featured']);
                } else {
                    $payload['is_featured'] = '1';
                }

                $this->put(route('admin.jobs.update', ['type' => $type, 'job' => $job]), $payload)
                    ->assertRedirect(route('admin.jobs.index', ['type' => $type]));

                $this->assertSame(! $isFeatured, (bool) $job->fresh()->is_featured);
            }
        }
    }

    public function test_admin_can_delete_a_user_and_clean_up_related_data_and_files(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['avatar' => 'avatars/deleted-user.jpg']);
        $job = JobListing::factory()->published()->create(['created_by' => $user->id]);
        $training = Training::factory()->published()->create();

        $application = Application::factory()->create([
            'user_id' => $user->id,
            'job_listing_id' => $job->id,
            'cv_path' => 'cvs/deleted-user.pdf',
        ]);
        TrainingEnrollment::factory()->create([
            'user_id' => $user->id,
            'training_id' => $training->id,
        ]);
        Subscription::factory()->create([
            'user_id' => $user->id,
            'payment_proof' => 'payment-proofs/deleted-user.pdf',
        ]);

        Storage::disk('public')->put('avatars/deleted-user.jpg', 'avatar');
        Storage::disk('local')->put('cvs/deleted-user.pdf', 'cv');
        Storage::disk('local')->put('payment-proofs/deleted-user.pdf', 'proof');

        DB::table('sessions')->insert([
            'id' => 'deleted-user-session',
            'user_id' => $user->id,
            'payload' => 'session',
            'last_activity' => time(),
        ]);
        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => 'reset-token',
            'created_at' => now(),
        ]);
        DB::table('user_skills')->insert([
            'user_id' => $user->id,
            'skill_name' => 'PHP',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Hapus akun '.$user->name)
            ->assertSee($user->email)
            ->assertSee('Hapus permanen')
            ->assertDontSee('aria-label="Hapus akun '.$admin->name.'"', false);

        $this->delete(route('admin.users.destroy', $user))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('applications', ['id' => $application->id]);
        $this->assertDatabaseMissing('training_enrollments', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('subscriptions', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('user_skills', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('sessions', ['id' => 'deleted-user-session']);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        $this->assertDatabaseHas('job_listings', ['id' => $job->id, 'created_by' => null]);

        Storage::disk('public')->assertMissing('avatars/deleted-user.jpg');
        Storage::disk('local')->assertMissing('cvs/deleted-user.pdf');
        Storage::disk('local')->assertMissing('payment-proofs/deleted-user.pdf');
    }

    public function test_only_admin_can_delete_other_users_and_admin_accounts_are_protected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $anotherAdmin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'pengguna']);

        $this->actingAs($user)
            ->delete(route('admin.users.destroy', $user))
            ->assertForbidden();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error', 'Akun admin yang sedang digunakan tidak dapat dihapus.');

        $this->delete(route('admin.users.destroy', $anotherAdmin))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error', 'Akun ber-role Admin tidak dapat dihapus dari halaman ini.');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
        $this->assertDatabaseHas('users', ['id' => $anotherAdmin->id]);
        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_admin_can_open_participant_pages_for_upcoming_ongoing_and_finished_trainings(): void
    {
        $this->travelTo(now(config('app.timezone'))->setTime(12, 0));
        $admin = User::factory()->create(['role' => 'admin']);
        $participant = User::factory()->create();

        $trainings = [
            Training::factory()->published()->create([
                'schedule_date' => today()->addDay(),
                'start_time' => '09:00:00',
                'end_time' => '11:00:00',
            ]),
            Training::factory()->published()->create([
                'schedule_date' => today(),
                'start_time' => '11:00:00',
                'end_time' => '13:00:00',
            ]),
            Training::factory()->published()->create([
                'schedule_date' => today(),
                'start_time' => '09:00:00',
                'end_time' => '11:00:00',
            ]),
        ];

        foreach ($trainings as $training) {
            TrainingEnrollment::factory()->create([
                'training_id' => $training->id,
                'user_id' => $participant->id,
            ]);
        }

        $this->actingAs($admin);

        foreach ($trainings as $training) {
            $this->get(route('admin.trainings.participants', $training))
                ->assertOk()
                ->assertSee($participant->name);
        }
    }
}
