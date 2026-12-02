<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'name',
        'username',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    // Data yang menjadi tanggung jawab admin.
    public function assignedTaggings(): HasMany
    {
        return $this->hasMany(Tagging::class, 'assigned_to');
    }

    // Data yang pertama kali dimasukkan admin.
    public function createdTaggings(): HasMany
    {
        return $this->hasMany(Tagging::class, 'created_by');
    }

    // Data yang terakhir diubah admin.
    public function updatedTaggings(): HasMany
    {
        return $this->hasMany(Tagging::class, 'updated_by');
    }

    // Izin yang diberikan sebagai pemilik data.
    public function permissionsGiven(): HasMany
    {
        return $this->hasMany(
            TaggingPermission::class,
            'owner_id'
        );
    }

    // Izin yang diterima untuk membantu admin lain.
    public function permissionsReceived(): HasMany
    {
        return $this->hasMany(
            TaggingPermission::class,
            'permitted_user_id'
        );
    }

    // Batch CSV yang dimiliki admin.
public function importBatches(): HasMany
{
    return $this->hasMany(ImportBatch::class, 'user_id');
}

// Izin akses batch yang diberikan.
public function importBatchPermissionsGiven(): HasMany
{
    return $this->hasMany(
        ImportBatchPermission::class,
        'owner_id'
    );
}

// Izin akses batch yang diterima.
public function importBatchPermissionsReceived(): HasMany
{
    return $this->hasMany(
        ImportBatchPermission::class,
        'permitted_user_id'
    );
}
}
