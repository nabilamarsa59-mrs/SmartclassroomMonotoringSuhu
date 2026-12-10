<?php

namespace App\Http\Controllers\Walikelas;

use App\Http\Controllers\Controller;
use App\Models\SensorReading;
use Illuminate\Http\Request;

class RiwayatController extends Controller
{
    public function index(Request $request)
    {
        $readings = SensorReading::with('room')
            ->when($request->room_id, fn($q, $id) => $q->where('room_id', $id))
            ->latest('recorded_at')
            ->paginate(20)
            ->withQueryString();

        return view('WaliKelas.Riwayat', compact('readings'));
    }
}