<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

class CustomerAccountController extends Controller
{
    public function index()
    {
        $user = Auth::guard('customer')->user();

        return view('pages.account.index', compact('user'));
    }
}