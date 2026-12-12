<?php

namespace App\Livewire\Mikrotik;

use App\Http\Controllers\MikrotikController;
use App\Livewire\Mikrotik\Concerns\RequiresRouterSetupAccess;
use App\Models\RouterList;
use Livewire\Component;

class FirewallSetup extends Component
{
    use RequiresRouterSetupAccess;

    public string $selectedRouter = '';

    public string $activeTab = 'filter';

    // Filter rule form
    public string $f_chain = 'forward';

    public string $f_action = 'accept';

    public string $f_protocol = '';

    public string $f_src = '';

    public string $f_dst = '';

    public string $f_comment = '';

    public ?string $editFilterId = null;

    // NAT rule form
    public string $n_chain = 'srcnat';

    public string $n_action = 'masquerade';

    public string $n_out_interface = '';

    public string $n_src_address = '';

    public string $n_comment = '';

    public ?string $editNatId = null;

    // Address List form
    public string $al_list = '';

    public string $al_address = '';

    public string $al_comment = '';

    public ?string $editListId = null;

    // Data
    public array $filterRules = [];

    public array $natRules = [];

    public array $mangleRules = [];

    public array $addressLists = [];

    public array $interfaces = [];

    public function mount(): void
    {
        if (! hasAccess(['Super Admin'], ['mikrotik-setup'])) {
            abort(403);
        }
        $first = RouterList::where('action', 'connected')->first();
        if ($first) {
            $this->selectedRouter = $first->router_name;
            $this->loadData();
        }
    }

    public function updatedSelectedRouter(): void
    {
        $this->resetData();
        if ($this->selectedRouter) {
            $this->loadData();
        }
    }

    public function loadData(): void
    {
        if (! $this->selectedRouter) {
            return;
        }
        $ctrl = app(MikrotikController::class);
        try {
            $this->filterRules = $ctrl->getFirewallFilter($this->selectedRouter);
            $this->natRules = $ctrl->getFirewallNat($this->selectedRouter);
            $this->mangleRules = $ctrl->getFirewallMangle($this->selectedRouter);
            $this->addressLists = $ctrl->getAddressLists($this->selectedRouter);
            $this->interfaces = collect($ctrl->getInterfaces($this->selectedRouter))->pluck('name')->filter()->values()->toArray();

        } catch (\Exception $e) {
            flash()->error('Load error: '.$e->getMessage());
        }
    }

    /**
     * Reference to the rule shown on row $index, for use in a router command. Rows move when someone
     * else edits the firewall, so read the list again and refuse if the rule is not the one shown.
     */
    private function ruleRef(string $type, int $index): string
    {
        [$shown, $read] = match ($type) {
            'filter' => [$this->filterRules, 'getFirewallFilter'],
            'nat' => [$this->natRules, 'getFirewallNat'],
            'mangle' => [$this->mangleRules, 'getFirewallMangle'],
            'address-list' => [$this->addressLists, 'getAddressLists'],
            default => throw new \InvalidArgumentException('Unknown firewall list.'),
        };

        $ctrl = app(MikrotikController::class);
        $ctrl->invalidateRouterCache($this->selectedRouter);
        $fresh = $ctrl->{$read}($this->selectedRouter);

        $expected = $shown[$index] ?? null;
        $id = is_array($expected) ? ($expected['.id'] ?? null) : null;
        $current = $id !== null ? collect($fresh)->first(fn ($rule) => is_array($rule) && ($rule['.id'] ?? null) === $id) : ($fresh[$index] ?? null);

        if ($expected === null || $current === null || $this->ruleContent($expected) !== $this->ruleContent($current)) {
            throw new \RuntimeException(__('This list changed on the router since it was loaded. Nothing was changed. Press Refresh and try again.'));
        }

        return (string) ($id ?? $expected['id'] ?? $index);
    }

    /** What identifies a rule, without the traffic counters. */
    private function ruleContent(mixed $rule): array
    {
        $content = array_map('strval', array_diff_key((array) $rule, array_flip(['bytes', 'packets', 'creation-time', 'timeout'])));
        ksort($content);

        return $content;
    }

    /** The router id of a shown entry; without API access there is only its position ("id"). */
    private function shownId(array $rule): ?string
    {
        $id = $rule['.id'] ?? $rule['id'] ?? null;

        return $id === null ? null : (string) $id;
    }

    /** Same check as ruleRef(), for the entry being edited. Null when adding a new one. */
    private function editRef(string $type, array $shown, ?string $editId): ?string
    {
        if ($editId === null) {
            return null;
        }

        $index = collect($shown)->search(fn ($rule, $i) => ((is_array($rule) ? $this->shownId($rule) : null) ?? (string) $i) === $editId);

        return $this->ruleRef($type, $index === false ? -1 : $index);
    }

    public function editFilter(array $rule): void
    {
        $this->editFilterId = $this->shownId($rule);
        $this->f_chain = $rule['chain'] ?? 'forward';
        $this->f_action = $rule['action'] ?? 'accept';
        $this->f_protocol = $rule['protocol'] ?? '';
        $this->f_src = $rule['src-address'] ?? '';
        $this->f_dst = $rule['dst-address'] ?? '';
        $this->f_comment = $rule['comment'] ?? '';
    }

    public function addFilterRule(): void
    {
        $this->validate(['f_chain' => 'required|string', 'f_action' => 'required|string']);
        try {
            app(MikrotikController::class)->addFirewallFilter($this->selectedRouter, [
                'chain' => $this->f_chain, 'action' => $this->f_action,
                'protocol' => $this->f_protocol, 'src_address' => $this->f_src,
                'dst_address' => $this->f_dst, 'comment' => $this->f_comment,
            ], $this->editRef('filter', $this->filterRules, $this->editFilterId));
            flash()->success($this->editFilterId ? 'Filter rule updated!' : 'Filter rule added!');
            $this->reset(['f_src', 'f_dst', 'f_protocol', 'f_comment', 'editFilterId']);
            $this->filterRules = app(MikrotikController::class)->getFirewallFilter($this->selectedRouter);

        } catch (\Exception $e) {
            flash()->error($e->getMessage());
        }
    }

    public function toggleFilter(int $index, bool $enable): void
    {
        try {
            app(MikrotikController::class)->toggleFirewallFilter($this->selectedRouter, $this->ruleRef('filter', $index), $enable);
            $this->filterRules = app(MikrotikController::class)->getFirewallFilter($this->selectedRouter);

        } catch (\Exception $e) {
            flash()->error($e->getMessage());
        }
    }

    public function removeFilter(int $index): void
    {
        try {
            app(MikrotikController::class)->removeFirewallFilter($this->selectedRouter, $this->ruleRef('filter', $index));
            flash()->success('Filter rule removed.');
            $this->filterRules = app(MikrotikController::class)->getFirewallFilter($this->selectedRouter);

        } catch (\Exception $e) {
            flash()->error($e->getMessage());
        }
    }

    public function editNat(array $rule): void
    {
        $this->editNatId = $this->shownId($rule);
        $this->n_chain = $rule['chain'] ?? 'srcnat';
        $this->n_action = $rule['action'] ?? 'masquerade';
        $this->n_out_interface = $rule['out-interface'] ?? '';
        $this->n_src_address = $rule['src-address'] ?? '';
        $this->n_comment = $rule['comment'] ?? '';
    }

    public function addNatRule(): void
    {
        $this->validate(['n_chain' => 'required|string', 'n_action' => 'required|string']);
        try {
            app(MikrotikController::class)->addFirewallNat($this->selectedRouter, [
                'chain' => $this->n_chain, 'action' => $this->n_action,
                'out_interface' => $this->n_out_interface, 'src_address' => $this->n_src_address,
                'comment' => $this->n_comment,
            ], $this->editRef('nat', $this->natRules, $this->editNatId));
            flash()->success($this->editNatId ? 'NAT rule updated!' : 'NAT rule added!');
            $this->reset(['n_out_interface', 'n_src_address', 'n_comment', 'editNatId']);
            $this->natRules = app(MikrotikController::class)->getFirewallNat($this->selectedRouter);

        } catch (\Exception $e) {
            flash()->error($e->getMessage());
        }
    }

    public function quickMasquerade(): void
    {
        $this->n_chain = 'srcnat';
        $this->n_action = 'masquerade';
        $this->n_comment = 'Auto-masquerade';
        $this->addNatRule();
    }

    public function toggleNat(int $index, bool $enable): void
    {
        try {
            app(MikrotikController::class)->toggleFirewallNat($this->selectedRouter, $this->ruleRef('nat', $index), $enable);
            $this->natRules = app(MikrotikController::class)->getFirewallNat($this->selectedRouter);

        } catch (\Exception $e) {
            flash()->error($e->getMessage());
        }
    }

    public function removeNat(int $index): void
    {
        try {
            app(MikrotikController::class)->removeFirewallNat($this->selectedRouter, $this->ruleRef('nat', $index));
            flash()->success('NAT rule removed.');
            $this->natRules = app(MikrotikController::class)->getFirewallNat($this->selectedRouter);

        } catch (\Exception $e) {
            flash()->error($e->getMessage());
        }
    }

    public function toggleMangle(int $index, bool $enable): void
    {
        try {
            app(MikrotikController::class)->toggleFirewallMangle($this->selectedRouter, $this->ruleRef('mangle', $index), $enable);
            $this->mangleRules = app(MikrotikController::class)->getFirewallMangle($this->selectedRouter);

        } catch (\Exception $e) {
            flash()->error($e->getMessage());
        }
    }

    public function removeMangle(int $index): void
    {
        try {
            app(MikrotikController::class)->removeFirewallMangle($this->selectedRouter, $this->ruleRef('mangle', $index));
            flash()->success('Mangle rule removed.');
            $this->mangleRules = app(MikrotikController::class)->getFirewallMangle($this->selectedRouter);

        } catch (\Exception $e) {
            flash()->error($e->getMessage());
        }
    }

    public function editAddressList(array $list): void
    {
        $this->editListId = $this->shownId($list);
        $this->al_list = $list['list'] ?? '';
        $this->al_address = $list['address'] ?? '';
        $this->al_comment = $list['comment'] ?? '';
    }

    public function addToAddressList(): void
    {
        $this->al_address = trim($this->al_address);
        $this->validate([
            'al_list' => 'required|string|max:100',
            'al_address' => ['required', 'string', 'max:253', function ($attribute, $value, $fail) {
                if (! $this->isAddress($value)) {
                    $fail(__('Enter an IP address, subnet, range or host name.'));
                }
            }],
            'al_comment' => 'nullable|string|max:255',
        ]);
        try {
            app(MikrotikController::class)->addAddressList($this->selectedRouter, $this->al_list, $this->al_address, $this->al_comment ?: null, $this->editRef('address-list', $this->addressLists, $this->editListId));
            flash()->success($this->editListId ? 'Address list updated!' : 'Added to address list!');
            $this->reset(['al_address', 'al_comment', 'editListId']);
            $this->addressLists = app(MikrotikController::class)->getAddressLists($this->selectedRouter);

        } catch (\Exception $e) {
            flash()->error($e->getMessage());
        }
    }

    /** The forms an address list accepts: IPv4, subnet, range (1.2.3.4-1.2.3.9) or host name. */
    private function isAddress(string $value): bool
    {
        $isIp = fn (string $ip): bool => filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false;

        if (preg_match('/^([\d.]+)\/(\d{1,2})$/', $value, $m)) {
            return $isIp($m[1]) && (int) $m[2] <= 32;
        }
        if (preg_match('/^([\d.]+)-([\d.]+)$/', $value, $m)) {
            return $isIp($m[1]) && $isIp($m[2]) && ip2long($m[1]) <= ip2long($m[2]);
        }

        // Only digits and dots is a mistyped IP, not a host name.
        return $isIp($value) || (! preg_match('/^[\d.]+$/', $value) && filter_var($value, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false);
    }

    private function shownRules(string $type): array
    {
        return match ($type) {
            'filter' => $this->filterRules,
            'nat' => $this->natRules,
            default => [],
        };
    }

    public function moveUp(string $type, int $index): void
    {
        if ($index <= 0 || $index >= count($this->shownRules($type))) {
            return;
        }
        try {
            $id = $this->ruleRef($type, $index);
            $prevId = $this->ruleRef($type, $index - 1);
            app(MikrotikController::class)->moveItem($this->selectedRouter, '/ip firewall '.$type, $id, $prevId);
            $this->loadData();
        } catch (\Exception $e) {
            flash()->error($e->getMessage());
        }
    }

    public function moveDown(string $type, int $index): void
    {
        $last = count($this->shownRules($type)) - 1;
        if ($index < 0 || $index >= $last) {
            return;
        }
        try {
            $id = $this->ruleRef($type, $index);
            $nextNextId = $index + 2 <= $last ? $this->ruleRef($type, $index + 2) : null;
            app(MikrotikController::class)->moveItem($this->selectedRouter, '/ip firewall '.$type, $id, $nextNextId);
            $this->loadData();
        } catch (\Exception $e) {
            flash()->error($e->getMessage());
        }
    }

    public function removeFromAddressList(string $list, string $address): void
    {
        try {
            if (! $this->isAddress($address)) {
                throw new \InvalidArgumentException(__('Enter an IP address, subnet, range or host name.'));
            }
            app(MikrotikController::class)->removeAddressList($this->selectedRouter, $list, $address);
            flash()->success('Removed from address list.');
            $this->addressLists = app(MikrotikController::class)->getAddressLists($this->selectedRouter);

        } catch (\Exception $e) {
            flash()->error($e->getMessage());
        }
    }

    private function resetData(): void
    {
        $this->filterRules = $this->natRules = $this->mangleRules = $this->addressLists = $this->interfaces = [];
    }

    public function render()
    {
        $routers = RouterList::where('action', 'connected')->orderBy('router_name')->get();

        return view('livewire.mikrotik.firewall-setup', compact('routers'))->layout('layouts.app');
    }
}
