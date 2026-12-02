<?php

namespace App\Http\Requests;

use App\Models\Application;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Auth\Access\AuthorizationException;

class UpdateApplicationStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('updateStatus', $this->route('application')) ?? false;
    }

    protected function failedAuthorization()
    {
        $application = $this->route('application');

        if ($application instanceof Application && ! $application->canChangeStatus()) {
            throw new AuthorizationException('Lamaran ini dibatalkan oleh pelamar dan tidak dapat diubah.');
        }

        parent::failedAuthorization();
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['Diproses', 'Diterima', 'Ditolak'])],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status lamaran wajib dipilih.',
            'status.in' => 'Status lamaran tidak valid.',
            'notes.string' => 'Catatan harus berupa teks.',
            'notes.max' => 'Catatan maksimal 5000 karakter.',
        ];
    }
}
