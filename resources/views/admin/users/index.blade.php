@extends('layouts.admin')

@section('title', 'Users')
@section('breadcrumb', 'Users')
@section('heading', 'User management')

@php
    use App\Http\Controllers\Admin\UserController;
    $planTones = ['premium' => 'accent', 'free' => 'gray', 'family' => 'violet', 'student' => 'green'];
    $avatarGradients = ['from-rose-500 to-red-700', 'from-amber-400 to-orange-600', 'from-violet-500 to-indigo-700', 'from-emerald-500 to-teal-700', 'from-fuchsia-500 to-pink-700', 'from-cyan-400 to-sky-700', 'from-pink-500 to-rose-700', 'from-lime-400 to-green-700'];
    $lastActive = function ($user) {
        if ($user->isOnline()) return null;
        if (! $user->last_active_at) return 'Never';
        if ($user->last_active_at->gt(now()->subMinutes(10))) return 'Just now';
        if ($user->last_active_at->isYesterday()) return 'Yesterday';
        return $user->last_active_at->diffForHumans();
    };
@endphp

@section('content')
    <section class="mb-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-4" aria-label="User summary">
        @foreach ($stats as $stat)
            <article class="rounded-[10px] border border-border bg-content px-4 py-4">
                <p class="text-[13px] text-text-secondary">{{ $stat['label'] }}</p>
                <p class="mt-1.5 flex items-baseline gap-2">
                    <span class="text-2xl font-bold">{{ number_format($stat['value']) }}</span>
                    <span class="text-xs font-semibold {{ $stat['growth'] < 0 ? 'text-danger' : 'text-success' }}">{{ $stat['growth'] < 0 ? '' : '+' }}{{ $stat['growth'] }}%</span>
                </p>
            </article>
        @endforeach
    </section>

    <form method="GET" class="mb-6 flex flex-wrap items-center gap-2.5">
        <x-admin.search-input placeholder="Search name or email" />
        <x-admin.filter-select name="plan" placeholder="All plans" :value="request('plan')" :options="UserController::PLANS" />
        <x-admin.filter-select name="role" placeholder="All roles" :value="request('role')" :options="UserController::ROLES" />
        <x-admin.filter-select name="status" placeholder="Status" :value="request('status')" :options="UserController::STATUSES" />
        <div class="ml-auto flex items-center gap-4">
            <span class="text-sm text-text-secondary">{{ number_format($users->total()) }} users</span>
            <x-admin.add-button modal="user-modal">Invite user</x-admin.add-button>
        </div>
    </form>

    <div class="overflow-x-auto rounded-[10px] border border-border bg-content">
        <table class="w-full min-w-[980px] text-left">
            <thead class="border-b border-border text-xs tracking-[0.06em] text-text-secondary uppercase">
                <tr>
                    <th class="px-5 py-4 font-semibold">User</th>
                    <th class="px-3 py-4 font-semibold">Plan</th>
                    <th class="px-3 py-4 font-semibold">Role</th>
                    <th class="px-3 py-4 font-semibold">Joined</th>
                    <th class="px-3 py-4 font-semibold">Last active</th>
                    <th class="px-3 py-4 font-semibold">Status</th>
                    <th class="py-4 pr-5 text-right font-semibold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse ($users as $user)
                    @php
                        $record = ['name' => $user->name, 'email' => $user->email, 'role' => $user->role, 'plan' => $user->plan, 'status' => $user->status];
                        $self = $user->is(auth()->user());
                    @endphp
                    <tr class="transition hover:bg-white/[0.02] {{ $user->status === 'suspended' ? 'bg-white/[0.03]' : '' }}">
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-3">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-linear-to-br text-sm font-bold {{ $avatarGradients[$user->id % count($avatarGradients)] }}">{{ $user->initials() }}</span>
                                <div class="min-w-0">
                                    <p class="truncate text-[15px] font-semibold">{{ $user->name }} @if ($self)<span class="text-xs font-normal text-muted">(you)</span>@endif</p>
                                    <p class="truncate text-xs text-text-secondary">{{ $user->email }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-3 py-3"><x-admin.pill :tone="$planTones[$user->plan] ?? 'gray'">{{ UserController::PLANS[$user->plan] ?? ucfirst($user->plan) }}</x-admin.pill></td>
                        <td class="px-3 py-3 text-sm text-text-secondary">{{ UserController::ROLES[$user->role] ?? ucfirst($user->role) }}</td>
                        <td class="px-3 py-3 text-sm text-text-secondary">{{ $user->created_at?->format('M j, Y') }}</td>
                        <td class="px-3 py-3 text-sm text-text-secondary">
                            @if ($user->isOnline())
                                <span class="flex items-center gap-1.5 text-success"><span class="size-1.5 rounded-full bg-success"></span> Online</span>
                            @else
                                {{ $lastActive($user) }}
                            @endif
                        </td>
                        <td class="px-3 py-3"><x-admin.status :value="$user->status" /></td>
                        <td class="py-3 pr-5">
                            <div class="flex justify-end gap-2">
                                <x-admin.icon-button icon="pencil" label="Edit {{ $user->name }}" data-open-modal="user-edit-modal" data-mode="edit"
                                    data-action="{{ route('admin.users.update', $user) }}" data-id="{{ $user->id }}" data-record="{{ json_encode($record) }}" />
                                @unless ($self)
                                    <details class="relative" data-menu>
                                        <summary class="flex size-8 cursor-pointer list-none items-center justify-center rounded-full bg-white/6 text-text-secondary transition hover:bg-white/12 hover:text-white" aria-label="More actions for {{ $user->name }}">
                                            <x-lucide-ellipsis class="size-4" />
                                        </summary>
                                        <div class="absolute top-full right-0 z-20 mt-1 w-44 rounded-lg border border-border bg-card p-1 shadow-xl">
                                            <form method="POST" action="{{ route('admin.users.suspend', $user) }}">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="block w-full rounded-md px-3 py-2 text-left text-sm hover:bg-card-hover">{{ $user->status === 'suspended' ? 'Reactivate' : 'Suspend' }}</button>
                                            </form>
                                            <button type="button" class="block w-full rounded-md px-3 py-2 text-left text-sm text-danger hover:bg-card-hover"
                                                data-confirm-action="{{ route('admin.users.destroy', $user) }}"
                                                data-confirm-title="Delete {{ $user->name }}?"
                                                data-confirm-body="{{ $user->name }}'s account, playlists and library will be permanently removed. This action cannot be undone."
                                                data-confirm-label="Delete user">Delete user</button>
                                        </div>
                                    </details>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-16 text-center text-sm text-text-secondary">Tidak ada user yang cocok dengan filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-admin.table-footer :paginator="$users" noun="users" />
@endsection

@push('modals')
    <x-admin.modal id="user-modal" title="Invite user" subtitle="Create an account; share the password with the user." :action="route('admin.users.store')" submit="Create user" width="w-[560px]">
        <x-admin.field label="Full name" name="name" placeholder="Alya Putri" />
        <x-admin.field label="Email" name="email" type="email" placeholder="alya.putri@mail.com" />
        <x-admin.field label="Temporary password" name="password" type="text" placeholder="Min. 8 characters" />
        <div class="grid gap-4 sm:grid-cols-2">
            <x-admin.field label="Role" name="role" :options="UserController::ROLES" value="user" />
            <x-admin.field label="Plan" name="plan" :options="UserController::PLANS" value="free" />
        </div>
    </x-admin.modal>

    <x-admin.modal id="user-edit-modal" title="Edit user" :action="route('admin.users.index')" submit="Save changes" width="w-[560px]">
        <x-admin.field label="Full name" name="name" />
        <x-admin.field label="Email" name="email" type="email" />
        <div class="grid gap-4 sm:grid-cols-3">
            <x-admin.field label="Role" name="role" :options="UserController::ROLES" />
            <x-admin.field label="Plan" name="plan" :options="UserController::PLANS" />
            <x-admin.field label="Status" name="status" :options="UserController::STATUSES" />
        </div>
    </x-admin.modal>
@endpush
