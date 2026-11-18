<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        if (!$user->employee) {
            return redirect()->route('dashboard')->with('info', 'Your user account is not linked to an employee profile.');
        }

        $employee = $user->employee->load(['department.manager']);

        return view('profile.index', compact('employee', 'user'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        if (!$user->employee) {
            return redirect()->route('dashboard')->with('error', 'Employee record not found.');
        }

        $validated = $request->validate([
            'Phone' => 'nullable|string|max:25',
        ]);

        $user->employee->update(['Phone' => $validated['Phone']]);

        return redirect()->route('profile.index')->with('success', 'Contact information updated successfully.');
    }
}
