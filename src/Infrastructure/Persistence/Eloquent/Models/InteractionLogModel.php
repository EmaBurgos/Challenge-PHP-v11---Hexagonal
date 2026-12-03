<?php

declare(strict_types=1);

namespace Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $service
 * @property string $method
 * @property string $path
 * @property array<array-key, mixed>|null $request_body
 * @property array<array-key, mixed>|null $response_body
 * @property int $http_status
 * @property string $ip
 * @property Carbon $created_at
 */
class InteractionLogModel extends Model
{
    protected $table = 'interaction_logs';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'service',
        'method',
        'path',
        'request_body',
        'response_body',
        'http_status',
        'ip',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'request_body' => 'array',
            'response_body' => 'array',
            'http_status' => 'integer',
            'created_at' => 'datetime',
        ];
    }
}
