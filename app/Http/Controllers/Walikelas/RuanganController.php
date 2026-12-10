<?php

namespace App\Http\Controllers\Walikelas;

use App\Http\Controllers\Controller;
use App\Models\Room;

class RuanganController extends Controller
{
    public function index()
    {
        $rooms = Room::with('latestReading')
            ->where('is_active', true)
            ->orderBy('floor')->orderBy('name')
            ->get();

        $total   = $rooms->count();
        $warning = $rooms->where('status', 'warning')->count();
        $normal  = $total - $warning;

        return view('WaliKelas.Ruangan', compact('rooms', 'total', 'normal', 'warning'));
    }
}