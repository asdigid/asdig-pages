<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    /**
     * Show the login page.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        if ($request->expectsJson() && $request->header('X-XKAR-Login-Modal') === '1') {
            $request->session()->forget('url.intended');
            return response()->json([
                'redirect' => \App\Support\XkarUserDashboard::accountUrl(),
            ])->header('Cache-Control', 'private, no-store');
        }


        $cmsAdminId = \Illuminate\Support\Facades\DB::table('xkar_cms_settings')
            ->where('key', 'admin_user_id')->value('value');

        if ($cmsAdminId !== null && (string) $request->user()->getAuthIdentifier() === (string) $cmsAdminId) {
            $request->session()->forget('url.intended');
            return redirect()->route('xkar.admin.dashboard')->with('xkar_admin_login_confirmed', true);
        }


        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
