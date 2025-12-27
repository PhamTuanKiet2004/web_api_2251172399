<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class PatientController extends Controller
{
    /**
     * Display a listing of the resource.
     * Admin only.
     */
    public function index()
    {
        // Check if user is admin (using the 'role' middleware middleware handles this, but here we can double check or rely on route grouping)
        // For extra safety:
        if (request()->user()->tokenCan('role:patient') || request()->user()->tokenCan('role:doctor')) {
            // Actually Sanctum tokens usually have abilities, but here we rely on 'CheckRole' middleware on route.
            // So controller logic assumes middleware passed.
        }

        return Patient::all();
    }

    /**
     * Display the specified resource.
     * Admin or Self.
     */
    public function show(string $id)
    {
        $patient = Patient::findOrFail($id);
        $user = request()->user();

        // Authorization Rule: Admin or Self
        // Check if user is admin (we assume admin is User model in this context, or we check role)
        $isAdmin = $user instanceof \App\Models\User;
        $isSelf = $user instanceof \App\Models\Patient && $user->id == $id;

        if (!$isAdmin && !$isSelf) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return $patient;
    }

    /**
     * Update the specified resource in storage.
     * Admin or Self.
     */
    public function update(Request $request, string $id)
    {
        $patient = Patient::findOrFail($id);
        $user = request()->user();

        // Authorization Rule: Admin or Self
        $isAdmin = $user instanceof \App\Models\User;
        $isSelf = $user instanceof \App\Models\Patient && $user->id == $id;

        if (!$isAdmin && !$isSelf) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        // Validation
        $request->validate([
            'email' => ['sometimes', 'email', Rule::unique('patients')->ignore($patient->id)],
            'password' => 'sometimes|string|min:6',
            'full_name' => 'sometimes|string',
            'phone_number' => 'nullable|string',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|in:male,female,other',
            'address' => 'nullable|string',
            'blood_type' => 'nullable|in:A,B,AB,O',
            'emergency_contact' => 'nullable|string',
        ]);

        $data = $request->except(['password', 'email']); // Prevent email update by default if sensitive, or allow it. Requirements don't forbid.
        // Let's allow email update but handle password separately
        if ($request->has('email')) {
            $data['email'] = $request->email;
        }

        if ($request->has('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $patient->update($data);

        return $patient;
    }
}
