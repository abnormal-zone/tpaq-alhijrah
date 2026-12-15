<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengumuman;
use App\Services\Gambar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PengumumanController extends Controller
{
    public function index()
    {
        return view('admin.pengumuman.index', ['daftar' => Pengumuman::orderByDesc('created_at')->paginate(20)]);
    }

    public function create()
    {
        return view('admin.pengumuman.form', ['p' => new Pengumuman(['sasaran' => 'publik', 'status' => 'draf'])]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $data['dibuat_oleh'] = $request->user()->id;
        if ($request->hasFile('gambar')) {
            $data['gambar'] = Gambar::simpanKompres($request->file('gambar'), 'pengumuman');
        }
        Pengumuman::create($data);

        return redirect()->route('admin.pengumuman.index')->with('ok', 'Pengumuman disimpan.');
    }

    public function edit(Pengumuman $pengumuman)
    {
        return view('admin.pengumuman.form', ['p' => $pengumuman]);
    }

    public function update(Request $request, Pengumuman $pengumuman)
    {
        $data = $this->validasi($request);
        if ($request->hasFile('gambar') || $request->boolean('hapus_gambar')) {
            if ($pengumuman->gambar) {
                Storage::disk('local')->delete($pengumuman->gambar);
            }
            $data['gambar'] = $request->hasFile('gambar') ? Gambar::simpanKompres($request->file('gambar'), 'pengumuman') : null;
        }
        $pengumuman->update($data);

        return redirect()->route('admin.pengumuman.index')->with('ok', 'Pengumuman disimpan.');
    }

    public function destroy(Pengumuman $pengumuman)
    {
        if ($pengumuman->gambar) {
            Storage::disk('local')->delete($pengumuman->gambar);
        }
        $pengumuman->delete();

        return redirect()->route('admin.pengumuman.index')->with('ok', 'Pengumuman dihapus.');
    }

    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'isi' => ['required', 'string', 'max:20000'],
            'sasaran' => ['required', Rule::in(['publik', 'internal', 'wali'])],
            'status' => ['required', Rule::in(['draf', 'terbit'])],
            'terbit_pada' => ['nullable', 'date'],
            'gambar' => ['nullable', 'image', 'max:8192'],
        ]);
        unset($data['gambar']);

        if ($data['status'] === 'terbit' && empty($data['terbit_pada'])) {
            $data['terbit_pada'] = now();
        }

        return $data;
    }
}
