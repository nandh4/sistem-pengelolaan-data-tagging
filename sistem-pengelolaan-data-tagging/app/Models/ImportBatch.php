<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportBatch extends Model
{
    protected $table = 'import_batches';

    protected $fillable = [
        'user_id',
        'source_file',
        'batch_name',
        'total_rows',
        'imported_rows',
        'skipped_rows',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function taggings(): HasMany
    {
        return $this->hasMany(Tagging::class, 'import_batch_id');
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(
            ImportBatchPermission::class,
            'import_batch_id'
        );
    }
}