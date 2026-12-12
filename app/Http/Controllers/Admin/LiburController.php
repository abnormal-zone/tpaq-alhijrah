<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BulanLibur;
use App\Services\TagihanService;
use App\Support\Format;
use Illuminate\Http\Request;

/**
 * Bulan libur penuh tidak ditagih SPP.
 * Bulan yang hanya libur sebagian (misalnya dua minggu) tetap ditagih penuh, jadi tidak perlu ditandai.
 */
class LiburController extends Controller
{
    public function index()
    {
        return view('admin.libur.index', ['daftar' => BulanLibur::orderByDesc('bulan')->get()]);
    }

    public function store(Request $request, TagihanService $service)
    {
        $data = $request->validate([
            'bulan' => ['required', 'date_format:Y-m', 'unique:bulan_libur,bulan'],
            'keterangan' => ['nullable', 'string', 'max:150'],
        ], ['bulan.unique' => 'Bulan itu sudah ditandai libur.']);

        BulanLibur::create($data);
        $dibatalkan = $service->batalkanKarenaLibur($data['bulan']);

        $pesan = Format::bulan($data['bulan']).' ditandai libur.';
        if ($dibatalkan) {
            $pesan .= ' '.$dibatalkan.' tagihan yang belum lunas dibatalkan.';
        }

        return back()->with('ok', $pesan);
    }

    public function destroy(BulanLibur $libur)
    {
        $libur->delete();

        return back()->with('ok', Format::bulan($libur->bulan).' tidak lagi libur. Tekan "Buat tagihan" di halaman SPP jika bulan itu perlu ditagih.');
    }
}
