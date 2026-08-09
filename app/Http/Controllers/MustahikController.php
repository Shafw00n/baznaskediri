<?php

namespace App\Http\Controllers;

use App\Models\Mustahik;
use App\Http\Requests\StoreMustahikRequest;
use App\Http\Requests\UpdateMustahikRequest;
use Illuminate\Http\Request;

class MustahikController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Mustahik::query();
        
        if ($request->has('search')) {
            $query->where('nama', 'like', '%' . $request->search . '%')
                  ->orWhere('alamat', 'like', '%' . $request->search . '%')
                  ->orWhere('kontak', 'like', '%' . $request->search . '%');
        }
        
        $mustahiks = $query->latest()->paginate(10);
        
        return view('mustahiks.index', compact('mustahiks'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('mustahiks.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreMustahikRequest $request)
    {
        Mustahik::create($request->validated());
        
        return redirect()->route('mustahiks.index')
                         ->with('success', 'Mustahik berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Mustahik $mustahik)
    {
        return view('mustahiks.show', compact('mustahik'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Mustahik $mustahik)
    {
        return view('mustahiks.edit', compact('mustahik'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateMustahikRequest $request, Mustahik $mustahik)
    {
        $mustahik->update($request->validated());
        
        return redirect()->route('mustahiks.index')
                         ->with('success', 'Mustahik berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Mustahik $mustahik)
    {
        $mustahik->delete();
        
        return redirect()->route('mustahiks.index')
                         ->with('success', 'Mustahik berhasil dihapus.');
    }
}
