<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Room;
use Illuminate\Http\Request;

class SensorController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'device_token' => 'required|string|exists:rooms,device_token',
            'temperature'  => 'required|numeric|between:-10,80',
            'humidity'     => 'required|integer|between:0,100',
        ]);

        $room = Room::where('device_token', $data['device_token'])->firstOrFail();

        $room->readings()->create([
            'temperature' => $data['temperature'],
            'humidity'    => $data['humidity'],
            'recorded_at' => now(),
        ]);

        return response()->json(['message' => 'OK'], 201);
    }
}