<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public const PLANS = ['free' => 'Free', 'premium' => 'Premium', 'family' => 'Family', 'student' => 'Student'];

    public const ROLES = ['user' => 'User', 'artist' => 'Artist', 'admin' => 'Admin'];

    public const STATUSES = ['active' => 'Active', 'suspended' => 'Suspended', 'inactive' => 'Inactive'];

    public function index(Request $request): View
    {
        $users = User::query()
            ->when($request->query('q'), function ($query, string $q) {
                $query->where(fn ($inner) => $inner->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"));
            })
            ->when(array_key_exists($request->query('plan'), self::PLANS), fn ($query) => $query->where('plan', $request->query('plan')))
            ->when(array_key_exists($request->query('role'), self::ROLES), fn ($query) => $query->where('role', $request->query('role')))
            ->when(array_key_exists($request->query('status'), self::STATUSES), fn ($query) => $query->where('status', $request->query('status')))
            ->orderBy('name')
            ->paginate(8)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'stats' => $this->stats(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in(array_keys(self::ROLES))],
            'plan' => ['required', Rule::in(array_keys(self::PLANS))],
        ]);

        $user = User::create([...$data, 'status' => 'active']);

        AdminActivity::log('user', "Invited {$user->name}");

        return back()->with('toast', "User “{$user->name}” added");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'role' => ['required', Rule::in(array_keys(self::ROLES))],
            'plan' => ['required', Rule::in(array_keys(self::PLANS))],
            'status' => ['required', Rule::in(array_keys(self::STATUSES))],
        ]);

        if ($user->is($request->user()) && ($data['role'] !== 'admin' || $data['status'] !== 'active')) {
            return back()->withErrors(['role' => 'Kamu tidak bisa menurunkan role atau menonaktifkan akunmu sendiri.']);
        }

        $user->update($data);

        AdminActivity::log('update', "Updated user {$user->name}");

        return back()->with('toast', "User “{$user->name}” updated");
    }

    public function toggleSuspend(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 422, 'Kamu tidak bisa menangguhkan akunmu sendiri.');

        $suspend = $user->status !== 'suspended';
        $user->update(['status' => $suspend ? 'suspended' : 'active']);

        AdminActivity::log($suspend ? 'delete' : 'user', ($suspend ? 'Suspended ' : 'Reactivated ').$user->name);

        return back()->with('toast', "User “{$user->name}” ".($suspend ? 'suspended' : 'reactivated'));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 422, 'Kamu tidak bisa menghapus akunmu sendiri.');

        $user->delete();

        AdminActivity::log('delete', "Deleted user {$user->name}");

        return back()->with('toast', "User “{$user->name}” deleted");
    }

    private function stats(): array
    {
        $weekAgo = now()->subWeek();
        $twoWeeksAgo = now()->subWeeks(2);

        $growth = function ($query) use ($weekAgo) {
            $before = (clone $query)->where('created_at', '<', $weekAgo)->count();
            $added = (clone $query)->where('created_at', '>=', $weekAgo)->count();

            return $before > 0 ? round($added / $before * 100, 1) : ($added > 0 ? 100.0 : 0.0);
        };

        $newThisWeek = User::where('created_at', '>=', $weekAgo)->count();
        $newLastWeek = User::whereBetween('created_at', [$twoWeeksAgo, $weekAgo])->count();
        $suspended = User::where('status', 'suspended');
        $suspendedBefore = (clone $suspended)->where('updated_at', '<', $weekAgo)->count();
        $suspendedNow = $suspended->count();

        return [
            ['label' => 'Active users', 'value' => User::where('status', 'active')->count(), 'growth' => $growth(User::where('status', 'active'))],
            ['label' => 'Premium', 'value' => User::where('plan', 'premium')->count(), 'growth' => $growth(User::where('plan', 'premium'))],
            ['label' => 'New this week', 'value' => $newThisWeek, 'growth' => $newLastWeek > 0 ? round(($newThisWeek - $newLastWeek) / $newLastWeek * 100, 1) : 0.0],
            ['label' => 'Suspended', 'value' => $suspendedNow, 'growth' => $suspendedBefore > 0 ? round(($suspendedNow - $suspendedBefore) / $suspendedBefore * 100, 1) : 0.0],
        ];
    }
}
