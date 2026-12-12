<?php

namespace App\Livewire;

use App\Http\Controllers\MikrotikController;
use App\Livewire\Mikrotik\Concerns\RequiresRouterSetupAccess;
use App\Models\BillingInfo;
use App\Models\CustomersInfo;
use App\Models\OfficialInfo;
use App\Models\PPPSecrets;
use App\Models\RouterList;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class MikrotikSync extends Component
{
    use RequiresRouterSetupAccess, WithPagination;

    #[Locked]
    public $RouterListId;

    public $router_name;

    public $ip_address;

    public $username;

    public $password;

    public $ssh_port;

    public $api_port;

    public function mount()
    {
        if (! hasAccess(['Super Admin'], ['mikrotik-setup'])) {
            abort(403, 'Unauthorized action.');
        }
    }

    public function render()
    {
        // Pagination of routers
        $routers = RouterList::paginate(10);
        $routers->map(function ($router) {
            $router->user_list_count = PPPSecrets::where('router_name', $router->router_name)->where('status', '!=', 'removed')->count();

            return $router;
        });

        return view('livewire.mikrotik-sync', ['routers' => $routers])->layout('layouts.app');
    }

    public function rules()
    {
        return [
            'router_name' => ['required', 'string', 'max:255', 'unique:router_lists,router_name,'.$this->RouterListId],
            'ip_address' => ['required', 'ip',
                function ($attribute, $value, $fail) {
                    $exists = RouterList::all()->filter(function ($router) use ($value) {
                        if ($this->RouterListId && $router->id == $this->RouterListId) {
                            return false;
                        }
                        
                        if ($router->ip_address !== $value) {
                            return false;
                        }

                        $sshMatch = ($router->ssh_port !== null && $this->ssh_port !== null && (int)$router->ssh_port === (int)$this->ssh_port);
                        $apiMatch = ($router->api_port !== null && $this->api_port !== null && (int)$router->api_port === (int)$this->api_port);

                        return $sshMatch || $apiMatch;
                    })->isNotEmpty();
                    if ($exists) {
                        $fail('This IP address is already used with the same SSH or API port.');

                        return;
                    }
                },
            ],
            'username' => 'required|string|max:255',
            'password' => 'required_if:RouterListId,null|string|max:255',
            'ssh_port' => 'nullable|required_without:api_port|integer|min:1|max:65535',
            'api_port' => 'nullable|required_without:ssh_port|integer|min:1|max:65535',
        ];
    }

    public function submit()
    {
        $this->validate($this->rules());

        // Data preparation for creating or updating a router
        $data = [
            'router_name' => $this->router_name,
            'ip_address' => $this->ip_address,
            'username' => $this->username,
            'ssh_port' => $this->ssh_port ?? null,
            'api_port' => $this->api_port ?? null,
        ];

        // Include password only if provided
        if (! empty($this->password)) {
            $data['password'] = $this->password;
        }

        RouterList::updateOrCreate(
            ['id' => $this->RouterListId],
            $data
        );

        $this->reset();
        flash()->success('Router added successfully!');
    }

    public function connect_toggle($routerId)
    {
        $router = RouterList::find($routerId);
        if ($router) {  // Check if router exists
            $router->action = $router->action === 'connected' ? 'disconnected' : 'connected';
            $router->save();
            flash()->success('Router '.$router->router_name.' is '.$router->action.' successfully!');
            // $this->dispatch('showToast', 'Router ' . $router->router_name . ' is ' . $router->action . ' successfully!', 'success');
            if ($router->action === 'connected') {
                $this->dataSync($routerId);
            }
        } else {
            flash()->error('Router not found!');
            // $this->dispatch('showToast', 'Router not found!', 'error');
        }
    }

    /**
     * Copy router secrets into the billing database. Not public: Livewire would let the browser
     * call it with made-up data.
     */
    protected function userSync($pppSecrets)
    {
        foreach ($pppSecrets as $routerName => $result) {
            if (! is_array($result)) {
                flash()->error("Invalid response for router {$routerName}");

                continue;
            }

            if (empty($result['status'])) {
                $msg = $result['message'] ?? 'Connection failed';
                flash()->error("Skipped synchronizing {$routerName}: {$msg}");

                continue;
            }

            $users = $result['data'] ?? null;
            if ($problem = $this->unusableSecretList($routerName, $users)) {
                \Log::warning("Mikrotik sync of {$routerName} refused: {$problem}");
                flash()->error("Skipped synchronizing {$routerName}: {$problem} Nothing was changed.");

                continue;
            }

            $createdCount = 0;
            $updatedCount = 0;
            $unchangedCount = 0;
            $stillOpen = [];

            DB::beginTransaction();
            try {
                // 1. Pre-load all existing secrets for this router
                $existingSecrets = PPPSecrets::with('customer')
                    ->where('router_name', $routerName)
                    ->get()
                    ->keyBy(fn ($item) => strtolower($item->username));
                $presentOnRouter = [];

                $disabledOnRouter = []; // For bulk status updates

                foreach ($users as $user) {
                    $username = $user['name'];
                    $rawPassword = $user['password'] ?? '';

                    $lowerUsername = strtolower($username);
                    $existingSecret = $existingSecrets->get($lowerUsername);

                    // --- REVERSIBLE ENCRYPTION LOGIC ---
                    // If no existing record: Encrypt new password
                    // If existing record:
                    //    - If the decrypted password matches the raw Mikrotik password, keep the raw original encrypted string
                    //      (to avoid updating the database since encrypting yields a new string each time).
                    //    - If the password changed on Mikrotik (or it wasn't encrypted/hashed yet), store the plaintext raw password
                    //      (the model attribute setter will automatically encrypt it).
                    $passwordToStore = $rawPassword;

                    if ($existingSecret) {
                        if (empty($rawPassword) && ! empty($existingSecret->password)) {
                            // Safety guard: If Mikrotik returns blank/empty password (e.g. RouterOS v7 masking or sensitive policy missing),
                            // preserve the existing valid password from database rather than wiping it out.
                            $passwordToStore = $existingSecret->getRawOriginal('password');
                        } elseif ($existingSecret->password === $rawPassword) {
                            // Password unchanged, keep the existing database (encrypted) value to avoid isDirty() triggering
                            $passwordToStore = $existingSecret->getRawOriginal('password');
                        } else {
                            // Password changed, store the new plaintext value (which model setter will encrypt)
                            $passwordToStore = $rawPassword;
                        }
                    } else {
                        // New user, store plaintext (which model setter will encrypt)
                        $passwordToStore = $rawPassword;
                    }


                    try {
                        $lastLoggedOut = null;
                        if (! empty($user['last-logged-out'])) {
                            $dt = Carbon::createFromFormat('M/d/Y H:i:s', $user['last-logged-out']);
                            if ($dt->year >= 2000) {
                                $lastLoggedOut = $dt->format('Y-m-d H:i:s');
                            }
                        }
                    } catch (\Exception $e) {
                        $lastLoggedOut = null;
                    }

                    $expiredProfile = siteUrlSettings('expired_profile_name') ?? 'Expired';
                    $profileFromMikrotik = $user['profile'] ?? '-';
                    $profileToStore = ($profileFromMikrotik === $expiredProfile && $existingSecret)
                        ? $existingSecret->profile
                        : $profileFromMikrotik;

                    // Normalize status from both API (disabled = true/false) and SSH (status = active/disable)
                    $status = 'active';
                    if (isset($user['status'])) {
                        $status = $user['status'];
                    } elseif (isset($user['disabled'])) {
                        $status = ($user['disabled'] === 'true' || $user['disabled'] === true) ? 'disable' : 'active';
                    }

                    // Suspension is decided by billing. A suspended customer usually stays enabled on the
                    // router (moved to the Expired profile), so router state must not reactivate anyone.
                    if ($existingSecret && $status === 'active') {
                        $onExpiredProfile = $profileFromMikrotik === $expiredProfile;
                        $suspended = in_array($existingSecret->customer?->status, ['disable', 'inactive', 'deleted'], true);

                        if ($suspended && ! $onExpiredProfile) {
                            $stillOpen[] = $username;
                        }
                        if ($suspended || ($onExpiredProfile && $existingSecret->status === 'disable')) {
                            $status = 'disable';
                        }
                    }

                    $secretData = [
                        'router_name' => $routerName,
                        'username' => $username,
                        'password' => $passwordToStore,
                        'service' => $user['service'] ?? '-',
                        'profile' => $profileToStore,
                        'caller_id' => $user['caller-id'] ?? '',
                        'comment' => $user['comment'] ?? '',
                        'ppp_remote_ip' => $user['ppp_remote_ip'] ?? '',
                        'bandwidth' => trim(($user['limit-bytes-in'] ?? '').'/'.($user['limit-bytes-out'] ?? ''), '/'),
                        'last_logged_out' => $lastLoggedOut,
                        'last_caller_id' => $user['last-caller-id'] ?? '',
                        'last_disconnect_reason' => $user['last-disconnect-reason'] ?? '',
                        'routes' => $user['routes'] ?? '',
                        'ipv6_routes' => $user['ipv6-routes'] ?? '',
                        'status' => $status,
                    ];

                    if ($existingSecret) {
                        $presentOnRouter[] = $existingSecret->id;

                        // Newly disabled on the router itself. If it was already disabled while the customer
                        // is active, a paid customer is waiting for the router update: leave the customer alone.
                        if ($status === 'disable' && $existingSecret->status !== 'disable') {
                            $disabledOnRouter[] = $existingSecret->id;
                        }

                        $existingSecret->fill($secretData);
                        if ($existingSecret->isDirty()) {
                            $existingSecret->save();
                            $updatedCount++;
                        } else {
                            $unchangedCount++;
                        }
                    } else {
                        $newSecret = PPPSecrets::create($secretData);
                        $createdCount++;
                        // Takes the next ID that no customer, deleted ones included, has ever had
                        CustomersInfo::createWithNextId(function (string $newId) use ($newSecret, $username) {
                            CustomersInfo::create([
                                'customer_unique_id' => $newId,
                                'ppp_user_id' => $newSecret->id,
                                'customer_name' => $username,
                                'status' => 'pending',
                                'connection_date' => Carbon::now(),
                            ]);
                            BillingInfo::create(['customer_bill_unique_id' => $newId, 'billing_type' => 'prepaid', 'auto_disable_date' => Carbon::now()]);
                            OfficialInfo::create(['customer_office_unique_id' => $newId, 'billing_type' => 'prepaid', 'connection_type' => 'fiber']);
                        });
                    }
                }

                // 2. Mark secrets that are no longer on the router. Static customers have a queue, not a secret.
                $existingSecrets->where('status', '!=', 'removed')->where('service', '!=', 'static')->pluck('id')->diff($presentOnRouter)->chunk(500)
                    ->each(fn ($ids) => PPPSecrets::whereIn('id', $ids)->update(['status' => 'removed']));

                // 3. Customers disabled on the router. Never the other way round, see above.
                foreach (array_chunk($disabledOnRouter, 500) as $ids) {
                    CustomersInfo::whereIn('ppp_user_id', $ids)->where('status', 'active')->update(['status' => 'disable']);
                }

                // 4. Cleanup
                PPPSecrets::where('router_name', $routerName)
                    ->where('status', 'removed')
                    ->where('service', '!=', 'static')
                    ->where('updated_at', '<', Carbon::now()->subDays(15))
                    ->delete();

                DB::commit();
                flash()->success("Router {$routerName} synchronized! Created: {$createdCount}, Updated: {$updatedCount}, Unchanged: {$unchangedCount}");
                if ($stillOpen) {
                    $names = implode(', ', array_slice($stillOpen, 0, 10)).(count($stillOpen) > 10 ? ', ...' : '');
                    \Log::warning("Mikrotik sync of {$routerName}: suspended in billing but still open on the router: {$names}");
                    flash()->warning(count($stillOpen)." suspended customer(s) still have normal access on {$routerName}: {$names}");
                }
            } catch (\Exception $e) {
                DB::rollBack();
                flash()->error('Error syncing router '.$routerName.': '.$e->getMessage());
            }
        }
    }

    /**
     * Why a secret list must not be applied, or null if it is usable. Applying a failed read would
     * mark every customer of the router as removed.
     */
    private function unusableSecretList(string $routerName, mixed $users): ?string
    {
        if (! is_array($users)) {
            return 'the router sent an unreadable answer.';
        }

        foreach ($users as $user) {
            if (! is_array($user) || ! is_string($user['name'] ?? null) || trim($user['name']) === '') {
                return 'the router sent an incomplete PPP secret list.';
            }
        }

        if ($users === [] && PPPSecrets::where('router_name', $routerName)->where('status', '!=', 'removed')->where('service', '!=', 'static')->exists()) {
            return 'the router returned no PPP secrets although billing has some for it.';
        }

        return null;
    }

    public function dataSync($id)
    {
        $routerList = RouterList::find($id);
        if ($routerList && $routerList->action === 'connected') {
            app(MikrotikController::class)->invalidateRouterCache($routerList->router_name);
            $pppSecrets = app(MikrotikController::class)->routerList(
                $routerList->router_name,
                '/ppp/secret/print',
                '/ppp secret print without-paging terse show-sensitive',
                [],
                false
            );

            // Fallback for RouterOS 6 if show-sensitive returned an error
            $firstResult = $pppSecrets[$routerList->router_name] ?? null;
            if (! is_array($firstResult) || (isset($firstResult['status']) && $firstResult['status'] === false)) {
                app(MikrotikController::class)->invalidateRouterCache($routerList->router_name);
                $pppSecrets = app(MikrotikController::class)->routerList(
                    $routerList->router_name,
                    '/ppp/secret/print',
                    '/ppp secret print without-paging terse'
                );
            }

            if (is_array($pppSecrets)) {
                $this->userSync($pppSecrets);
            } else {
                flash()->error($pppSecrets);
            }
        } else {
            flash()->error('Router is not connected or not found!');
        }
    }

    public function allSync()
    {
        $routers = RouterList::where('action', 'connected')->get();
        foreach ($routers as $r) {
            app(MikrotikController::class)->invalidateRouterCache($r->router_name);
        }

        $pppSecrets = app(MikrotikController::class)->routerList(
            null,
            '/ppp/secret/print',
            '/ppp secret print without-paging terse show-sensitive',
            [],
            false
        );

        // Fallback for any RouterOS 6 routers that failed with show-sensitive
        $failedRouters = [];
        foreach ($pppSecrets as $rName => $res) {
            if (! is_array($res) || (isset($res['status']) && $res['status'] === false)) {
                $failedRouters[] = $rName;
            }
        }

        if (! empty($failedRouters)) {
            foreach ($failedRouters as $rName) {
                app(MikrotikController::class)->invalidateRouterCache($rName);
                $retry = app(MikrotikController::class)->routerList(
                    $rName,
                    '/ppp/secret/print',
                    '/ppp secret print without-paging terse'
                );
                if (isset($retry[$rName])) {
                    $pppSecrets[$rName] = $retry[$rName];
                }
            }
        }

        if (is_array($pppSecrets)) {
            $this->userSync($pppSecrets);
        } else {
            flash()->error($pppSecrets);
        }
    }

    public function edit($id)
    {
        $router = RouterList::find($id);  // Use meaningful variable name

        if ($router) {
            $this->RouterListId = $id;
            $this->router_name = $router->router_name;
            $this->ip_address = $router->ip_address;
            $this->username = $router->username;
            $this->password = '';  // Reset password field
            $this->ssh_port = $router->ssh_port;
            $this->api_port = $router->api_port;
        }
    }

    public function delete($id)
    {
        $router = RouterList::find($id);  // Check if router exists
        try {
            if ($router) {
                $router->delete();
                flash()->success('Router deleted successfully!');
            } else {
                flash()->error('Router not found!');
            }
        } catch (\Exception $e) {
            flash()->error('Error deleting router: '.$e->getMessage());
        }
    }
}
