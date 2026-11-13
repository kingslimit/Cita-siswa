<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\MentorProfile;
use App\Models\Scholarship;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        return view('welcome', [
            'scholarships' => Scholarship::orderByDesc('id')->limit(6)->get(),
            'competitions' => Competition::orderByDesc('id')->limit(3)->get(),
            // Nomor WhatsApp tidak pernah diambil untuk halaman umum.
            'mentors' => MentorProfile::select(['id', 'nama', 'tipe', 'lokasi', 'beasiswa', 'kategori', 'is_sample'])
                ->orderByDesc('id')->limit(3)->get(),
        ]);
    }
}
