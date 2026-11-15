<?php

namespace App\Models\Concerns;

use App\Models\Site;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Koppelt een model aan een site. Op publieke pagina's (middleware `site.scope`)
 * zie je alleen records van de site van het huidige domein.
 */
trait BelongsToSite
{
    protected static bool $siteScoping = false;

    public static function bootBelongsToSite(): void
    {
        static::addGlobalScope('site', function (Builder $query) {
            if (self::scopingEnabled()) {
                $query->where($query->getModel()->getTable().'.site_id', Site::current()->id);
            }
        });

        static::creating(function ($model) {
            $model->site_id ??= $model->inferSiteId() ?? Site::current()->id;
        });
    }

    protected function inferSiteId(): ?int
    {
        return null;
    }

    public static function scopingEnabled(): bool
    {
        return app()->bound('site.scoping') && app('site.scoping') === true;
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function scopeForSite(Builder $query, Site|int|null $site): void
    {
        $query->when($site, fn ($q) => $q->where($this->getTable().'.site_id', $site instanceof Site ? $site->id : $site));
    }
}
