<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Application extends Model
{
    use BelongsToSite, HasFactory;

    protected $fillable = ['vacancy_id', 'user_id', 'name', 'email', 'phone', 'motivation', 'cv_path', 'status', 'site_id', 'is_spam'];

    protected function casts(): array
    {
        return ['status' => ApplicationStatus::class, 'is_spam' => 'boolean'];
    }

    protected function inferSiteId(): ?int
    {
        return $this->vacancy_id ? Vacancy::withoutGlobalScopes()->whereKey($this->vacancy_id)->value('site_id') : null;
    }

    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(Vacancy::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
