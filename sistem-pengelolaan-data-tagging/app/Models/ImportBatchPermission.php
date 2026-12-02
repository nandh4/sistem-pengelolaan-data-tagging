<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportBatchPermission extends Model
{
    protected $table = 'import_batch_permissions';

    protected $fillable = [
        'import_batch_id',
        'owner_id',
        'permitted_user_id',
    ];

    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(
            ImportBatch::class,
            'import_batch_id'
        );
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
