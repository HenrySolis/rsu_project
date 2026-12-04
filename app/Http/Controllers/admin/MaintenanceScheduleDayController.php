<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\MaintenanceSchedule;
use App\Models\MaintenanceScheduleDay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class MaintenanceScheduleDayController extends Controller
{
    public function index(Request $request, MaintenanceSchedule $schedule)
    {
        $schedule->load(['maintenance', 'vehicle', 'employee']);
        $days = $schedule->days()->orderBy('scheduled_date')->get();

        if ($request->ajax()) {
            return response()->json([
                'data' => $days->map(function ($d) {
                    return [
                        'id'                 => $d->id,
                        'scheduled_date'     => $d->scheduled_date->format('Y-m-d'),
                        'scheduled_date_fmt' => $d->scheduled_date->format('d/m/Y'),
                        'observation'        => $d->observation ?? '',
                        'image_url'          => $d->image_path ? asset($d->image_path) : null,
                        'status'             => $d->status,
                    ];
                }),
            ]);
        }

        return view('admin.maintenances.days', compact('schedule', 'days'));
    }

    public function update(Request $request, MaintenanceScheduleDay $day)
    {
        $validator = Validator::make($request->all(), [
            'observation' => 'nullable|string|max:1000',
            'image'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'status'      => 'required|in:PENDIENTE,REALIZADO,NO_REALIZADO',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = [
            'observation' => $request->observation,
            'status'      => $request->status,
        ];

        if ($request->hasFile('image')) {
            if ($day->image_path) {
                $oldRelative = str_replace('/storage/', '', $day->image_path);
                Storage::disk('public')->delete($oldRelative);
            }

            $storedPath = $request->file('image')->store('maintenance_photos', 'public');
            $data['image_path'] = '/storage/' . $storedPath;
        }

        $day->update($data);

        return response()->json([
            'message' => 'Día de mantenimiento actualizado correctamente.',
            'data'    => $day,
        ]);
    }
}