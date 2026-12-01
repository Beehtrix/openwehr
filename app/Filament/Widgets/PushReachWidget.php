<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\PushReachPage;
use App\Services\PushReach;
use Filament\Widgets\Widget;

/** Admin dashboard: how many active Kameraden with a login get push, with a link to the list */
class PushReachWidget extends Widget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 2;

    protected string $view = 'filament.widgets.push-reach';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->is_admin;
    }

    protected function getViewData(): array
    {
        return [
            'summary' => app(PushReach::class)->summary(),
            'url' => PushReachPage::getUrl(),
        ];
    }
}
