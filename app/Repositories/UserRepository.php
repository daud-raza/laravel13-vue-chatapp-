<?php

namespace App\Repositories;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class UserRepository implements UserRepositoryInterface
{
    public function findById(int $id): ?User
    {
        return User::find($id);
    }

    public function findByEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    public function paginate(int $perPage = 15, ?string $search = null, ?int $excludeId = null): LengthAwarePaginator
    {
        return User::query()
            // Exclude the authenticated user from every People listing — applied at
            // the query level so search, sorting, filtering, and the paginated
            // total count all reflect the exclusion. Guarded with !== null (not a
            // truthy check) so a legitimate id of 0 would still be excluded.
            ->when($excludeId !== null, fn ($q) => $q->where('id', '!=', $excludeId))
            ->when($search, fn ($q) => $q->where(function ($inner) use ($search) {
                $inner->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            }))
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getFollowers(User $user, int $perPage = 15): LengthAwarePaginator
    {
        return $user->followers()->orderBy('followers.created_at', 'desc')->paginate($perPage);
    }

    public function getFollowing(User $user, int $perPage = 15): LengthAwarePaginator
    {
        return $user->following()->orderBy('followers.created_at', 'desc')->paginate($perPage);
    }

    public function getMyFollowing(User $user, ?string $search = null, int $perPage = 15): LengthAwarePaginator
    {
        // belongsToMany to a SoftDeletes model applies the soft-delete global
        // scope automatically, so deleted/deactivated accounts are excluded.
        // A user can never follow themselves (guarded in UserService), so the
        // authenticated user can never appear in their own following list.
        return $user->following()
            ->when($search, fn ($q) => $q->where(function ($inner) use ($search) {
                $inner->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%");
            }))
            ->orderBy('followers.created_at', 'desc')
            ->paginate($perPage)
            ->withQueryString();
    }
}
