<?php

namespace App\Policies;

use App\Models\StoredFile;
use App\Models\User;
use App\Services\AccessService;

class StoredFilePolicy
{
    public function __construct(private AccessService $access) {}

    public function view(User $user, StoredFile $file): bool
    {
        return $this->access->fileLevel($user, $file) >= AccessService::VIEW;
    }

    public function update(User $user, StoredFile $file): bool
    {
        return $this->access->fileLevel($user, $file) >= AccessService::EDIT;
    }

    public function delete(User $user, StoredFile $file): bool
    {
        return $this->access->fileLevel($user, $file) >= AccessService::EDIT;
    }
}
