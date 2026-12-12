<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * The latest MEIDAM-AR Intercambio event of one case: an upsert while it is
 * shared, a delete once it stopped being shared. See the migration for why a
 * case has a single row.
 *
 * @property int $id
 * @property string $event
 * @property string $origin_id
 * @property string $origin_url
 * @property string $kind
 * @property string|null $species
 * @property string|null $state
 * @property float|null $lat
 * @property float|null $lng
 * @property Carbon $occurred_at
 */
class ExchangeChange extends Model
{
    public const string UPSERT = 'upsert';

    public const string DELETE = 'delete';

    public $timestamps = false;

    protected $fillable = [
        'post_type',
        'post_id',
        'event',
        'origin_id',
        'origin_url',
        'kind',
        'species',
        'state',
        'lat',
        'lng',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lng' => 'float',
            'occurred_at' => 'datetime',
        ];
    }

    public function post(): MorphTo
    {
        return $this->morphTo();
    }
}
