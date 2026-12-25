<?php

declare(strict_types=1);

namespace VmEngine\Regeons\Laravel\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $region_id
 * @property string $code
 */
class PostalCode extends Model
{
    public $timestamps = false;

    protected $table = 'region_postal_codes';

    protected $guarded = [];

    /** @return BelongsTo<Region, $this> */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }
}
