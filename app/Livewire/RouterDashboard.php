<?php

namespace App\Livewire;

use App\Http\Controllers\MikrotikController;
use App\Models\PPPSecrets;
use App\Models\RouterList;
use Livewire\Component;

class RouterDashboard extends Component
{
    public ?int $routerId = null;
    public string $routerName = '';

    // Fetched data
    public array $systemResource = [];
    public array $systemIdentity = [];
    public array $systemHealth = [];
    public array $interfaces = [];
    public array $activeSessions = [];
    public array $recentLogs = [];
    public array $ipAddresses = [];

    public bool $loading = true;
    public bool $connected = false;
    public string $error = '';
    public string $connectionType = '';

    /** Runs on every request, so it covers each action as well as the page. */
    public function boot(): void
    {
        abort_unless(hasAccess(['Super Admin'], ['mikrotik-setup']), 403, 'Unauthorized action.');
    }

    public function mount(?int $id = null)
    {
        if ($id) {
            $this->routerId = $id;
            $router = RouterList::find($id);
            if ($router) {
                $this->routerName = $router->router_name;
            }
        }
    }

    public function loadDashboard(): void
    {
        $this->loading = true;
        $this->error = '';

        if (! $this->routerId) {
            $this->error = 'No router selected.';
            $this->loading = false;

            return;
        }

        $router = RouterList::find($this->routerId);
        if (! $router || $router->action !== 'connected') {
            $this->error = 'Router not found or not connected.';
            $this->loading = false;

            return;
        }

        $ctrl = app(MikrotikController::class);

        try {
            // System Resource (CPU, RAM, HDD, Uptime, Version, Board)
            $resResult = $ctrl->singleRead(
                $router->router_name,
                '/system/resource/print',
                '/system resource print',
                [],
                false
            );

            if (! empty($resResult)) {
                $this->systemResource = $resResult[0] ?? $resResult;
                $this->connected = true;
                $this->connectionType = 'API/SSH';
            } else {
                $this->error = 'Could not fetch system resource.';
                $this->loading = false;

                return;
            }

            // System Identity (name)
            $identResult = $ctrl->singleRead(
                $router->router_name,
                '/system/identity/print',
                '/system identity print',
                [],
                false
            );
            $this->systemIdentity = $identResult[0] ?? [];

            // System Health (temperature, voltage — available on some models)
            try {
                $healthResult = $ctrl->singleRead(
                    $router->router_name,
                    '/system/health/print',
                    '/system health print',
                    [],
                    false
                );
                $this->systemHealth = is_array($healthResult) ? $healthResult : [];
            } catch (\Exception $e) {
                $this->systemHealth = [];
            }

            // Interfaces
            $ifaceResult = $ctrl->singleRead(
                $router->router_name,
                '/interface/print',
                '/interface print without-paging terse',
                [],
                false
            );
            $this->interfaces = is_array($ifaceResult) ? $ifaceResult : [];

            // Active PPPoE sessions
            try {
                $sessResult = $ctrl->singleRead(
                    $router->router_name,
                    '/ppp/active/print',
                    '/ppp active print without-paging terse',
                    [],
                    false
                );
                $this->activeSessions = is_array($sessResult) ? $sessResult : [];
            } catch (\Exception $e) {
                $this->activeSessions = [];
            }

            // IP Addresses
            try {
                $ipResult = $ctrl->singleRead(
                    $router->router_name,
                    '/ip/address/print',
                    '/ip address print without-paging terse',
                    [],
                    false
                );
                $this->ipAddresses = is_array($ipResult) ? $ipResult : [];
            } catch (\Exception $e) {
                $this->ipAddresses = [];
            }

            // Recent Logs (last 20)
            try {
                $logResult = $ctrl->singleRead(
                    $router->router_name,
                    '/log/print',
                    '/log print without-paging',
                    [],
                    false
                );
                $logs = is_array($logResult) ? $logResult : [];
                $this->recentLogs = array_slice(array_reverse($logs), 0, 20);
            } catch (\Exception $e) {
                $this->recentLogs = [];
            }

        } catch (\Exception $e) {
            $this->error = 'Connection error: '.$e->getMessage();
        }

        $this->loading = false;
    }

    public function selectRouter(int $id): void
    {
        $this->routerId = $id;
        $router = RouterList::find($id);
        if ($router) {
            $this->routerName = $router->router_name;
        }
        $this->connected = false;
        $this->error = '';
        $this->loading = true;
        $this->loadDashboard();
    }

    public function render()
    {
        $routers = RouterList::where('action', 'connected')->get();

        // auto-load if router selected but not loaded yet
        if ($this->routerId && $this->loading && ! $this->connected && ! $this->error) {
            $this->loadDashboard();
        }

        // Count customers per router for stats
        $customerCount = $this->routerName
            ? PPPSecrets::where('router_name', $this->routerName)->where('status', '!=', 'removed')->count()
            : 0;

        $activeCount = $this->routerName
            ? PPPSecrets::where('router_name', $this->routerName)->where('status', 'active')->count()
            : 0;

        return view('livewire.router-dashboard', [
            'routers'       => $routers,
            'customerCount' => $customerCount,
            'activeCount'   => $activeCount,
        ])->layout('layouts.app');
    }
}
