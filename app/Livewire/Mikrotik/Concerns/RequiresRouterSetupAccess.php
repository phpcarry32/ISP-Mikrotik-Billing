<?php

namespace App\Livewire\Mikrotik\Concerns;

trait RequiresRouterSetupAccess
{
    /**
     * Livewire runs this on every request, before any property update or action,
     * so losing the permission takes effect at once. Resellers never get router setup.
     */
    public function bootRequiresRouterSetupAccess(): void
    {
        abort_if(auth()->user()?->reseller !== null, 403);
        abort_unless(hasAccess(['Super Admin'], ['mikrotik-setup']), 403);
    }
}
