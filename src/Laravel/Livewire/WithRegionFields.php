<?php

declare(strict_types=1);

namespace VmEngine\Regeons\Laravel\Livewire;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Livewire\Attributes\Computed;
use VmEngine\Regeons\Laravel\Models\Country;
use VmEngine\Regeons\Laravel\Models\PostalCode;
use VmEngine\Regeons\Laravel\Models\Region;
use VmEngine\Regeons\Regeons;

/**
 * Cascading country → region selects for a Livewire form, with as many levels as the chosen country
 * has. Bind `countryId` and `regionIds.1` … `regionIds.N` (ids are strings). Call initRegionFields()
 * from mount(), merge regionRules() into validation and save regionAttributes().
 */
trait WithRegionFields
{
    public ?string $countryId = null;

    /** @var array<int, string|null> level (1 = top) => region id */
    public array $regionIds = [];

    /** @return list<string> ISO codes the country select offers; [] offers every country, one code locks it. */
    abstract protected function regionCountryCodes(): array;

    /** Deepest level the form stores; null = all the country has. */
    protected function regionDepth(): ?int
    {
        return null;
    }

    /**
     * @param  int|null  $regionId  the deepest saved region; its parents fill the levels above
     * @param  array<string, string|null>  $names  'country' and level names => saved text, matched
     *                                             case-insensitively when there is no region id
     */
    protected function initRegionFields(?int $countryId = null, ?int $regionId = null, array $names = []): void
    {
        $locked = $this->lockedCountryId();
        $region = $regionId === null ? null : Region::query()->find($regionId);
        $saved = $region?->country_id ?? $countryId ?? self::matchCountry($names['country'] ?? null);
        // Names saved under another country (e.g. before the country was locked) don't apply.
        if ($locked !== null && $saved !== null && $saved !== $locked) {
            $names = [];
        }
        $countryId = $locked ?? $saved;

        $this->countryId = $countryId === null ? null : (string) $countryId;
        $this->regionIds = [];

        // A region of another country (e.g. saved before the country was locked) doesn't apply.
        while ($region !== null && $region->country_id === $countryId) {
            if ($region->level <= ($this->regionDepth() ?? $region->level)) {
                $this->regionIds[$region->level] = (string) $region->id;
            }
            $region = $region->parent;
        }
        ksort($this->regionIds);

        if ($this->regionIds === [] && $countryId !== null) {
            $this->matchRegionNames($countryId, $names);
        }
    }

    /*
     * Changing a level clears every level below it. These run before the new value is assigned, so a
     * set that re-sends the current value (x-synapse-adv-select does on init) keeps the lower levels.
     */

    public function updatingCountryId(mixed $value): void
    {
        if ((string) ($this->countryId ?? '') !== (is_scalar($value) ? (string) $value : '')) {
            $this->regionIds = [];
        }
    }

    public function updatingRegionIds(mixed $value, ?string $level = null): void
    {
        if ($level === null || (string) ($this->regionIds[(int) $level] ?? '') === (is_scalar($value) ? (string) $value : '')) {
            return;
        }
        $this->regionIds = array_filter($this->regionIds, fn (int $key): bool => $key <= (int) $level, ARRAY_FILTER_USE_KEY);
    }

    #[Computed]
    public function regionCountryLocked(): bool
    {
        return $this->lockedCountryId() !== null;
    }

    /** @return array<int, string> level => name (state, county, …); empty for a country without data */
    #[Computed]
    public function regionLevels(): array
    {
        $code = is_numeric($this->countryId) ? Country::query()->whereKey((int) $this->countryId)->value('code') : null;
        $levels = [];
        foreach ($code === null ? [] : Regeons::levels((string) $code) as $index => $name) {
            if ($index < ($this->regionDepth() ?? PHP_INT_MAX)) {
                $levels[$index + 1] = $name;
            }
        }

        return $levels;
    }

    /** True when the chosen country's regions are in the database; otherwise use free text. */
    #[Computed]
    public function regionHasData(): bool
    {
        return is_numeric($this->countryId) && Region::query()->where('country_id', (int) $this->countryId)->exists();
    }

    /** @return list<array{value: string, label: string}> */
    #[Computed]
    public function regionCountryOptions(): array
    {
        $codes = $this->regionCountryCodes();

        return self::options(Country::query()->when($codes !== [], fn (Builder $query) => $query->whereIn('code', $codes)));
    }

    /** @return list<array{value: string, label: string}> */
    public function regionOptions(int $level): array
    {
        if (! isset($this->regionLevels[$level])) {
            return [];
        }
        if ($level === 1) {
            return self::options(Region::query()->where('country_id', (int) $this->countryId)->whereNull('parent_id'));
        }
        $parentId = $this->regionIds[$level - 1] ?? null;

        return is_numeric($parentId) ? self::options(Region::query()->where('parent_id', (int) $parentId)) : [];
    }

    /** @return list<string> postal codes of the chosen regions, for suggestions */
    #[Computed]
    public function regionPostalCodeOptions(): array
    {
        $ids = array_filter($this->regionIds, is_numeric(...));

        return PostalCode::query()->whereIn('region_id', $ids)->orderBy('code')->pluck('code')->all();
    }

    /** @return array<string, list<mixed>> each level must be under the one above it */
    protected function regionRules(): array
    {
        $country = self::exists(new Country);
        if ($this->regionCountryCodes() !== []) {
            $country->whereIn('code', $this->regionCountryCodes());
        }
        $rules = ['countryId' => [$this->lockedCountryId() === null ? 'nullable' : 'required', $country]];

        foreach (array_keys($this->regionLevels) as $level) {
            $rule = self::exists(new Region)->where('country_id', (int) $this->countryId)->where('level', $level);
            if ($level > 1) {
                $rule->where('parent_id', (int) ($this->regionIds[$level - 1] ?? 0));
            }
            $rules["regionIds.{$level}"] = ['nullable', $rule];
        }

        return $rules;
    }

    /** @return array{country_id: int|null, region_id: int|null} the deepest chosen region */
    protected function regionAttributes(): array
    {
        // Only levels with a rule: the browser can send any key in regionIds.
        $chosen = array_filter(array_intersect_key($this->regionIds, $this->regionLevels), is_numeric(...));
        ksort($chosen);

        return [
            'country_id' => is_numeric($this->countryId) ? (int) $this->countryId : null,
            'region_id' => $chosen === [] ? null : (int) end($chosen),
        ];
    }

    /** @return array<string, string|null> 'country' and each level name => chosen name, for text columns */
    protected function regionNames(): array
    {
        $names = ['country' => is_numeric($this->countryId) ? Country::query()->whereKey((int) $this->countryId)->value('name') : null];
        foreach ($this->regionLevels as $level => $label) {
            $id = $this->regionIds[$level] ?? null;
            $names[$label] = is_numeric($id) ? Region::query()->whereKey((int) $id)->value('name') : null;
        }

        return $names;
    }

    /** @param  array<string, string|null>  $names  top-down; stops at the first level that doesn't match */
    private function matchRegionNames(int $countryId, array $names): void
    {
        $parentId = null;
        $code = (string) Country::query()->whereKey($countryId)->value('code');
        foreach (Regeons::levels($code) as $index => $label) {
            $name = mb_strtolower(trim($names[$label] ?? ''));
            if ($name === '' || $index >= ($this->regionDepth() ?? PHP_INT_MAX)) {
                return;
            }
            $parentId = Region::query()->where('country_id', $countryId)->where('parent_id', $parentId)
                ->whereRaw('LOWER(name) = ?', [$name])->value('id');
            if ($parentId === null) {
                return;
            }
            $this->regionIds[$index + 1] = (string) $parentId;
        }
    }

    /** Country by ISO code or case-insensitive name. */
    private static function matchCountry(?string $name): ?int
    {
        $name = mb_strtolower(trim($name ?? ''));
        $id = $name === '' ? null : Country::query()->where(fn (Builder $query) => $query
            ->whereRaw('LOWER(code) = ?', [$name])
            ->orWhereRaw('LOWER(name) = ?', [$name]))
            ->value('id');

        return $id === null ? null : (int) $id;
    }

    private function lockedCountryId(): ?int
    {
        $codes = $this->regionCountryCodes();
        $id = count($codes) === 1 ? Country::query()->where('code', $codes[0])->value('id') : null;

        return $id === null ? null : (int) $id;
    }

    /**
     * Named with the model's connection, so a multi-tenant presence verifier checks the same
     * (central) rows the selects list.
     */
    private static function exists(Model $model): Exists
    {
        return Rule::exists($model->getConnection()->getName().'.'.$model->getTable(), 'id');
    }

    /**
     * @param  Builder<covariant Model>  $query
     * @return list<array{value: string, label: string}>
     */
    private static function options(Builder $query): array
    {
        return $query->orderBy('name')->pluck('name', 'id')
            ->map(fn (mixed $name, int|string $id): array => ['value' => (string) $id, 'label' => (string) $name])
            ->values()->all();
    }
}
