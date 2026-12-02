<?php

namespace App\Filament\Widgets;

use App\Services\SetupChecklist;
use Filament\Widgets\Widget;

/** Admin dashboard of a new installation: the first steps, ticked automatically, gone once all are done */
class SetupChecklistWidget extends Widget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = -10;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.setup-checklist';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->is_admin && ! app(SetupChecklist::class)->complete();
    }

    protected function getViewData(): array
    {
        $steps = app(SetupChecklist::class)->steps();
        $required = array_filter($steps, fn (array $step) => ! $step['optional']);

        return [
            'steps' => $steps,
            'done' => count(array_filter($required, fn (array $step) => $step['done'])),
            'total' => count($required),
        ];
    }
}
