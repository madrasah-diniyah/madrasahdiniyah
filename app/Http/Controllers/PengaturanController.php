<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use Illuminate\Http\Request;

class PengaturanController extends Controller
{
    public function index()
    {
        $pengaturan = Pengaturan::current();
        $isAdmin = auth()->user()->isAdmin();

        return view('pengaturan.index', compact('pengaturan', 'isAdmin'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'nama_madrasah' => 'required|string|max:255',
            'alamat' => 'nullable|string|max:255',
            'tahun_pelajaran' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
        ]);

        $pengaturan = Pengaturan::current();
        $pengaturan->update($data);

        return redirect()->route('pengaturan.index')->with('success', 'Pengaturan berhasil disimpan');
    }
}
