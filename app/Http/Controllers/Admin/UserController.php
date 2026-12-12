<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index()
    {
        return view('admin.user.index', ['users' => User::orderByDesc('aktif')->orderBy('nama')->get()]);
    }

    public function create()
    {
        return view('admin.user.form', ['u' => new User(['aktif' => true])]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request, null);
        User::create($data);

        return redirect()->route('admin.user.index')->with('ok', 'Akun dibuat. Berikan username dan password kepada pemiliknya.');
    }

    public function edit(User $user)
    {
        return view('admin.user.form', ['u' => $user]);
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validasi($request, $user);
        if (empty($data['password'])) {
            unset($data['password']);
        }

        // Admin tidak bisa mencabut akses adminnya sendiri, supaya selalu ada admin.
        if ($user->id === $request->user()->id) {
            $data['is_admin'] = true;
            $data['aktif'] = true;
        }

        $user->update($data);

        return redirect()->route('admin.user.index')->with('ok', 'Akun disimpan.');
    }

    private function validasi(Request $request, ?User $user): array
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'username' => ['required', 'alpha_dash', 'max:50', Rule::unique('users')->ignore($user?->id)],
            'password' => [$user ? 'nullable' : 'required', Password::min(8)],
        ]);

        $data['is_admin'] = $request->boolean('is_admin');
        $data['is_ustadz'] = $request->boolean('is_ustadz');
        $data['is_bendahara'] = $request->boolean('is_bendahara');
        $data['aktif'] = $request->boolean('aktif');

        return $data;
    }
}
