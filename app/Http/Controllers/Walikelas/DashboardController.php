<?php

namespace App\Http\Controllers\Walikelas;

use App\Http\Controllers\Controller;
use App\Models\Room;

class DashboardController extends Controller
{
    public function index()
    {
        $rooms = Room::with('latestReading')->where('is_active', true)->get();
        $warningRooms = $rooms->where('status', 'warning');

        return view('WaliKelas.Dashboard', compact('rooms', 'warningRooms'));
    }
}