<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function registerPatient(Request $request)
    {
        $request->validate([
            'email' => 'required|email|unique:patients',
            'password' => 'required|string|min:6',
            'full_name' => 'required|string',
            'phone_number' => 'nullable|string',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|in:male,female,other',
            'address' => 'nullable|string',
            'blood_type' => 'nullable|in:A,B,AB,O',
            'emergency_contact' => 'nullable|string',
        ]);

        $patient = Patient::create([
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'full_name' => $request->full_name,
            'phone_number' => $request->phone_number,
            'date_of_birth' => $request->date_of_birth,
            'gender' => $request->gender,
            'address' => $request->address,
            'blood_type' => $request->blood_type,
            'emergency_contact' => $request->emergency_contact,
        ]);

        return response()->json([
            'message' => 'Patient registered successfully',
            'user' => $patient,
        ], 201);
    }

    public function registerDoctor(Request $request)
    {
        $request->validate([
            'email' => 'required|email|unique:doctors',
            'password' => 'required|string|min:6',
            'full_name' => 'required|string',
            'phone_number' => 'nullable|string',
            'specialization' => 'required|string',
            'qualification' => 'nullable|string',
            'experience' => 'integer|min:0',
            'consultation_fee' => 'required|numeric',
        ]);

        $doctor = Doctor::create([
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'full_name' => $request->full_name,
            'phone_number' => $request->phone_number,
            'specialization' => $request->specialization,
            'qualification' => $request->qualification,
            'experience' => $request->experience ?? 0,
            'consultation_fee' => $request->consultation_fee,
            'is_active' => true,
        ]);

        return response()->json([
            'message' => 'Doctor registered successfully',
            'user' => $doctor,
        ], 201);
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // Check Patient
        $patient = Patient::where('email', $request->email)->first();
        if ($patient && Hash::check($request->password, $patient->password)) {
            $token = $patient->createToken('auth_token')->plainTextToken;
            return response()->json([
                'success' => true,
                'data' => [
                    'token' => $token,
                    'user' => $patient,
                    'role' => 'patient',
                    'student_id' => '2251172399',
                ]
            ]);
        }

        // Check Doctor
        $doctor = Doctor::where('email', $request->email)->first();
        if ($doctor && Hash::check($request->password, $doctor->password)) {
            $token = $doctor->createToken('auth_token')->plainTextToken;
            return response()->json([
                'success' => true,
                'data' => [
                    'token' => $token,
                    'user' => $doctor,
                    'role' => 'doctor',
                    'student_id' => '2251172399',
                ]
            ]);
        }



        // Check Admin (User model)
        $admin = \App\Models\User::where('email', $request->email)->first();
        if ($admin && Hash::check($request->password, $admin->password)) {
            $token = $admin->createToken('auth_token', ['role:admin'])->plainTextToken;
            return response()->json([
                'success' => true,
                'data' => [
                    'token' => $token,
                    'user' => $admin,
                    'role' => 'admin',
                    'student_id' => '2251172399',
                ]
            ]);
        }

        throw ValidationException::withMessages([
            'email' => ['Invalid credentials.'],
        ]);
    }

    public function me(Request $request)
    {
        return response()->json($request->user());
    }
}
