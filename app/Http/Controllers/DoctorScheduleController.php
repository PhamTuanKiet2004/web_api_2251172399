<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use Illuminate\Http\Request;

class DoctorScheduleController extends Controller
{
    /**
     * Display a listing of the resource.
     * Public access.
     */
    public function index(string $doctorId)
    {
        return DoctorSchedule::where('doctor_id', $doctorId)->get();
    }

    /**
     * Store a newly created resource in storage.
     * Doctor Only (Self).
     */
    public function store(Request $request, string $doctorId)
    {
        $user = request()->user();

        // Authorization: Only the doctor themselves
        if (!($user instanceof \App\Models\Doctor) || $user->id != $doctorId) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $request->validate([
            'day_of_week' => 'required|integer|min:1|max:7',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'is_available' => 'boolean',
        ]);

        $schedule = DoctorSchedule::create([
            'doctor_id' => $doctorId,
            'day_of_week' => $request->day_of_week,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'is_available' => $request->is_available ?? true,
        ]);

        return $schedule;
    }

    /**
     * Update the specified resource in storage.
     * Doctor Only (Self).
     */
    public function update(Request $request, string $doctorId, string $scheduleId)
    {
        $user = request()->user();

        // Authorization: Only the doctor themselves
        if (!($user instanceof \App\Models\Doctor) || $user->id != $doctorId) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $schedule = DoctorSchedule::where('doctor_id', $doctorId)->findOrFail($scheduleId);

        $request->validate([
            'day_of_week' => 'integer|min:1|max:7',
            'start_time' => 'date_format:H:i',
            'end_time' => 'date_format:H:i|after:start_time',
            'is_available' => 'boolean',
        ]);

        $schedule->update($request->all());

        return $schedule;
    }

    /**
     * Remove the specified resource from storage.
     * Doctor Only (Self).
     */
    public function destroy(string $doctorId, string $scheduleId)
    {
        $user = request()->user();

        // Authorization: Only the doctor themselves
        if (!($user instanceof \App\Models\Doctor) || $user->id != $doctorId) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $schedule = DoctorSchedule::where('doctor_id', $doctorId)->findOrFail($scheduleId);
        $schedule->delete();

        return response()->json(['message' => 'Schedule deleted successfully']);
    }
}
