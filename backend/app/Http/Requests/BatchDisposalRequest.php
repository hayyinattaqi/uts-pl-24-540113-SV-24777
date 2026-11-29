<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BatchDisposalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Keberadaan batch tidak divalidasi di sini: batch yang tidak ada menghasilkan 404.
     * Tidak ada field quantity: pemusnahan selalu mengambil seluruh sisa stok batch.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'batch_id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'batch_id.required' => 'Batch wajib dipilih.',
            'batch_id.integer' => 'Batch tidak valid.',
            'reason.required' => 'Alasan pemusnahan wajib diisi.',
            'reason.string' => 'Alasan pemusnahan harus berupa teks.',
            'reason.max' => 'Alasan maksimal 255 karakter.',
        ];
    }
}
