<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Persimpangan setelah masuk.
 *
 * Staf yang kebetulan membuka /dashboard dilempar ke dasbor staf, supaya
 * tidak ada peran yang nyasar ke halaman milik peran lain.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        if ($request->user()->punyaPeran(User::ROLE_ADMIN, User::ROLE_OPERATOR)) {
            return redirect()->route('admin.dashboard');
        }

        return view('dashboard');
    }
}
