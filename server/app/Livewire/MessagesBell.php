<?php

namespace App\Livewire;

use App\Models\ContactMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

// Topbar bell with unread contact-form messages. Opening a message marks it as
// read, which removes it from here for every admin.
class MessagesBell extends Component
{
    public function render(): View
    {
        // Rendered on every admin page: a pending migration must not break them all.
        $unread = Schema::hasTable('contact_messages')
            ? ContactMessage::where('is_read', false)->latest()->get()
            : collect();

        return view('livewire.messages-bell', [
            'count' => $unread->count(),
            'messages' => $unread->take(5),
        ]);
    }
}
