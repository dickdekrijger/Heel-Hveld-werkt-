<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    protected $fillable = ['source', 'name', 'organisation', 'email', 'message', 'handled_at'];

    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }

    public function sourceLabel(): string
    {
        return match ($this->source) {
            'aanbod' => 'Plek aanbieden',
            'werkgever' => 'Werkgever',
            default => 'Contact',
        };
    }
}
