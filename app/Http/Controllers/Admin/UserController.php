<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules;

class UserController extends Controller
{
    public function index()
    {
        $users = User::where('role', '!=', 'admin')->latest()->paginate(15);
        $patientsWithoutAccess = Patient::withoutAccess()->orderBy('reg_number')->get();
        return view('admin.users.index', compact('users', 'patientsWithoutAccess'));
    }

    public function create(Request $request)
    {
        $patients = Patient::withoutAccess()->orderBy('reg_number')->get();

        $preselectedPatient = $request->filled('patient_id')
            ? Patient::withoutAccess()->find($request->integer('patient_id'))
            : null;

        return view('admin.users.create', compact('patients', 'preselectedPatient'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'       => 'required|string|max:255',
            'email'      => 'required|email|unique:users,email',
            'role'       => 'required|in:admin,rch,secretary,parent',
            'phone'      => 'nullable|string|max:20',
            'password'   => ['required', 'confirmed', Rules\Password::defaults()],
            'patient_id' => 'required_if:role,parent|exists:patients,id|unique:patients,user_id',
        ], [
            'patient_id.required_if' => 'Please select a patient to link this parent account to.',
            'patient_id.unique'      => 'This patient is already linked to another parent account.',
        ]);

        $validated['password'] = bcrypt($validated['password']);

        $user = User::create($validated);

        if ($request->role === 'parent' && $request->filled('patient_id')) {
            Patient::where('id', $request->patient_id)->update(['user_id' => $user->id]);
        }

        return redirect()->route('admin.users.index')
            ->with('success', __('User created successfully'));
    }

    public function edit(User $user)
    {
        $linkedPatientId = $user->patient?->id;
        $patients = Patient::whereNull('user_id')
            ->orWhere('user_id', $user->id)
            ->orderBy('reg_number')
            ->get();

        return view('admin.users.edit', compact('user', 'patients', 'linkedPatientId'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name'       => 'required|string|max:255',
            'email'      => 'required|email|unique:users,email,' . $user->id,
            'role'       => 'required|in:admin,rch,secretary,parent',
            'phone'      => 'nullable|string|max:20',
            'patient_id' => 'nullable|exists:patients,id|unique:patients,user_id,' . $user->id . ',user_id',
        ]);

        $user->update($validated);

        $currentPatientId = $user->patient?->id;
        $newPatientId = $request->filled('patient_id') ? (int) $request->patient_id : null;

        if ($request->role === 'parent' && $newPatientId && $newPatientId !== $currentPatientId) {
            if ($currentPatientId) {
                Patient::where('id', $currentPatientId)->update(['user_id' => null]);
            }
            Patient::where('id', $newPatientId)->update(['user_id' => $user->id]);
        } elseif ($request->role !== 'parent' && $currentPatientId) {
            Patient::where('id', $currentPatientId)->update(['user_id' => null]);
        }

        return redirect()->route('admin.users.index')
            ->with('success', __('User updated successfully'));
    }

    public function impersonate(User $user)
    {
        if ($user->role === 'admin') {
            return back()->with('error', 'Cannot impersonate another admin.');
        }

        if ($user->id === auth()->id()) {
            return back()->with('error', 'Cannot impersonate yourself.');
        }

        session(['impersonator' => auth()->id()]);
        Auth::login($user);

        return match ($user->role) {
            'rch'       => redirect()->route('rch.dashboard'),
            'secretary' => redirect()->route('secretary.dashboard'),
            'parent'    => redirect()->route('parent.dashboard'),
            default     => redirect()->route('dashboard'),
        };
    }

    public function impersonateLeave()
    {
        $originalId = session('impersonator');

        if (! $originalId) {
            return redirect()->route('dashboard');
        }

        $originalAdmin = User::findOrFail($originalId);
        session()->forget('impersonator');
        Auth::login($originalAdmin);

        return redirect()->route('admin.users.index')
            ->with('success', 'Returned to admin account.');
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $user->delete();
        return redirect()->route('admin.users.index')->with('success', __('User updated successfully'));
    }

    public function toggleActive(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        $user->update(['is_active' => !$user->is_active]);

        return back()->with('success', __('User updated successfully'));
    }
}
