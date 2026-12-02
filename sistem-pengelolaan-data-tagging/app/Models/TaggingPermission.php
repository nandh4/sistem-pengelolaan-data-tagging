<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaggingPermission extends Model
{
    protected $table = 'tagging_permissions';

    protected $fillable = [
        'tagging_id',
        'owner_id',
        'permitted_user_id',
    ];

    public function tagging(): BelongsTo
    {
        return $this->belongsTo(Tagging::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function permittedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'permitted_user_id');
    }
}