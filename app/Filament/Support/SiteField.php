<?php

namespace App\Filament\Support;

use App\Models\Site;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;

/** Herbruikbare site-velden voor alle resources. */
class SiteField
{
    public static function select(string $name = 'site_id'): Select
    {
        return Select::make($name)
            ->label('Site')
            ->relationship('site', 'name')
            ->searchable()
            ->preload()
            ->default(fn () => Site::default()->id)
            ->required();
    }

    public static function column(): TextColumn
    {
        return TextColumn::make('site.name')
            ->label('Site')
            ->badge()
            ->color('gray')
            ->toggleable();
    }

    public static function filter(): SelectFilter
    {
        return SelectFilter::make('site_id')
            ->label('Site')
            ->relationship('site', 'name')
            ->searchable()
            ->preload();
    }
}
