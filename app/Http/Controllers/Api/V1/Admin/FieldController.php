<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\LapanganResource;
use App\Models\Lapangan;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FieldController extends Controller
{
    private const HARI = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'];

    public function index(Request $request): JsonResponse
    {
        $query = Lapangan::with(['jenis', 'tarif']);
        $perPage = min((int) $request->input('per_page', 15), 100);

        return ApiResponse::paginated(
            $query->latest()->paginate($perPage)->through(fn ($f) => new LapanganResource($f)),
            'Daftar lapangan berhasil diambil'
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'jenis_id' => ['required', 'integer', 'exists:jenis_lapangan,id'],
            'jam_buka' => ['required', 'date_format:H:i:s,H:i'],
            'jam_tutup' => ['required', 'date_format:H:i:s,H:i', 'after:jam_buka'],
            'hari_operasional' => ['required', 'array', 'min:1'],
            'hari_operasional.*' => ['in:'.implode(',', self::HARI)],
        ]);

        $field = Lapangan::create([
            'nama' => $data['nama'],
            'jenis_id' => $data['jenis_id'],
            'jam_buka' => $data['jam_buka'],
            'jam_tutup' => $data['jam_tutup'],
            'hari_operasional' => array_values(array_unique($data['hari_operasional'])),
            'foto' => [],
        ]);

        return ApiResponse::success(
            new LapanganResource($field->load(['jenis', 'tarif'])),
            'Lapangan berhasil dibuat',
            201
        );
    }

    public function show(int $id): JsonResponse
    {
        return ApiResponse::success(
            new LapanganResource(Lapangan::with(['jenis', 'tarif'])->findOrFail($id)),
            'Detail lapangan berhasil diambil'
        );
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $field = Lapangan::findOrFail($id);
        $data = $request->validate([
            'nama' => ['sometimes', 'string', 'max:255'],
            'jenis_id' => ['sometimes', 'integer', 'exists:jenis_lapangan,id'],
            'jam_buka' => ['sometimes', 'date_format:H:i:s,H:i'],
            'jam_tutup' => ['sometimes', 'date_format:H:i:s,H:i'],
            'hari_operasional' => ['sometimes', 'array', 'min:1'],
            'hari_operasional.*' => ['in:'.implode(',', self::HARI)],
        ]);

        if (isset($data['hari_operasional'])) {
            $data['hari_operasional'] = array_values(array_unique($data['hari_operasional']));
        }

        $field->update($data);

        return ApiResponse::success(
            new LapanganResource($field->load(['jenis', 'tarif'])),
            'Lapangan berhasil diperbarui'
        );
    }

    /**
     * Unggah satu atau beberapa foto sekaligus. Foto pertama menjadi gambar utama
     * bila lapangan belum punya gambar.
     */
    public function uploadGambar(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'foto' => ['nullable', 'array', 'max:8'],
            'foto.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $field = Lapangan::findOrFail($id);
        $tersimpan = $field->foto ?? [];

        $files = [];
        if ($request->hasFile('gambar')) {
            $files[] = $request->file('gambar');
        }
        foreach ($request->file('foto', []) as $file) {
            $files[] = $file;
        }

        if ($files === []) {
            return ApiResponse::error('Tidak ada berkas foto yang diunggah.', 422);
        }

        foreach ($files as $file) {
            $path = $file->store('lapangan', 'public');
            $tersimpan[] = $path;
        }

        $field->foto = array_values(array_unique($tersimpan));
        if (! $field->gambar) {
            $field->gambar = $field->foto[0] ?? null;
        }
        $field->save();

        return ApiResponse::success(new LapanganResource($field->load(['jenis', 'tarif'])), 'Foto lapangan berhasil diunggah');
    }

    /**
     * Hapus satu foto dari galeri lapangan.
     */
    public function hapusFoto(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['foto' => ['required', 'string']]);
        $field = Lapangan::findOrFail($id);

        $foto = collect($field->foto ?? [])->reject(fn ($item) => $item === $data['foto'])->values()->all();
        $field->foto = $foto;

        if ($field->gambar === $data['foto']) {
            $field->gambar = $foto[0] ?? null;
        }

        $field->save();
        Storage::disk('public')->delete($data['foto']);

        return ApiResponse::success(new LapanganResource($field->load(['jenis', 'tarif'])), 'Foto lapangan berhasil dihapus');
    }

    public function destroy(int $id): JsonResponse
    {
        Lapangan::findOrFail($id)->delete();

        return ApiResponse::success(null, 'Lapangan berhasil dihapus');
    }
}
