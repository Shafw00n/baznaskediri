<?php

namespace App\Http\Controllers;

use App\Models\Muzaki;
use App\Http\Requests\StoreMuzakiRequest;
use App\Http\Requests\UpdateMuzakiRequest;
use Illuminate\Http\Request;

class MuzakiController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Muzaki::query();
        
        if ($request->has('search')) {
            $query->where('nama', 'like', '%' . $request->search . '%')
                  ->orWhere('alamat', 'like', '%' . $request->search . '%')
                  ->orWhere('kontak', 'like', '%' . $request->search . '%');
        }
        
        $muzakis = $query->latest()->paginate(10);
        
        return view('muzakis.index', compact('muzakis'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('muzakis.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreMuzakiRequest $request)
    {
        Muzaki::create($request->validated());
        
        return redirect()->route('muzakis.index')
                         ->with('success', 'Muzaki berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Muzaki $muzaki)
    {
        return view('muzakis.show', compact('muzaki'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Muzaki $muzaki)
    {
        return view('muzakis.edit', compact('muzaki'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateMuzakiRequest $request, Muzaki $muzaki)
    {
        $muzaki->update($request->validated());
        
        return redirect()->route('muzakis.index')
                         ->with('success', 'Muzaki berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Muzaki $muzaki)
    {
        $muzaki->delete();
        
        return redirect()->route('muzakis.index')
                         ->with('success', 'Muzaki berhasil dihapus.');
    }
}
