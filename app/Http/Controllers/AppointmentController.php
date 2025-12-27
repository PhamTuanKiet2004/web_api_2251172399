<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\DoctorSchedule;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AppointmentController extends Controller
{
    /**
     * Store a newly created resource in storage.
     * Patient Only.
     */
    public function store(Request $request)
    {
        $user = request()->user();
        if (!($user instanceof \App\Models\Patient)) {
            return response()->json(['message' => 'Forbidden. Only patients can book appointments.'], 403);
        }

        $request->validate([
            'doctor_id' => 'required|exists:doctors,id',
            'appointment_date' => 'required|date|after:today',
            'appointment_time' => 'required|date_format:H:i',
            'reason' => 'required|string',
        ]);

        $date = Carbon::parse($request->appointment_date);
        $time = Carbon::parse($request->appointment_time);

        // 1. Check Doctor Availability (Schedule)
        // Note: Carbon dayOfWeek returns 0 (Sun) to 6 (Sat). 
        // Our seeds used 1 as Monday? Let's assume standard ISO or adjust.
        // Usually dayOfWeekIso returns 1 (Mon) to 7 (Sun). 
        // Let's check how we seeded. Monday=1.
        $dayOfWeek = $date->dayOfWeekIso;

        $schedule = DoctorSchedule::where('doctor_id', $request->doctor_id)
            ->where('day_of_week', $dayOfWeek)
            ->where('is_available', true)
            ->first();

        if (!$schedule) {
            throw ValidationException::withMessages(['doctor_id' => 'Doctor is not working on this day.']);
        }

        // Check time slot
        $schedStart = Carbon::parse($schedule->start_time);
        $schedEnd = Carbon::parse($schedule->end_time);
        // We compare only time part
        // A simple string comparison might work if formats are guaranteed, but Carbon is safer.
        // Let's just compare partial strings H:i or use carbon setDate.
        $reqTime = Carbon::parse($request->appointment_time);

        // Normalize to same date for comparison
        $checkTime = $date->copy()->setTimeFromString($request->appointment_time);
        $workStart = $date->copy()->setTimeFromString($schedule->start_time);
        $workEnd = $date->copy()->setTimeFromString($schedule->end_time);

        if ($checkTime->lt($workStart) || $checkTime->gt($workEnd)) {
            throw ValidationException::withMessages(['appointment_time' => 'Doctor is not available at this time.']);
        }

        // 2. Check overlap
        $exists = Appointment::where('doctor_id', $request->doctor_id)
            ->where('appointment_date', $request->appointment_date)
            ->where('appointment_time', $request->appointment_time)
            ->where('status', '!=', 'cancelled')
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['appointment_time' => 'This time slot is already booked.']);
        }

        $appointment = Appointment::create([
            'patient_id' => $user->id,
            'doctor_id' => $request->doctor_id,
            'appointment_date' => $request->appointment_date,
            'appointment_time' => $request->appointment_time,
            'reason' => $request->reason,
            'status' => 'scheduled',
        ]);

        return $appointment;
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $appointment = Appointment::with(['patient', 'doctor'])->findOrFail($id);

        // Authorization: Admin, Doctor (if own), Patient (if own)
        $user = request()->user();

        if ($user instanceof \App\Models\User) { // Admin
            // OK
        } elseif ($user instanceof \App\Models\Doctor) {
            if ($appointment->doctor_id != $user->id)
                return response()->json(['message' => 'Forbidden'], 403);
        } elseif ($user instanceof \App\Models\Patient) {
            if ($appointment->patient_id != $user->id)
                return response()->json(['message' => 'Forbidden'], 403);
        }

        return $appointment;
    }

    /**
     * List appointments by Date (Admin)
     */
    public function index(Request $request)
    {
        $user = $request->user();
        if (!($user instanceof \App\Models\User)) { // Check Admin proper way via role or instance
            // Re-using check logic: if not admin, reject
            if (!$user->tokenCan('role:admin') && !($user instanceof \App\Models\User)) {
                return response()->json(['message' => 'Forbidden'], 403);
            }
        }

        $query = Appointment::query();

        if ($request->filled('date')) {
            $query->where('appointment_date', $request->date);
        }

        return $query->with(['patient', 'doctor'])->get();
    }

    /**
     * Get appointments for a specific Patient.
     */
    public function getForPatient(Request $request, $patientId)
    {
        $user = $request->user();
        // Auth: Admin or Self
        $isAdmin = $user instanceof \App\Models\User;
        $isSelf = $user instanceof \App\Models\Patient && $user->id == $patientId;

        if (!$isAdmin && !$isSelf) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $query = Appointment::where('patient_id', $patientId);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return $query->orderBy('appointment_date', 'desc')->paginate(10);
    }

    /**
     * Get appointments for a specific Doctor.
     */
    public function getForDoctor(Request $request, $doctorId)
    {
        $user = $request->user();
        // Auth: Admin or Self
        $isAdmin = $user instanceof \App\Models\User;
        // Check if user is a Doctor and match ID
        $isSelf = $user instanceof \App\Models\Doctor && $user->id == $doctorId;

        if (!$isAdmin && !$isSelf) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $query = Appointment::where('doctor_id', $doctorId);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date')) {
            $query->where('appointment_date', $request->date);
        }

        return $query->paginate(10);
    }

    // State Transitions

    public function confirm($id)
    {
        $appointment = Appointment::findOrFail($id);
        $user = request()->user();

        // Doctor (own) or Admin
        $isAdmin = $user instanceof \App\Models\User;
        $isOwnerDoctor = $user instanceof \App\Models\Doctor && $appointment->doctor_id == $user->id;

        if (!$isAdmin && !$isOwnerDoctor) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $appointment->update(['status' => 'confirmed']);
        return $appointment;
    }

    public function complete(Request $request, $id)
    {
        $appointment = Appointment::findOrFail($id);
        $user = request()->user();

        // Doctor (own) or Admin
        $isAdmin = $user instanceof \App\Models\User;
        $isOwnerDoctor = $user instanceof \App\Models\Doctor && $appointment->doctor_id == $user->id;

        if (!$isAdmin && !$isOwnerDoctor) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $data = $request->validate([
            'diagnosis' => 'required|string',
            'prescription' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        return DB::transaction(function () use ($appointment, $data) {
            $data['status'] = 'completed';
            $appointment->update($data);
            return $appointment;
        });
    }

    public function cancel($id)
    {
        $appointment = Appointment::findOrFail($id);
        $user = request()->user();

        // Logic:
        // Patient (Self): Can cancel if scheduled/confirmed
        // Doctor/Admin: Can cancel any

        $isAdmin = $user instanceof \App\Models\User;
        $isDoctor = $user instanceof \App\Models\Doctor; // Any doctor? No, requirement says "Doctor or admin". Usually own patients. 
        // Let's assume Own Doctor for safety, or All Doctors if simple requirement. Req: "Doctor or admin can cancel any". 
        // "Doctor ... can cancel any" is vague. Usually means ANY appointment? Or any of THEIRS?
        // Given "Doctor or admin can cancel any", literally ANY. But let's assume system context usually implies scope. 
        // However, standard safety: Owner Doctor.
        // Let's stick to "Doctor or admin" means Owner Doctor or Admin.

        $isOwnerDoctor = $user instanceof \App\Models\Doctor && $appointment->doctor_id == $user->id;
        $isOwnerPatient = $user instanceof \App\Models\Patient && $appointment->patient_id == $user->id;

        if ($isAdmin || $isOwnerDoctor) {
            $appointment->update(['status' => 'cancelled']);
            return $appointment;
        }

        if ($isOwnerPatient) {
            if (in_array($appointment->status, ['scheduled', 'confirmed'])) {
                $appointment->update(['status' => 'cancelled']);
                return $appointment;
            } else {
                return response()->json(['message' => 'Cannot cancel completed or already cancelled appointment'], 400);
            }
        }

        return response()->json(['message' => 'Forbidden'], 403);
    }
}
