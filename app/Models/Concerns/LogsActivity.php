<?php

namespace App\Models\Concerns;

use App\Models\Activity;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Legt aanmaken, wijzigen en verwijderen vast in het logboek. */
trait LogsActivity
{
    protected static array $ignoredForLog = ['updated_at', 'views', 'board_position', 'jortt_synced_at', 'remember_token', 'password'];

    public static function bootLogsActivity(): void
    {
        static::created(fn ($model) => Activity::record('aangemaakt', $model, $model->logLabel()));

        static::updated(function ($model) {
            $changes = collect($model->getChanges())->except(self::$ignoredForLog);
            if ($changes->isEmpty()) {
                return;
            }
            $old = collect($model->getOriginal())->only($changes->keys());
            Activity::record('bijgewerkt', $model, $model->logLabel(), [
                'oud' => $old->map(fn ($v) => $v instanceof \BackedEnum ? $v->value : $v)->all(),
                'nieuw' => $changes->all(),
            ]);
        });

        static::deleted(fn ($model) => Activity::record('verwijderd', $model, $model->logLabel()));
    }

    public function activities(): MorphMany
    {
        return $this->morphMany(Activity::class, 'subject')->latest('created_at');
    }

    public function logLabel(): string
    {
        return (string) ($this->name ?? $this->title ?? $this->number ?? '#'.$this->getKey());
    }
}
