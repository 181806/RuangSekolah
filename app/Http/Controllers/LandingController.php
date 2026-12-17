<?php

namespace App\Http\Controllers;

use App\Services\RuangSekolahStore;
use Illuminate\Http\Request;

class LandingController extends Controller
{
    public function index(Request $request, RuangSekolahStore $store)
    {
        $data = $store->read();
        $sessionUser = $request->session()->get('rs_user');

        return view('landing', [
            'school' => $data['school'],
            'sessionUser' => $sessionUser,
        ]);
    }
}
