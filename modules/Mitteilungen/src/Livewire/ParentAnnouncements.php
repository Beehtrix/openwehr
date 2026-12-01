<?php

namespace Modules\Mitteilungen\src\Livewire;

use App\Services\ParentAccess;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Mitteilungen\src\Models\Announcement;

/** Eltern-Bereich: the current Mitteilungen for the parents of the child's Abteilungen ("Eltern der Abteilung"), with attachments */
class ParentAnnouncements extends Component
{
    #[Locked]
    public int $childId;

    /** On the first render and on every update: only a child of the signed-in parent */
    public function mount(): void
    {
        abort_unless(app(ParentAccess::class)->child($this->childId) !== null, 404);
    }

    public function hydrate(): void
    {
        $this->mount();
    }

    public function render()
    {
        $child = app(ParentAccess::class)->child($this->childId);

        return view('mitteilungen::livewire.parent-announcements', [
            'announcements' => Announcement::current()->forParentsOf($child)->with(['files', 'parentGroups'])
                ->orderByDesc('important')->latest()->limit(20)->get(),
        ]);
    }
}
