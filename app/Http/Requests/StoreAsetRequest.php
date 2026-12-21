<?php

namespace App\Http\Requests;

use App\Enums\PermissionEnum;
use App\Support\AsetReference;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAsetRequest extends FormRequest
{
    public function authorize(): bool
    {
        $perm = $this->routeIs('*.update')
            ? PermissionEnum::UPDATE_ASET
            : PermissionEnum::CREATE_ASET;

        return (bool) $this->user()?->hasPermission($perm);
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('harga') && is_string($this->input('harga'))) {
            $raw = trim($this->input('harga'));
            $raw = str_ireplace(['rp', ' '], '', $raw);
            if ($raw === '') {
                $this->merge(['harga' => 0]);

                return;
            }
            if (str_contains($raw, ',') && preg_match('/,\d{1,2}$/', $raw)) {
                $raw = str_replace('.', '', $raw);
                $raw = str_replace(',', '.', $raw);
            } elseif (substr_count($raw, '.') > 1 || preg_match('/^\d{1,3}(\.\d{3})+$/', $raw)) {
                $raw = str_replace('.', '', $raw);
            }
            $this->merge(['harga' => $raw]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $asetId = $this->route('aset')?->id;

        return [
            'no_urut' => ['required', 'string', 'max:10'],
            'no_aset' => ['nullable', 'string', 'max:100', Rule::unique('asets', 'no_aset')->ignore($asetId)],
            'nama_barang' => ['required', 'string', 'max:255'],
            'merk_barang' => ['nullable', 'string', 'max:255'],
            'nama_toko' => ['nullable', 'string', 'max:255'],
            'kategori_aset_kode' => ['required', Rule::in(array_keys(AsetReference::kategoriAsetOptions()))],
            'kelompok_barang_kode' => ['required', Rule::in(array_keys(AsetReference::kelompokBarangOptions()))],
            'jenis_barang_kode' => ['required', 'string', 'max:10'],
            'jenis_barang_label' => ['nullable', 'string', 'max:100'],
            'type_barang_kode' => ['required', 'string', 'max:20'],
            'golongan_barang_label' => ['nullable', 'string', 'max:150'],
            'sumber_dana_kode' => ['required', Rule::in(array_keys(AsetReference::sumberDanaOptions()))],
            'harga' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'tanggal_pembelian' => ['nullable', 'date'],
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'kondisi' => ['required', Rule::in(array_keys(AsetReference::kondisiOptions()))],
            'penanggung_jawab' => ['nullable', 'string', 'max:255'],
            'bukti_kwitansi_link' => ['nullable', 'url', 'max:1000'],
            'bukti_kwitansi_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'surat_pj_link' => ['nullable', 'url', 'max:1000'],
            'surat_pj_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
