@extends('layouts.app')

@section('title', 'Guards | Campus Patrol Monitor')

@section('content')
    <section class="panel">
        <h1 class="page-title">Guard Account Management</h1>
        <p class="subtle">Add, update, and maintain security guard user access.</p>
    </section>

    <section class="grid two" style="margin-top: 14px;">
        <article class="panel">
            <h2 style="font-size: 1.05rem; margin-bottom: 12px;">Create Guard Account</h2>
            <form method="POST" action="{{ route('admin.guards.store') }}" class="grid">
                @csrf
                <div>
                    <label class="field-label" for="name">Full Name</label>
                    <input class="input" id="name" name="name" value="{{ old('name') }}" required>
                </div>
                <div>
                    <label class="field-label" for="email">Email</label>
                    <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required>
                </div>
                <div>
                    <label class="field-label" for="password">Password</label>
                    <input class="input" id="password" type="password" name="password" required>
                </div>
                <div>
                    <label class="field-label" for="password_confirmation">Confirm Password</label>
                    <input class="input" id="password_confirmation" type="password" name="password_confirmation" required>
                </div>
                <button class="btn" type="submit">Create Guard</button>
            </form>
        </article>

        <article class="panel">
            <h2 style="font-size: 1.05rem; margin-bottom: 12px;">Guard Accounts</h2>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Guard</th>
                            <th>Email</th>
                            <th>Face Enrollment</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($guards as $guard)
                            <tr>
                                <td>{{ $guard->name }}</td>
                                <td>{{ $guard->email }}</td>
                                <td>
                                    <span class="tag {{ $guard->face_enrollments_count > 0 ? 'good' : 'warn' }}">
                                        {{ $guard->face_enrollments_count }} image{{ $guard->face_enrollments_count === 1 ? '' : 's' }}
                                    </span>
                                </td>
                                <td>
                                    <details>
                                        <summary class="subtle" style="cursor: pointer;">Edit</summary>
                                        <form method="POST" action="{{ route('admin.guards.update', $guard) }}" class="grid" style="margin-top: 8px;">
                                            @csrf
                                            @method('PUT')
                                            <input class="input" name="name" value="{{ $guard->name }}" required>
                                            <input class="input" type="email" name="email" value="{{ $guard->email }}" required>
                                            <input class="input" type="password" name="password" placeholder="New password (optional)">
                                            <input class="input" type="password" name="password_confirmation" placeholder="Confirm new password">
                                            <div class="actions">
                                                <button class="btn" type="submit">Save</button>
                                            </div>
                                        </form>
                                        <form action="{{ route('admin.guards.destroy', $guard) }}" method="POST" onsubmit="return confirm('Delete this guard account?');" style="margin-top: 8px;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger">Delete</button>
                                        </form>

                                        <div style="margin-top: 10px; border-top: 1px dashed var(--line); padding-top: 10px;">
                                            <div class="subtle" style="margin-bottom: 6px;">
                                                Face Enrollment (upload 3-5 clear face photos)
                                            </div>
                                            <form method="POST" action="{{ route('admin.guards.face-enrollments.store', $guard) }}" enctype="multipart/form-data" class="grid" style="gap: 8px;">
                                                @csrf
                                                <input class="input" type="file" name="face_image" accept="image/*" required>
                                                <button class="btn btn-secondary" type="submit">Upload Face Image</button>
                                            </form>

                                            @if ($guard->faceEnrollments->isNotEmpty())
                                                <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px;">
                                                    @foreach ($guard->faceEnrollments as $enrollment)
                                                        <div style="border: 1px solid var(--line); border-radius: 10px; padding: 6px; width: 112px; background: #f8fbff;">
                                                            <img
                                                                src="{{ $enrollment->image_url }}"
                                                                alt="Enrollment image"
                                                                style="width: 100%; height: 86px; object-fit: cover; border-radius: 8px; border: 1px solid var(--line);"
                                                            >
                                                            <form method="POST" action="{{ route('admin.guards.face-enrollments.destroy', [$guard, $enrollment]) }}" onsubmit="return confirm('Delete this enrollment image?');" style="margin-top: 6px;">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button class="btn btn-danger" type="submit" style="width: 100%; font-size: 0.78rem; padding: 6px 8px;">Remove</button>
                                                            </form>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </details>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="subtle">No guard accounts created yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="pagination">{{ $guards->links() }}</div>
        </article>
    </section>
@endsection
