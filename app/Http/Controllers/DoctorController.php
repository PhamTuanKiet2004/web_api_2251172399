<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class DoctorController extends Controller
{
    /**
     * Display a listing of the resource.
     * Public access (or Authenticated).
     * Query Params: search, specialization, available_only.
     */
    public function index(Request $request)
    {
        $query = Doctor::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('specialization', 'like', "%{$search}%");
            });
        }

        if ($request->filled('specialization')) {
            $query->where('specialization', $request->specialization);
        }

        if ($request->boolean('available_only')) {
            $query->where('is_active', true);
        }

        return $query->get();
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        return Doctor::with('schedules')->findOrFail($id);
    }

    /**
     * Update the specified resource in storage.
     * Admin or Self.
     */
    public function update(Request $request, string $id)
    {
        $doctor = Doctor::findOrFail($id);
        $user = request()->user();

        // Authorization Rule: Admin or Self
        $isAdmin = $user instanceof \App\Models\User;
        $isSelf = $user instanceof \App\Models\Doctor && $user->id == $id;

        if (!$isAdmin && !$isSelf) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $request->validate([
            'email' => ['sometimes', 'email', Rule::unique('doctors')->ignore($doctor->id)],
            'password' => 'sometimes|string|min:6',
            'full_name' => 'sometimes|string',
            'phone_number' => 'nullable|string',
            'specialization' => 'sometimes|string',
            'qualification' => 'nullable|string',
            'experience' => 'integer|min:0',
            'consultation_fee' => 'sometimes|numeric',
            'is_active' => 'boolean',
        ]);

        $data = $request->except(['password', 'email']);

        if ($request->has('email')) {
            $data['email'] = $request->email;
        }

        if ($request->has('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $doctor->update($data);

        return $doctor;
    }
}
