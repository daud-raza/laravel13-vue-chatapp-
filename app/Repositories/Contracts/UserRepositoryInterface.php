<?php

namespace App\Repositories\Contracts;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface UserRepositoryInterface
{
    public function findById(int $id): ?User;
    public function findByEmail(string $email): ?User;
    public function paginate(int $perPage = 15, ?string $search = null, ?int $excludeId = null): LengthAwarePaginator;
    public function getFollowers(User $user, int $perPage = 15): LengthAwarePaginator;
    public function getFollowing(User $user, int $perPage = 15): LengthAwarePaginator;
    public function getMyFollowing(User $user, ?string $search = null, int $perPage = 15): LengthAwarePaginator;
}
