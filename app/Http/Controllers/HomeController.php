<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPackage;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('public.home', [
            'packages' => SubscriptionPackage::query()->active()->get(),
        ]);
    }
}
