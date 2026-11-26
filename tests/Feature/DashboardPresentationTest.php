<?php

namespace Tests\Feature;

use App\Http\Controllers\MikrotikController;
use App\Models\BillingInfo;
use App\Models\CollectionSummary;
use App\Models\CustomersInfo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardPresentationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 11, 26));
        $admin = User::factory()->create();
        Role::create(['name' => 'Super Admin']);
        $admin->assignRole('Super Admin');
        $this->actingAs($admin);
        $this->mock(MikrotikController::class)->shouldReceive('routerList')->andReturn([]);
    }

    public function test_empty_dashboard_uses_zero_values_without_sample_sales(): void
    {
        $this->get('/dashboard')->assertOk()
            ->assertSee('Monthly collections')
            ->assertSee('No collections yet')
            ->assertSee('No routers configured')
            ->assertViewHas('dashboardCharts', function ($charts) {
                return count($charts['collections']) === 12
                    && array_sum($charts['collections']) === 0.0
                    && array_sum($charts['customerValues']) === 0;
            });
    }

    public function test_customer_chart_counts_each_customer_once(): void
    {
        foreach (['active', 'active', 'pending', 'free', 'disable', 'inactive', 'deleted'] as $index => $status) {
            CustomersInfo::create(['customer_unique_id' => 'STATUS-'.$index, 'customer_name' => 'Customer '.$index, 'status' => $status]);
        }

        $this->get('/dashboard')->assertOk()
            ->assertViewHas('dashboardCharts', fn ($charts) => $charts['customerValues'] === [2, 1, 1, 1, 1, 1] && array_sum($charts['customerValues']) === 7);
    }

    public function test_monthly_collections_and_outstanding_graph_use_stored_amounts(): void
    {
        CustomersInfo::create(['customer_unique_id' => 'C-100', 'customer_name' => 'Amina', 'status' => 'active']);
        CollectionSummary::create(['customer_collection_unique_id' => 'C-100', 'collection_date' => '2026-02-10', 'collection_amount' => 750, 'invoice_no' => 100]);
        CollectionSummary::create(['customer_collection_unique_id' => 'C-100', 'collection_date' => '2025-02-10', 'collection_amount' => 500, 'invoice_no' => 101]);
        BillingInfo::create(['customer_bill_unique_id' => 'C-100', 'billing_type' => 'prepaid', 'monthly_rent' => 500, 'advance' => 50, 'due_amount' => -250]);

        $this->get('/dashboard')->assertOk()->assertSee('Amina')
            ->assertViewHas('dashboardCharts', fn ($charts) => $charts['collections'][1] === 750.0 && $charts['previousCollections'][1] === 500.0 && $charts['billingDue'][0] === 250.0)
            ->assertViewHas('billInformationData', fn ($summary) => $summary['due_amount'] === 250.0);
    }

    public function test_customer_payment_details_require_payment_history_access(): void
    {
        CustomersInfo::create(['customer_unique_id' => 'C-private', 'customer_name' => 'Private payer', 'status' => 'active']);
        CollectionSummary::create(['customer_collection_unique_id' => 'C-private', 'collection_date' => '2026-11-26', 'collection_amount' => 500, 'invoice_no' => 200]);
        $technician = User::factory()->create(['name' => 'Technician']);
        Role::create(['name' => 'Tech']);
        $technician->assignRole('Tech');

        $this->actingAs($technician)->get('/dashboard')->assertOk()
            ->assertSee('Payment history restricted')->assertDontSee('Private payer');
    }
}
