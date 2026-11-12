<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Menyimpan berkas unggahan ke disk "public" dengan nama acak.
 *
 * Nama dan ekstensi dari klien tidak dipakai: ekstensi ditebak dari isi berkas,
 * sehingga "x.php.jpg" atau "../../a.jpg" tidak berpengaruh dan dua unggahan
 * bernama sama tidak saling menimpa.
 */
final class Unggahan
{
    /** Aturan validasi foto. Tanpa SVG (bisa berisi skrip), BMP, atau TIFF. */
    public const ATURAN_FOTO = 'file|image|mimes:jpg,jpeg,png,webp|max:10240';

    /** Aturan validasi dokumen surat. */
    public const ATURAN_DOKUMEN = 'file|mimes:pdf,doc,docx,xls,xlsx|max:2048';

    /**
     * @return string nama berkas (tanpa folder) di storage/app/public/{$folder}
     */
    public static function simpan(UploadedFile $file, string $folder): string
    {
        $ext = strtolower($file->extension() ?: 'bin');
        if ($ext === 'jpeg') {
            $ext = 'jpg';
        }

        $nama = Str::uuid()->toString().'.'.$ext;
        $file->storeAs(trim($folder, '/'), $nama, 'public');

        return $nama;
    }

    /** Hapus berkas lama, kecuali placeholder bawaan. */
    public static function hapus(?string $folder, ?string $nama): void
    {
        if (! $nama || $nama === 'default.png' || str_contains($nama, '..')) {
            return;
        }

        Storage::disk('public')->delete(trim((string) $folder, '/').'/'.$nama);
    }
}
