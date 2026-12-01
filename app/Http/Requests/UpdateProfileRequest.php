<?php

namespace App\Http\Requests;

use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'pengguna';
    }

    protected function prepareForValidation(): void
    {
        $phone = $this->input('phone');

        if (is_string($phone) && trim($phone) !== '') {
            $this->merge(['phone' => PhoneNumber::national($phone)]);
        }
    }

    public function rules(): array
    {
        return [
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:'.PhoneNumber::VALIDATION_PATTERN],
            'gender' => ['nullable', Rule::in(['Laki-laki', 'Perempuan'])],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user()->id)],
            'location' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:500'],
            'skills' => ['nullable', 'array'],
            'skills.*.id' => ['nullable', 'integer', Rule::exists('user_skills', 'id')->where('user_id', $this->user()->id)],
            'skills.*.skill_name' => ['nullable', 'string', 'max:255'],
            'educations' => ['nullable', 'array'],
            'educations.*.id' => ['nullable', 'integer', Rule::exists('user_educations', 'id')->where('user_id', $this->user()->id)],
            'educations.*.institution' => ['nullable', 'string', 'max:255'],
            'educations.*.major' => ['nullable', 'string', 'max:255'],
            'educations.*.start_year' => ['nullable', 'string', 'max:10'],
            'educations.*.end_year' => ['nullable', 'string', 'max:10'],
            'experiences' => ['nullable', 'array'],
            'experiences.*.id' => ['nullable', 'integer', Rule::exists('user_experiences', 'id')->where('user_id', $this->user()->id)],
            'experiences.*.position' => ['nullable', 'string', 'max:255'],
            'experiences.*.company' => ['nullable', 'string', 'max:255'],
            'experiences.*.period' => ['nullable', 'string', 'max:255'],
            'experiences.*.description' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'avatar.image' => 'Foto profil harus berupa gambar.',
            'avatar.max' => 'Ukuran foto profil maksimal 2 MB.',
            'name.required' => 'Nama lengkap wajib diisi.',
            'phone.max' => 'Nomor telepon maksimal 30 karakter.',
            'phone.regex' => 'Nomor telepon harus berupa nomor seluler Indonesia yang valid.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan akun lain.',
            'location.max' => 'Lokasi maksimal 255 karakter.',
            'bio.max' => 'Tentang saya maksimal 500 karakter.',
        ];
    }
}
