<?php

declare(strict_types=1);

namespace VmEngine\Regeons\Laravel\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $country_id
 * @property int|null $parent_id
 * @property int $level 1 = the top level under the country
 * @property string $code official code, dotted by level
 * @property string $name
 */
class Region extends Model
{
    public $timestamps = false;

    protected $table = 'regions';

    protected $guarded = [];

    protected $casts = ['country_id' => 'integer', 'parent_id' => 'integer', 'level' => 'integer'];

    /** @return BelongsTo<Country, $this> */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    /** @return BelongsTo<Region, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<Region, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** @return HasMany<PostalCode, $this> */
    public function postalCodes(): HasMany
    {
        return $this->hasMany(PostalCode::class);
    }
}
