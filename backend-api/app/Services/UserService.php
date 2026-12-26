<?php

namespace App\Services;

use App\DTOs\UserData;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class UserService
{
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return User::query()->with('role')->latest('id')->paginate($perPage);
    }

    public function create(UserData $data): User
    {
        return DB::transaction(fn () => User::query()->create($data->toArray())->load('role'));
    }

    public function update(User $user, UserData $data): User
    {
        return DB::transaction(function () use ($user, $data): User {
            $user->fill($data->toArray());
            $user->save();

            return $user->load('role');
        });
    }

    public function delete(User $user): void
    {
        DB::transaction(fn () => $user->delete());
    }
}
