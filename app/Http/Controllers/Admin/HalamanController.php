<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Halaman;
use Illuminate\Http\Request;

class HalamanController extends Controller
{
    public function index()
    {
        return view('admin.halaman.index', ['daftar' => Halaman::DAFTAR]);
    }

    public function edit(string $slug)
    {
        abort_unless(isset(Halaman::DAFTAR[$slug]), 404);

        return view('admin.halaman.form', ['h' => Halaman::ambil($slug)]);
    }

    public function update(Request $request, string $slug)
    {
        abort_unless(isset(Halaman::DAFTAR[$slug]), 404);
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'isi' => ['nullable', 'string', 'max:30000'],
        ]);
        Halaman::updateOrCreate(['slug' => $slug], $data);

        return redirect()->route('admin.halaman.index')->with('ok', 'Halaman disimpan.');
    }
}
