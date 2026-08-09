<?php

namespace App\Http\Controllers;

use App\Models\Donasi;
use App\Models\Muzaki;
use App\Http\Requests\StoreDonasiRequest;
use App\Http\Requests\UpdateDonasiRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DonasiController extends Controller
{
    public function index(Request $request)
    {
        $query = Donasi::with('muzaki');

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('muzaki', function ($q) use ($search) {
                    $q->where('nama', 'like', '%' . $search . '%');
                })->orWhere('jenis_dana', 'like', '%' . $search . '%')
                  ->orWhere('jumlah', 'like', '%' . $search . '%');
            });
        }

        $donasis = $query->latest()->paginate(10);

        return view('donasis.index', compact('donasis'));
    }

    public function create()
    {
        $muzakis = Muzaki::all();
        return view('donasis.create', compact('muzakis'));
    }

    public function store(StoreDonasiRequest $request)
    {
        $data = $request->validated();

        if ($request->hasFile('bukti_file')) {
            $data['bukti_file'] = $request->file('bukti_file')->store('bukti_donasi', 'public');
        }

        Donasi::create($data);

        return redirect()->route('donasis.index')
                         ->with('success', 'Donasi berhasil ditambahkan.');
    }

    public function show(Donasi $donasi)
    {
        return view('donasis.show', compact('donasi'));
    }

    public function edit(Donasi $donasi)
    {
        $muzakis = Muzaki::all();
        return view('donasis.edit', compact('donasi', 'muzakis'));
    }

    public function update(UpdateDonasiRequest $request, Donasi $donasi)
    {
        $data = $request->validated();

        if ($request->hasFile('bukti_file')) {
            if ($donasi->bukti_file) {
                Storage::disk('public')->delete($donasi->bukti_file);
            }
            $data['bukti_file'] = $request->file('bukti_file')->store('bukti_donasi', 'public');
        }

        $donasi->update($data);

        return redirect()->route('donasis.index')
                         ->with('success', 'Donasi berhasil diperbarui.');
    }

    public function destroy(Donasi $donasi)
    {
        if ($donasi->bukti_file) {
            Storage::disk('public')->delete($donasi->bukti_file);
        }

        $donasi->delete();

        return redirect()->route('donasis.index')
                         ->with('success', 'Donasi berhasil dihapus.');
    }
}
