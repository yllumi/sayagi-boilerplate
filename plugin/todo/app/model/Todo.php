<?php

declare(strict_types=1);

namespace plugin\todo\app\model;

use Illuminate\Database\Eloquent\SoftDeletes;
use support\Model;

/**
 * Todo Model
 *
 * A minimal todo item: title, status and timestamps.
 */
class Todo extends Model
{
    use SoftDeletes;

    public const STATUS_PENDING = 'pending';
    public const STATUS_DONE    = 'done';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_DONE,
    ];

    protected $table      = 'todos';
    protected $primaryKey = 'id';
    public $timestamps = true;

    protected $fillable = [
        'title',
        'status',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            $model->status ??= self::STATUS_PENDING;
        });
    }
}
