<?php

namespace App\Http\Controllers;

use App\Models\CustomersInfo;
use App\Models\RouterList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NetworkDiagnosticController extends Controller
{
    protected MikrotikController $mikrotik;

    public function __construct(MikrotikController $mikrotik)
    {
        $this->mikrotik = $mikrotik;
    }

    /**
     * A reseller may act on own customers only; staff need customer edit (the buttons are on that
     * page) or router access. Someone else's customer is reported as not found.
     */
    protected function permittedCustomer(string $uniqueId): ?CustomersInfo
    {
        if (! $this->isReseller()) {
            $this->authorizeStaff(['mikrotik-setup', 'mikrotik-connection', 'edit-customer']);
        }

        return CustomersInfo::with('pppUser')->visibleTo(auth()->user())->where('customer_unique_id', $uniqueId)->first();
    }

    protected function isReseller(): bool
    {
        $user = auth()->user();

        return $user?->reseller || $user?->hasRole('Reseller');
    }

    /** Answers in JSON, because the page reads the response as JSON. */
    protected function authorizeStaff(array $permissions): void
    {
        if ($this->isReseller() || ! hasAccess(['Super Admin'], $permissions)) {
            abort(response()->json([
                'status' => false,
                'message' => 'এই কাজটি করার অনুমতি আপনার নেই।',
            ], 403));
        }
    }

    /**
     * Kick/Reset active PPPoE connection for a customer.
     */
    public function kickSession(Request $request): JsonResponse
    {
        $request->validate([
            'customer_unique_id' => 'required|string',
        ]);

        $customer = $this->permittedCustomer($request->customer_unique_id);

        if (! $customer || ! $customer->pppUser) {
            return response()->json([
                'status' => false,
                'message' => 'কাস্টমার অথবা পিপিপি ইউজার পাওয়া যায়নি।',
            ], 404);
        }

        $routerName = $customer->pppUser->router_name;
        $username = $customer->pppUser->username;

        if (empty($routerName) || empty($username)) {
            return response()->json([
                'status' => false,
                'message' => 'কাস্টমারের রাউটার বা ইউজারনেম কনফিগার করা নেই।',
            ], 422);
        }

        $res = $this->mikrotik->kickPppActiveSession($routerName, $username);

        return response()->json($res);
    }

    /**
     * Ping customer router / IP directly from assigned Mikrotik router.
     */
    public function pingCustomer(Request $request): JsonResponse
    {
        $request->validate([
            'customer_unique_id' => 'required|string',
        ]);

        $customer = $this->permittedCustomer($request->customer_unique_id);

        if (! $customer || ! $customer->pppUser) {
            return response()->json([
                'status' => false,
                'message' => 'কাস্টমার অথবা পিপিপি ইউজার পাওয়া যায়নি।',
            ], 404);
        }

        $routerName = $customer->pppUser->router_name;
        $ip = $customer->pppUser->ppp_remote_ip;

        if (empty($ip)) {
            return response()->json([
                'status' => false,
                'message' => 'কাস্টমারের কোনো রিমোট আইপি (Remote IP) পাওয়া যায়নি। কাস্টমার অনলাইনে আছে কিনা চেক করুন।',
            ], 422);
        }

        $res = $this->mikrotik->pingFromRouter($routerName, $ip, 4);

        return response()->json($res);
    }

    /**
     * Get live router health & system resource stats.
     */
    public function routerHealth(Request $request): JsonResponse
    {
        $this->authorizeStaff(['mikrotik-setup']);

        $routerName = $request->query('router_name');
        if ($routerName !== null && ! is_string($routerName)) {
            $routerName = null;
        }
        if (! $routerName) {
            $first = RouterList::where('action', 'connected')->first();
            $routerName = $first?->router_name;
        }

        if (! $routerName) {
            return response()->json([
                'status' => false,
                'message' => 'কোনো সক্রিয় মাইক্রোটিক রাউটার পাওয়া যায়নি।',
            ], 404);
        }

        try {
            $resources = $this->mikrotik->singleRead(
                $routerName,
                '/system/resource/print',
                '/system resource print without-paging'
            );

            return response()->json([
                'status' => true,
                'router_name' => $routerName,
                'resources' => is_array($resources) && isset($resources[0]) ? $resources[0] : $resources,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => 'রাউটার রিসোর্স ডাটা আনতে সমস্যা হয়েছে: ' . $e->getMessage(),
            ], 500);
        }

    }
}
