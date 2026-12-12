<?php

namespace App\Livewire;

use App\Models\NotificationLogs;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class NotificationList extends Component
{
    public $notificationCount = 0;

    public $notifications = [];

    /** Same rule as the notifications link in the account menu. */
    private function canViewNotifications(): bool
    {
        return hasAccess(['Super Admin', 'Admin']) && auth()->user()->reseller === null;
    }

    private function authorizeNotifications(): void
    {
        abort_unless($this->canViewNotifications(), 403);
    }

    public function mount()
    {
        // The bell is embedded in pages, so hide the count rather than fail the page.
        if (! $this->canViewNotifications()) {
            return;
        }

        static $count = null;
        if ($count === null) {
            $count = NotificationLogs::whereNull('read_by')->count();
        }
        $this->notificationCount = $count;
    }

    public function loadNotifications()
    {
        $this->authorizeNotifications();

        $this->notifications = NotificationLogs::latest()->take(5)->get();

        $this->notificationCount = NotificationLogs::whereNull('read_by')->count();
    }

    public function markAsRead($id)
    {
        $this->authorizeNotifications();

        NotificationLogs::where('id', $id)->update([
            'read_by' => Auth::user()->name,
            'read_at' => Carbon::now(),
        ]);

        // Notification marked as read and updated in the database
        $this->loadNotifications();

        // Optionally, you can use a flash message to notify the user
        flash()->success('Notification marked as read');
    }

    public function markAllAsRead()
    {
        $this->authorizeNotifications();

        NotificationLogs::whereNull('read_by')->update([
            'read_by' => Auth::user()->name,
            'read_at' => Carbon::now(),
        ]);

        // All notifications marked as read and updated in the database
        $this->loadNotifications();

        // Optionally, you can use a flash message to notify the user
        flash()->success('All notifications marked as read');
    }

    public function render()
    {
        return view('livewire.notification-list'); // default view without layout
    }
}
