<?php

namespace App\Services;

use App\Models\Foto;
use App\Models\Temuan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class FotoPerbaikan
{
    /**
     * @param array<int, UploadedFile> $berkas
     */
    public function simpan(Temuan $temuan, array $berkas, string $uploader): void
    {
        $hapusFotoLama = $temuan->tindakLanjut()->where('hasil_verifikasi', 'tolak')->exists();
        $fotoLama = $hapusFotoLama ? $temuan->fotoSesudah()->get() : collect();
        $pathBaru = [];

        try {
            foreach ($berkas as $file) {
                $path = $file->store("temuan/{$temuan->id}", 'public');
                if (! is_string($path)) {
                    throw new RuntimeException('Foto perbaikan baru gagal disimpan.');
                }

                $pathBaru[] = $path;
            }

            DB::transaction(function () use ($temuan, $uploader, $pathBaru, $fotoLama): void {
                foreach ($pathBaru as $path) {
                    $temuan->foto()->create([
                        'jenis' => 'sesudah',
                        'path' => $path,
                        'uploader' => $uploader,
                    ]);
                }

                foreach ($fotoLama as $foto) {
                    if (Storage::disk('public')->exists($foto->path) && ! Storage::disk('public')->delete($foto->path)) {
                        throw new RuntimeException('Foto perbaikan lama gagal dihapus.');
                    }

                    $foto->delete();
                }
            });
        } catch (Throwable $exception) {
            foreach ($pathBaru as $path) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }
    }
}
