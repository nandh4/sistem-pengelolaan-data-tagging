<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tagging extends Model
{
    protected $table = 'taggings';

    protected $fillable = [
        'assignment_id',
        'source_file',
        'assignment_status_alias',
        'level_6_full_code',
        'nama_usaha_bang',
        'nama_kk',
        'ada_keluarga_label',
        'ada_bang_usaha_label',
        'geotag_accuracy',
        'geotag_latitude',
        'geotag_longitude',
        'assigned_to',
        'import_batch_id',
        'created_by',
        'updated_by',
    ];

    public function getKodeKecamatanAttribute()
    {
        return substr($this->level_6_full_code, 0, 7);
    }

    public function assignedAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(TaggingPermission::class, 'tagging_id');
    }

    public function importBatch(): BelongsTo
{
    return $this->belongsTo(ImportBatch::class, 'import_batch_id');
}
}
