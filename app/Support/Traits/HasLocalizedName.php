<?php

namespace App\Support\Traits;

trait HasLocalizedName
{
    public function getNameAttribute(): string
    {
        return app()->getLocale() === 'ar'
            ? ($this->name_ar ?: ($this->name_en ?? ''))
            : ($this->name_en ?: ($this->name_ar ?? ''));
    }
}
