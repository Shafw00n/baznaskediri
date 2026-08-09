<?php

namespace App\Http\Controllers;

use App\Models\Penyaluran;
use App\Models\Mustahik;
use App\Http\Requests\StorePenyaluranRequest;
use App\Http\Requests\UpdatePenyaluranRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PenyaluranController extends Controller
{
    public function index(Request $request)
    {
        $query = Penyaluran::with('mustahik');

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('mustahik', function ($q) use ($search) {
                    $q->where('nama', 'like', '%' . $search . '%');
                })->orWhere('jenis_bantuan', 'like', '%' . $search . '%')
                  ->orWhere('jumlah', 'like', '%' . $search . '%');
            });
        }

        $penyalurans = $query->latest()->paginate(10);

        return view('penyalurans.index', compact('penyalurans'));
    }

    public function create()
    {
        $mustahiks = Mustahik::all();
        return view('penyalurans.create', compact('mustahiks'));
    }

    public function store(StorePenyaluranRequest $request)
    {
        $data = $request->validated();

        if ($request->hasFile('bukti_file')) {
            $data['bukti_file'] = $request->file('bukti_file')->store('bukti_penyaluran', 'public');
        }

        Penyaluran::create($data);

        return redirect()->route('penyalurans.index')
                         ->with('success', 'Penyaluran berhasil ditambahkan.');
    }

    public function show(Penyaluran $penyaluran)
    {
        return view('penyalurans.show', compact('penyaluran'));
    }

    public function edit(Penyaluran $penyaluran)
    {
        $mustahiks = Mustahik::all();
        return view('penyalurans.edit', compact('penyaluran', 'mustahiks'));
    }

    public function update(UpdatePenyaluranRequest $request, Penyaluran $penyaluran)
    {
        $data = $request->validated();

        if ($request->hasFile('bukti_file')) {
            if ($penyaluran->bukti_file) {
                Storage::disk('public')->delete($penyaluran->bukti_file);
            }
            $data['bukti_file'] = $request->file('bukti_file')->store('bukti_penyaluran', 'public');
        }

        $penyaluran->update($data);

        return redirect()->route('penyalurans.index')
                         ->with('success', 'Penyaluran berhasil diperbarui.');
    }

    public function destroy(Penyaluran $penyaluran)
    {
        if ($penyaluran->bukti_file) {
            Storage::disk('public')->delete($penyaluran->bukti_file);
        }

        $penyaluran->delete();

        return redirect()->route('penyalurans.index')
                         ->with('success', 'Penyaluran berhasil dihapus.');
    }
}
