<?php

namespace App\Http\Controllers;

use App\Models\Program;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProgramController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Program::class);

        $programs = Program::latest()->paginate(10);

        return view('programs.index', compact('programs'));
    }

    public function store(Request $request)
    {
        $this->authorize('create', Program::class);

        $validated = $request->validate([
            'nama' => 'required|string|max:255|unique:programs,nama',
            'deskripsi' => 'nullable|string|max:1000',
            'informasi_lengkap' => 'nullable|string|max:10000',
            'ketentuan' => 'nullable|string|max:5000',
            'persyaratan' => 'nullable|string|max:5000',
            'dokumen_tambahan' => 'nullable|array',
            'dokumen_tambahan.*' => 'in:' . implode(',', array_keys(Program::EXTRA_DOC_OPTIONS)),
            'is_recurring' => 'nullable|boolean',
            'nominal_referensi' => 'nullable|numeric|min:0',
            'status' => 'required|in:aktif,nonaktif',
            'gambar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'video' => 'nullable|file|mimetypes:video/mp4,video/webm,video/quicktime|max:25600',
            'video_url' => 'nullable|url|max:500',
        ]);

        $data = [
            'nama' => $validated['nama'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'informasi_lengkap' => $validated['informasi_lengkap'] ?? null,
            'ketentuan' => $validated['ketentuan'] ?? null,
            'persyaratan' => $validated['persyaratan'] ?? null,
            'dokumen_tambahan' => array_values($validated['dokumen_tambahan'] ?? []),
            'is_recurring' => $request->boolean('is_recurring'),
            'nominal_referensi' => $validated['nominal_referensi'] ?? null,
            'status' => $validated['status'],
            'video_url' => $validated['video_url'] ?? null,
        ];

        if ($request->hasFile('gambar')) {
            $data['gambar_path'] = Storage::disk('public')->putFile('programs/images', $request->file('gambar'));
        }

        if ($request->hasFile('video')) {
            $data['video_path'] = Storage::disk('public')->putFile('programs/videos', $request->file('video'));
        }

        Program::create($data);

        return redirect()->route('programs.index')
            ->with('success', 'Program beserta informasi dan media berhasil ditambahkan.');
    }

    public function edit(Program $program)
    {
        $this->authorize('update', $program);

        return view('programs.edit', compact('program'));
    }

    public function update(Request $request, Program $program)
    {
        $this->authorize('update', $program);

        // Dukungan toggle status cepat langsung dari tabel daftar program
        if ($request->boolean('quick_status_only')) {
            $validated = $request->validate([
                'status' => 'required|in:aktif,nonaktif',
            ]);
            $program->update(['status' => $validated['status']]);

            return redirect()->route('programs.index')
                ->with('success', 'Status program berhasil diperbarui.');
        }

        $validated = $request->validate([
            'nama' => 'required|string|max:255|unique:programs,nama,' . $program->id,
            'deskripsi' => 'nullable|string|max:1000',
            'informasi_lengkap' => 'nullable|string|max:10000',
            'ketentuan' => 'nullable|string|max:5000',
            'persyaratan' => 'nullable|string|max:5000',
            'dokumen_tambahan' => 'nullable|array',
            'dokumen_tambahan.*' => 'in:' . implode(',', array_keys(Program::EXTRA_DOC_OPTIONS)),
            'is_recurring' => 'nullable|boolean',
            'nominal_referensi' => 'nullable|numeric|min:0',
            'status' => 'required|in:aktif,nonaktif',
            'gambar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'video' => 'nullable|file|mimetypes:video/mp4,video/webm,video/quicktime|max:25600',
            'video_url' => 'nullable|url|max:500',
            'remove_gambar' => 'nullable|boolean',
            'remove_video' => 'nullable|boolean',
        ]);

        $data = [
            'nama' => $validated['nama'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'informasi_lengkap' => $validated['informasi_lengkap'] ?? null,
            'ketentuan' => $validated['ketentuan'] ?? null,
            'persyaratan' => $validated['persyaratan'] ?? null,
            'dokumen_tambahan' => array_values($validated['dokumen_tambahan'] ?? []),
            'is_recurring' => $request->boolean('is_recurring'),
            'nominal_referensi' => $validated['nominal_referensi'] ?? null,
            'status' => $validated['status'],
            'video_url' => $validated['video_url'] ?? null,
        ];

        if ($request->boolean('remove_gambar') && $program->gambar_path) {
            Storage::disk('public')->delete($program->gambar_path);
            $data['gambar_path'] = null;
        }

        if ($request->hasFile('gambar')) {
            if ($program->gambar_path) {
                Storage::disk('public')->delete($program->gambar_path);
            }
            $data['gambar_path'] = Storage::disk('public')->putFile('programs/images', $request->file('gambar'));
        }

        if ($request->boolean('remove_video') && $program->video_path) {
            Storage::disk('public')->delete($program->video_path);
            $data['video_path'] = null;
        }

        if ($request->hasFile('video')) {
            if ($program->video_path) {
                Storage::disk('public')->delete($program->video_path);
            }
            $data['video_path'] = Storage::disk('public')->putFile('programs/videos', $request->file('video'));
        }

        $program->update($data);

        return redirect()->route('programs.index')
            ->with('success', 'Program beserta informasi dan media berhasil diperbarui.');
    }

    public function destroy(Program $program)
    {
        $this->authorize('delete', $program);

        if ($program->gambar_path) {
            Storage::disk('public')->delete($program->gambar_path);
        }
        if ($program->video_path) {
            Storage::disk('public')->delete($program->video_path);
        }

        $program->delete();

        return redirect()->route('programs.index')
            ->with('success', 'Program berhasil dihapus.');
    }
}
