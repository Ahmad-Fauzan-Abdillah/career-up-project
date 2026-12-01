<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Support\EmailHelper;
use App\Support\EmailVerificationSender;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class ProfileController extends Controller
{
    public function show(): View
    {
        $user = auth()->user()
            ->load(['skills', 'educations', 'experiences', 'trainingEnrollments' => fn ($query) => $query->where('certificate_issued', true)->with('training')])
            ->loadCount([
                'applications',
                'applications as accepted_applications_count' => fn ($query) => $query->where('status', 'Diterima'),
                'trainingEnrollments',
                'trainingEnrollments as certificates_count' => fn ($query) => $query->where('certificate_issued', true),
            ]);

        return view('pages.profil', compact('user'));
    }

    public function edit(): View
    {
        $user = auth()->user()->load(['skills', 'educations', 'experiences']);
        $profileCompleteness = $user->profileCompleteness();
        $missingProfileItems = array_values(array_filter([
            filled($user->name) ? null : 'Nama lengkap',
            filled($user->email) ? null : 'Email',
            filled($user->phone) ? null : 'No. telepon',
            filled($user->location) ? null : 'Lokasi',
            filled($user->bio) ? null : 'Tentang saya',
            $user->skills->isNotEmpty() ? null : 'Skill',
            $user->educations->isNotEmpty() ? null : 'Pendidikan',
            $user->experiences->isNotEmpty() ? null : 'Pengalaman',
        ]));

        return view('pages.profil-edit', [
            'user' => $user,
            'profileCompleteness' => $profileCompleteness,
            'missingProfileItems' => $missingProfileItems,
        ]);
    }

    public function update(UpdateProfileRequest $request, EmailVerificationSender $verificationSender): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $oldAvatar = $user->avatar;
        $skills = $validated['skills'] ?? [];
        $educations = $validated['educations'] ?? [];
        $experiences = $validated['experiences'] ?? [];
        unset($validated['avatar'], $validated['skills'], $validated['educations'], $validated['experiences']);

        if ($request->hasFile('avatar')) {
            $avatarPath = $request->file('avatar')->store('avatars', 'public');

            if (! $avatarPath) {
                throw new RuntimeException('Foto profil gagal disimpan. Silakan coba kembali.');
            }

            $validated['avatar'] = $avatarPath;
        }

        if ($validated['email'] !== $user->email) {
            $validated['email_verified_at'] = null;
        }

        DB::transaction(function () use ($user, $validated, $skills, $educations, $experiences): void {
            $user->update($validated);
            $this->replaceRecords($user->skills(), $skills, ['skill_name']);
            $this->replaceRecords($user->educations(), $educations, ['institution', 'major', 'start_year', 'end_year']);
            $this->replaceRecords($user->experiences(), $experiences, ['position', 'company', 'period', 'description']);
        });

        $emailChanged = $user->wasChanged('email');
        $sent = $emailChanged ? $verificationSender->send($user) : null;

        if (isset($validated['avatar']) && $oldAvatar) {
            Storage::disk('public')->delete($oldAvatar);
        }

        if ($emailChanged) {
            $redirect = redirect()->route('verification.notice')
                ->with('verification_email_sent', $sent);

            return $sent
                ? $redirect->with('status', 'Link verifikasi dikirim ke '.EmailHelper::mask($user->email).'.')
                : $redirect->with('error', EmailVerificationSender::FAILURE_MESSAGE);
        }

        return redirect()->route('profil.index')
            ->with('status', 'Perubahan profil berhasil disimpan.');
    }

    public function reverseLocation(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lon' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $userAgent = config('services.nominatim.user_agent');
        if (! is_string($userAgent) || trim($userAgent) === '') {
            $userAgent = 'CareerUp/1.0 (+https://careerup.local)';
        }

        try {
            $response = Http::withHeaders([
                'User-Agent' => $userAgent,
                'Accept' => 'application/json',
            ])
                ->timeout(8)
                ->get('https://nominatim.openstreetmap.org/reverse', [
                    'format' => 'jsonv2',
                    'lat' => $validated['lat'],
                    'lon' => $validated['lon'],
                    'accept-language' => 'id',
                ]);

            if (! $response->successful()) {
                return response()->json([
                    'message' => 'Layanan lokasi sedang tidak tersedia. Ketik lokasimu secara manual.',
                ], 503);
            }

            $data = $response->json();
            $address = is_array($data['address'] ?? null) ? $data['address'] : [];

            $city = $address['city']
                ?? $address['town']
                ?? $address['municipality']
                ?? $address['county']
                ?? $address['regency']
                ?? $address['village']
                ?? $address['suburb']
                ?? null;

            $province = $address['state']
                ?? $address['province']
                ?? $address['region']
                ?? null;

            $parts = array_values(array_filter([$city, $province], fn ($part) => is_string($part) && trim($part) !== ''));
            $location = implode(', ', $parts);

            if ($location === '' && is_string($data['display_name'] ?? null)) {
                $location = trim($data['display_name']);
            }

            if ($location === '') {
                return response()->json([
                    'message' => 'Layanan lokasi sedang tidak tersedia. Ketik lokasimu secara manual.',
                ], 503);
            }

            return response()->json([
                'location' => $location,
            ]);
        } catch (Throwable) {
            return response()->json([
                'message' => 'Layanan lokasi sedang tidak tersedia. Ketik lokasimu secara manual.',
            ], 503);
        }
    }

    private function replaceRecords($relation, array $records, array $fields): void
    {
        $relation->delete();

        foreach ($records as $record) {
            $attributes = array_intersect_key($record, array_flip($fields));
            if (collect($attributes)->every(fn ($value) => blank($value))) {
                continue;
            }

            $relation->create($attributes);
        }
    }
}
