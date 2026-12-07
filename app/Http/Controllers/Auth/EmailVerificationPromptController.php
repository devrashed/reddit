<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationPromptController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->to($this->destination($request->user()));
        }

        return view('auth.verify-email');
    }

    private function destination(User $user): string
    {
        return $user->isAdministrator() ? route('admin.dashboard') : route('dashboard');
    }
}
