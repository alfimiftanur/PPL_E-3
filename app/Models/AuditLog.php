<?php

namespace App\Models;

use App\Models\Concerns\HasUuidV7;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use HasUuidV7;

    protected $table = 'audit_logs';

    protected $primaryKey = 'event_id';

    public $timestamps = false;

    protected $fillable = [
        'event_id',
        'occurred_at',
        'service',
        'service_version',
        'actor_id',
        'actor_role',
        'action',
        'entity_type',
        'entity_id',
        'project_id',
        'result',
        'reason',
        'before',
        'after',
        'correlation_id',
        'request_method',
        'request_path',
    ];

    protected $casts = [
        'occurred_at' => 'datetime',
        'before' => 'array',
        'after' => 'array',
    ];

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new \RuntimeException('Catatan audit bersifat kekal dan tidak dapat diubah.');
        });

        static::deleting(function (): void {
            throw new \RuntimeException('Catatan audit bersifat kekal dan tidak dapat dihapus.');
        });
    }
}
