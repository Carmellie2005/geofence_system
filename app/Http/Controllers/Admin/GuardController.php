<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GuardFaceEnrollment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GuardController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $guards = User::query()
            ->where('role', User::ROLE_GUARD)
            ->with(['faceEnrollments' => fn ($query) => $query->latest()])
            ->withCount('faceEnrollments')
            ->latest()
            ->paginate(10);

        return view('admin.guards.index', [
            'guards' => $guards,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => User::ROLE_GUARD,
        ]);

        return redirect()
            ->route('admin.guards.index')
            ->with('success', 'Guard account created.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $guard): RedirectResponse
    {
        abort_if($guard->role !== User::ROLE_GUARD, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($guard->id),
            ],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $guard->name = $validated['name'];
        $guard->email = $validated['email'];

        if (! empty($validated['password'])) {
            $guard->password = Hash::make($validated['password']);
        }

        $guard->save();

        return redirect()
            ->route('admin.guards.index')
            ->with('success', 'Guard account updated.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $guard): RedirectResponse
    {
        abort_if($guard->role !== User::ROLE_GUARD, 404);

        $guard->delete();

        return redirect()
            ->route('admin.guards.index')
            ->with('success', 'Guard account deleted.');
    }

    public function storeFaceEnrollment(Request $request, User $guard): RedirectResponse
    {
        abort_if($guard->role !== User::ROLE_GUARD, 404);

        $validated = $request->validate([
            'face_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $path = $validated['face_image']->store('guard-face-enrollments', 'public');

        GuardFaceEnrollment::query()->create([
            'guard_id' => $guard->id,
            'image_path' => $path,
            'is_active' => true,
            'uploaded_by' => auth()->id(),
        ]);

        return redirect()
            ->route('admin.guards.index')
            ->with('success', 'Face enrollment image uploaded for '.$guard->name.'.');
    }

    public function destroyFaceEnrollment(User $guard, GuardFaceEnrollment $enrollment): RedirectResponse
    {
        abort_if($guard->role !== User::ROLE_GUARD, 404);
        abort_if($enrollment->guard_id !== $guard->id, 404);

        Storage::disk('public')->delete($enrollment->image_path);
        $enrollment->delete();

        return redirect()
            ->route('admin.guards.index')
            ->with('success', 'Face enrollment image removed.');
    }
}
