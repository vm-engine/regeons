<?php

declare(strict_types=1);

namespace VmEngine\Regeons\Laravel\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code ISO 3166-1 alpha-2
 * @property string $name
 */
class Country extends Model
{
    public $timestamps = false;

    protected $table = 'region_countries';

    protected $guarded = [];

    /** @return HasMany<Region, $this> */
    public function regions(): HasMany
    {
        return $this->hasMany(Region::class);
    }
}
