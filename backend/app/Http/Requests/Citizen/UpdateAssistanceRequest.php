<?php

declare(strict_types=1);

namespace App\Http\Requests\Citizen;

use App\Http\Requests\Concerns\ValidatesEvidenceFiles;
use App\Http\Requests\Concerns\ValidatesRegionHierarchy;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateAssistanceRequest extends FormRequest
{
    use ValidatesEvidenceFiles;
    use ValidatesRegionHierarchy;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $data = [
            'regency_id' => preg_replace('/[^0-9]/', '', (string) ($this->regency_id ?? '')),
            'district_id' => preg_replace('/[^0-9]/', '', (string) ($this->district_id ?? '')),
            'village_id' => preg_replace('/[^0-9]/', '', (string) ($this->village_id ?? '')),
        ];

        if ($this->has('bank_account_number') && $this->bank_account_number !== null && $this->bank_account_number !== '') {
            $data['bank_account_number'] = preg_replace('/[^0-9]/', '', (string) $this->bank_account_number);
        }

        $this->merge($data);
    }

    public function rules(): array
    {
        return [
            'regency_id' => 'required|string|size:4|exists:regencies,id',
            'district_id' => 'required|string|size:7|exists:districts,id',
            'village_id' => 'required|string|size:10|exists:villages,id',
            'disbursement_method' => 'required|in:bpd_transfer,village_cash',
            'bank_account_number' => 'required_if:disbursement_method,bpd_transfer|string|min:5|max:30',
            'is_evaluation' => 'sometimes|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'regency_id.required' => 'Kabupaten/Kota wajib dipilih.',
            'regency_id.size' => 'Format kabupaten/kota tidak valid.',
            'regency_id.exists' => 'Kabupaten/kota tidak ditemukan.',
            'district_id.required' => 'Kecamatan wajib dipilih.',
            'district_id.size' => 'Format kecamatan tidak valid.',
            'district_id.exists' => 'Kecamatan tidak ditemukan.',
            'village_id.required' => 'Desa/Kelurahan wajib dipilih.',
            'village_id.size' => 'Format desa/kelurahan tidak valid.',
            'village_id.exists' => 'Desa/kelurahan tidak ditemukan.',
            'disbursement_method.required' => 'Metode penyaluran wajib diisi.',
            'disbursement_method.in' => 'Metode penyaluran tidak valid.',
            'bank_account_number.required_if' => 'Nomor rekening wajib diisi untuk transfer BPD.',
            'bank_account_number.min' => 'Nomor rekening minimal 5 digit.',
            'bank_account_number.max' => 'Nomor rekening maksimal 30 digit.',
        ];
    }

    protected function withValidator($validator): void
    {
        $this->validateRegionHierarchy(
            $validator,
            $this->input('regency_id'),
            $this->input('district_id'),
            $this->input('village_id'),
        );

        $validator->after(function ($validator) {
            $this->validateEvidenceFiles($validator);
        });
    }
}
