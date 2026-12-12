<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\PengaturanLembaga;
use App\Models\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function create(): Response|RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            return redirect()->route('dashboard');
        }

        $lembaga = PengaturanLembaga::query()->first();
        $semesterAktif = Semester::query()
            ->with('tahunAjaran')
            ->where('is_active', true)
            ->first();

        return Inertia::render('Auth/Login', [
            'lembaga' => $lembaga ? [
                'nama_mahad' => $lembaga->nama_mahad,
                'kota' => $lembaga->kota,
                'bobot_uh' => (int) $lembaga->bobot_uh_default,
                'bobot_pts' => (int) $lembaga->bobot_pts_default,
                'bobot_pas' => (int) $lembaga->bobot_pas_default,
            ] : null,
            'periodeAktif' => $semesterAktif ? [
                'tahun_ajaran' => $semesterAktif->tahunAjaran?->nama,
                'semester' => $semesterAktif->nama,
            ] : null,
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
