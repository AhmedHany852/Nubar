<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Permission extends Model
{
    protected $fillable = [
        'permissible_type', 'permissible_id',
        'grantee_type', 'grantee_id',
        'level', 'created_by',
    ];

    public function permissible() { return $this->morphTo(); }  // folder | file
    public function grantee()     { return $this->morphTo(); }  // user | group
}
