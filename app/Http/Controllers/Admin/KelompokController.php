<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelompok;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KelompokController extends Controller
{
    public function index()
    {
        $kelompok = Kelompok::with('ustadz')->orderBy('status')->orderBy('nama')->get();
        $kelompok->each(fn ($k) => $k->jumlah = $k->jumlahAnggotaSekarang());

        return view('admin.kelompok.index', compact('kelompok'));
    }

    public function create()
    {
        return view('admin.kelompok.form', ['kelompok' => new Kelompok(['status' => 'aktif']), 'ustadz' => $this->daftarUstadz()]);
    }

    public function store(Request $request)
    {
        Kelompok::create($this->validasi($request));

        return redirect()->route('admin.kelompok.index')->with('ok', 'Kelompok ditambahkan.');
    }

    public function edit(Kelompok $kelompok)
    {
        return view('admin.kelompok.form', ['kelompok' => $kelompok, 'ustadz' => $this->daftarUstadz()]);
    }

    public function update(Request $request, Kelompok $kelompok)
    {
        $kelompok->update($this->validasi($request));

        return redirect()->route('admin.kelompok.index')->with('ok', 'Kelompok disimpan.');
    }

    private function daftarUstadz()
    {
        return User::where('is_ustadz', true)->where('aktif', true)->orderBy('nama')->get();
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'program' => ['required', Rule::in(config('tpaq.program'))],
            'ustadz_id' => ['nullable', Rule::exists('users', 'id')->where('is_ustadz', true)],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ], [], ['ustadz_id' => 'ustadz pengampu']);
    }
}
