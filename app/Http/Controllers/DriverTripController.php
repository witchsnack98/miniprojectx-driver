<?php

namespace App\Http\Controllers;

use App\Models\MpTrip;
use Illuminate\Http\Request;

class DriverTripController extends Controller
{
    // public function tripListPage()
    // {
    //     return view('driver.trip-list');
    // }
    public function index(Request $request)
        {
            $trips = MpTrip::with([
                'vehicle.type',
                'route.routePlaces.place'   // <<<<< ต้องมี
            ])->get();

            $schedules = $trips->map(function ($trip) use ($request) {
                $receivedJobs = $request->session()->get('received_jobs', []);

                // ดึงชื่อจาก mp_places.name
                $places = $trip->route
                    ? $trip->route->routePlaces->map(fn($rp) => $rp->place->name)->implode(' → ')
                    : '-';
            
  

                return [
                    'id' => $trip->trip_id,
                    'route' => optional($trip->route)->name ?? 'ไม่ระบุเส้นทาง',
                    'path' => $places,   // <<<<< ได้จาก mp_places.name
                    'type' => optional(optional($trip->vehicle)->type)->name ?? 'ไม่ระบุ',
                    'license' => optional($trip->vehicle)->license_plate ?? '-',
                    'passenger' => $trip->capacity . ' คน',
                    'time' => $trip->service_date->format('d/m/Y') . ' ' . $trip->depart_time,
                    'received' => in_array($trip->trip_id, $receivedJobs),
                ];
            });

            return view('driver.trip-list', compact('schedules'));
        }

        public function receiveJob(Request $request, $id)
        {
            // เก็บ id งานที่รับไว้ใน session
            $receivedJobs = $request->session()->get('received_jobs', []);
            if (!in_array($id, $receivedJobs)) {
                $receivedJobs[] = $id;
                $request->session()->put('received_jobs', $receivedJobs);
            }

            return redirect()->route('driver.trip-list')->with('success', 'รับงานเรียบร้อยแล้ว');
        }

        public function show($id)
        {
        $trip = MpTrip::with(['vehicle.type', 'route.routePlaces.place'])->findOrFail($id);
        
        $places = $trip->route && $trip->route->routePlaces->isNotEmpty()
        ? $trip->route->routePlaces->first()->place->name . ' → ' . $trip->route->routePlaces->last()->place->name
        : '-';

                      $routePlaces = $trip->route?->routePlaces ?? collect();
                $middlePlaces = $routePlaces->count() > 2
                    ? $routePlaces
                        ->slice(1, $routePlaces->count() - 2)
                        ->map(fn($rp) => $rp->place->name)
                        ->values() // รี index ให้เรียงสวย
                    : collect();

        $job = [
            'id' => $trip->trip_id,
            'route' => optional($trip->route)->name ?? 'ไม่ระบุเส้นทาง',
            'start' => $trip->route->routePlaces->first()->place->name,   // <<<< แก้ตรงนี้
            'end' => $trip->route->routePlaces->last()->place->name,   // <<<< แก้ตรงนี้

            'type' => optional(optional($trip->vehicle)->type)->name ?? 'ไม่ระบุ',
            'license' => optional($trip->vehicle)->license_plate ?? '-',
            'passenger' => $trip->capacity . ' คน',
            'time' => $trip->depart_time,
        ];

            return view('driver.scan', compact('job', 'middlePlaces'));
        }    
    
}
