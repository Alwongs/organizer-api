<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SyncedEntity extends Model
{
    protected $table = 'synced_entities';
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'entity_id',
        'entity_type',
        'data',
        'updated_at',
        'is_deleted',
    ];

    protected $casts = [
        'is_deleted' => 'boolean',
        'updated_at' => 'integer',
    ];
}