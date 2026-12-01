<?php

namespace App\Http\Requests;

use App\Models\JobListing;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreApplicationRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $job = $this->route('job');
        $input = [
            'job_listing_id' => $job instanceof JobListing ? $job->id : $job,
        ];

        $phone = $this->input('phone');
        if (is_string($phone) && trim($phone) !== '') {
            $input['phone'] = PhoneNumber::national($phone);
        }

        $this->merge($input);
    }

    public function authorize(): bool
    {
        return $this->user()?->role === 'pengguna';
    }

    public function rules(): array
    {
        return [
            'job_listing_id' => [
                'required',
                Rule::unique('applications', 'job_listing_id')
                    ->where(fn ($query) => $query->where('user_id', $this->user()->id)),
            ],
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30', 'regex:'.PhoneNumber::VALIDATION_PATTERN],
            'email' => ['required', 'email', 'max:255'],
            'domicile' => ['required', 'string', 'max:255'],
            'cv' => ['required', 'file', 'mimes:pdf', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'job_listing_id.unique' => 'Kamu sudah pernah melamar posisi ini.',
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'phone.required' => 'Nomor handphone wajib diisi.',
            'phone.regex' => 'Nomor handphone harus berupa nomor seluler Indonesia yang valid.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'domicile.required' => 'Lokasi domisili wajib diisi.',
            'cv.required' => 'Silakan unggah CV dalam format PDF.',
            'cv.mimes' => 'CV harus berupa file PDF.',
            'cv.max' => 'Ukuran CV maksimal 2 MB.',
        ];
    }
}
