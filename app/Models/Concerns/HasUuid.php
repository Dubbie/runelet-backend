<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

trait HasUuid
{
    /**
     * Boot the trait's observers.
     * This method is automatically called by Laravel when the model is booting.
     */
    public static function bootHasUuid(): void
    {
        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = Str::uuid()->toString();
            }
        });
    }

    /**
     * Override the default route key resolution.
     * This allows us to use either the primary key (id) or the UUID for route model binding.
     *
     * @param mixed $value
     * @param string|null $field
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function resolveRouteBinding($value, $field = null)
    {
        // If the provided value is a valid UUID, search by the 'uuid' column.
        // Otherwise, fall back to the default behavior (searching by primary key 'id').
        return Str::isUuid($value)
            ? $this->where('uuid', $value)->firstOrFail()
            : parent::resolveRouteBinding($value, $field);
    }

    /**
     * By default, route model binding uses the primary key.
     * This is not strictly necessary with our override, but it's good practice
     * to declare that the model can be identified by its UUID.
     */
    public function getRouteKeyName()
    {
        return 'uuid';
    }
}
