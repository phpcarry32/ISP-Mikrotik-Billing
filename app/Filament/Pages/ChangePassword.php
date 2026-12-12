<?php

namespace App\Filament\Pages;

use App\Models\MainSiteData;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class ChangePassword extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-lock-closed';

    protected string $view = 'filament.pages.change-password';

    protected static ?string $navigationLabel = 'Change Password';

    protected static ?string $title = 'Change Password';

    protected static ?int $navigationSort = 7;

    public string $currentPassword = '';

    public string $newPassword = '';

    public string $confirmPassword = '';

    public bool $success = false;

    public static function shouldRegisterNavigation(): bool
    {
        $changePasswordEnabled = MainSiteData::getValue('portal_change_password_enabled', 1);

        return $changePasswordEnabled && auth()->guard('ppp')->check();
    }

    public function mount(): void
    {
        $changePasswordEnabled = MainSiteData::getValue('portal_change_password_enabled', 1);
        if (! $changePasswordEnabled || ! Auth::guard('ppp')->check()) {
            abort(403);
        }
    }

    public function save(): void
    {
        $this->mount(); // the page may have been switched off since it was opened
        $this->success = false;

        $this->validate([
            'currentPassword' => 'required|string',
            // mtQuote() drops control characters, which would leave the router with a different password.
            'newPassword' => ['required', 'string', 'min:6', 'max:64', 'not_regex:/[\x00-\x1F\x7F]/'],
            'confirmPassword' => 'required|same:newPassword',
        ], [
            'confirmPassword.same' => 'The confirmation password does not match.',
            'newPassword.min' => 'New password must be at least 6 characters.',
        ]);

        $user = Auth::guard('ppp')->user();

        // PPPoE passwords are stored as plain text (synced from MikroTik)
        if ($user->password !== $this->currentPassword) {
            $this->addError('currentPassword', 'The current password is incorrect.');

            return;
        }

        if ($this->currentPassword === $this->newPassword) {
            $this->addError('newPassword', 'New password must be different from the current password.');

            return;
        }

        try {
            // A self-registered account has no router until staff assign one.
            if (! empty($user->router_name)) {
                app(\App\Http\Controllers\MikrotikController::class)->updatePPPSecret($user->router_name, $user->username, 'password', $this->newPassword);
            }
        } catch (\Throwable $e) {
            \Log::error('ChangePassword router sync failed: '.$e->getMessage());
            $this->addError('newPassword', 'Failed to update password on the router. Please try again.');

            return;
        }

        $user->update(['password' => $this->newPassword]);

        $this->currentPassword = '';
        $this->newPassword = '';
        $this->confirmPassword = '';
        $this->success = true;
    }
}
