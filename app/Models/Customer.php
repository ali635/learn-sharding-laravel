<?php

namespace App\Models;

use App\Services\ShardRouter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory;

    protected $table = 'customers';

    protected $primaryKey = 'id';

    /**
     * Sharded tables cannot use local database auto-incrementing.
     * IDs are assigned centrally by the application.
     */
    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'id',
        'name',
        'email',
        'city',
    ];

    /**
     * Helper to start an Eloquent query on a specific shard connection.
     *
     * @return Builder<Customer>
     */
    public static function onShard(string $connection): Builder
    {
        $instance = new static;
        $instance->setConnection($connection);

        return $instance->newQuery();
    }

    /**
     * Resolve which shard this customer belongs to based on its ID.
     */
    public function getOwningShard(): string
    {
        return app(ShardRouter::class)->resolveShard((int) $this->id);
    }
}
