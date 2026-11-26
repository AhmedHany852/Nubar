<?php

namespace App\Policies;

use App\Models\Folder;
use App\Models\User;
use App\Services\AccessService;

class FolderPolicy
{
    public function __construct(private AccessService $access) {}

    public function view(User $user, Folder $folder): bool
    {
        return $this->access->folderLevel($user, $folder) >= AccessService::VIEW;
    }

    /** رفع / فولدر جديد جواه / أيقونة / إعادة تسمية / نقل */
    public function update(User $user, Folder $folder): bool
    {
        return $this->access->folderLevel($user, $folder) >= AccessService::EDIT;
    }

    public function delete(User $user, Folder $folder): bool
    {
        return $this->access->folderLevel($user, $folder) >= AccessService::EDIT;
    }
}
