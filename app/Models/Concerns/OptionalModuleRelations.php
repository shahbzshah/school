<?php

namespace App\Models\Concerns;

use App\Models\SmClass;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

trait OptionalModuleRelations
{
    protected function optionalModuleBelongsTo(string $module, string $related, string $foreignKey, string $ownerKey = 'id', bool $withDefault = true): BelongsTo
    {
        if (! moduleStatusCheck($module) || ! class_exists($related)) {
            $relation = $this->belongsTo(SmClass::class, $foreignKey, $ownerKey)->whereRaw('1 = 0');

            return $withDefault ? $relation->withDefault() : $relation;
        }

        $relation = $this->belongsTo($related, $foreignKey, $ownerKey);

        return $withDefault ? $relation->withDefault() : $relation;
    }

    protected function optionalModuleHasMany(string $module, string $related, string $foreignKey, string $localKey = 'id'): HasMany
    {
        if (! moduleStatusCheck($module) || ! class_exists($related)) {
            return $this->hasMany(SmClass::class, 'id', $localKey)->whereRaw('1 = 0');
        }

        return $this->hasMany($related, $foreignKey, $localKey);
    }

    protected function optionalModuleHasOne(string $module, string $related, string $foreignKey, string $localKey = 'id'): HasOne
    {
        if (! moduleStatusCheck($module) || ! class_exists($related)) {
            return $this->hasOne(SmClass::class, 'id', $localKey)->whereRaw('1 = 0');
        }

        return $this->hasOne($related, $foreignKey, $localKey);
    }
}
