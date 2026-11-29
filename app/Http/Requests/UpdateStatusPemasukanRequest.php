<?php

namespace App\Http\Requests;

use App\Models\Pemasukan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateStatusPemasukanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('pemilik_toko') ?? false;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(Pemasukan::STATUSES)],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status wajib dipilih.',
            'status.string' => 'Status tidak valid.',
            'status.in' => 'Status yang dipilih tidak valid.',
        ];
    }

    // Validasi transisi status: hanya transisi yang diizinkan model yang lolos.
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('status')) {
                    return;
                }

                $pemasukan = $this->route('pemasukan');
                $statusBaru = (string) $this->input('status');

                if (! $pemasukan instanceof Pemasukan || ! $pemasukan->bisaPindahKe($statusBaru)) {
                    $labelAsal = $pemasukan instanceof Pemasukan ? $pemasukan->labelStatus() : '-';
                    $labelTujuan = Pemasukan::daftarStatus()[$statusBaru] ?? $statusBaru;

                    $validator->errors()->add(
                        'status',
                        "Transisi status dari \"{$labelAsal}\" ke \"{$labelTujuan}\" tidak diizinkan."
                    );
                }
            },
        ];
    }
}
