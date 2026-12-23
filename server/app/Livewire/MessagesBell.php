<?php

namespace App\Livewire;

use App\Models\ContactMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

// Topbar bell with contact-form messages nobody has answered yet. Opening one is
// not enough to remove it: it has to be answered or marked as answered.
class MessagesBell extends Component
{
    public function render(): View
    {
        // Rendered on every admin page: a pending migration must not break them all.
        $unanswered = Schema::hasColumn('contact_messages', 'replied_at')
            ? ContactMessage::unanswered()->latest()->get()
            : collect();

        return view('livewire.messages-bell', [
            'count' => $unanswered->count(),
            'messages' => $unanswered->take(5),
        ]);
    }
}
