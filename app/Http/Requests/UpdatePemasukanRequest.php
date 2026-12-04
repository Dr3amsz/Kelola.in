<?php

namespace App\Http\Requests;

use App\Models\Pemasukan;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePemasukanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $pemasukan = $this->route('pemasukan');

        return $user
            && $user->hasRole(['pemilik_toko', 'karyawan'])
            && $pemasukan instanceof Pemasukan
            && $pemasukan->bisaDiubah();
    }

    public function rules(): array
    {
        return [
            'tanggal' => ['required', 'date', 'date_format:Y-m-d'],
            'nominal' => ['required', 'numeric', 'min:1'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'bukti_gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal.required' => 'Tanggal wajib diisi.',
            'tanggal.date' => 'Format tanggal tidak valid.',
            'tanggal.date_format' => 'Format tanggal harus YYYY-MM-DD.',
            'nominal.required' => 'Nominal wajib diisi.',
            'nominal.numeric' => 'Nominal harus berupa angka.',
            'nominal.min' => 'Nominal minimal Rp 1.',
            'catatan.string' => 'Catatan harus berupa teks.',
            'catatan.max' => 'Catatan maksimal 1000 karakter.',
            'bukti_gambar.image' => 'File yang diunggah harus berupa gambar.',
            'bukti_gambar.mimes' => 'Format gambar harus JPG, JPEG, PNG, atau WebP.',
            'bukti_gambar.max' => 'Ukuran gambar maksimal 2 MB.',
        ];
    }
}
