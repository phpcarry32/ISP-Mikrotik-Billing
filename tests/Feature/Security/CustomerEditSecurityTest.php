<?php

namespace Tests\Feature\Security;

use App\Livewire\EditCustomer;
use App\Models\PPPSecrets;
use App\Models\Reseller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Support\CreatesCustomers;
use Tests\TestCase;

class CustomerEditSecurityTest extends TestCase
{
    use CreatesCustomers, RefreshDatabase;

    private function staff(string ...$permissions): User
    {
        $user = User::factory()->create();
        foreach ($permissions as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }

        return $user;
    }

    private function reseller(string ...$permissions): Reseller
    {
        $user = $this->staff(...$permissions)->assignRole(Role::findOrCreate('Reseller', 'web'));

        return Reseller::create(['user_id' => $user->id, 'commission_percentage' => 10, 'balance' => 0, 'status' => 'active']);
    }

    private function edit($customer)
    {
        return Livewire::test(EditCustomer::class, ['customerId' => encrypt($customer->customer_unique_id)]);
    }

    private function router(bool $reachable = true): \Mockery\MockInterface
    {
        $router = $this->fakeRouter($reachable);
        $router->shouldReceive('singleRead')->andReturn([]);

        return $router;
    }

    public function test_only_listed_fields_can_be_written(): void
    {
        $this->router();
        $customer = $this->customer()->fresh();
        $victim = $this->customer();
        $this->actingAs($this->staff('edit-customer'));

        foreach ([
            ['ppp_user_id', $victim->ppp_user_id], ['customer_unique_id', 'X1'], ['reseller_id', 1], ['status', 'free'],
            ['photo_url', '../.env'], ['billing.due_amount', 0], ['billing.paid_amount', 999], ['pppUser.status', 'active'],
            ['official.reseller_id', 1], ['package.price', 0],
        ] as [$field, $value]) {
            $this->edit($customer)->call('updateCustomer', $field, $value)->assertForbidden();
        }
        $this->edit($customer)->call('checkboxUpdated', 'fields.pppUser.due_amount')->assertForbidden();
        $this->assertEquals($customer->getAttributes(), $customer->fresh()->getAttributes());
        $this->assertEquals(1000, $customer->fresh()->billing->due_amount);

        $this->edit($customer)
            ->call('updateCustomer', 'contact_person', 'New Contact')
            ->call('updateCustomer', 'official.note', 'New note')
            ->set('fields.pppUser.auto_disable', false)->call('checkboxUpdated', 'fields.pppUser.auto_disable');
        $fresh = $customer->fresh();
        $this->assertSame(['New Contact', 'New note', 0], [$fresh->contact_person, $fresh->official->note, (int) $fresh->billing->auto_disable]);
    }

    public function test_access_is_checked_on_every_action(): void
    {
        $this->router();
        $customer = $this->customer();

        $this->actingAs($this->staff('all-customer'));
        $this->edit($customer)->assertForbidden();

        $user = $this->staff('edit-customer');
        foreach ([['updateCustomer', 'contact_person', 'x'], ['checkboxUpdated', 'fields.pppUser.auto_disable'], ['savePhoto'], ['deletePhoto'], ['deletePPPUser'], ['savePPPUser']] as $call) {
            $user->givePermissionTo('edit-customer');
            $this->actingAs($user->fresh());
            $page = $this->edit($customer)->assertOk();
            $user->revokePermissionTo('edit-customer');
            $this->actingAs($user->fresh());
            $page->call(...$call)->assertForbidden();
        }
    }

    public function test_a_reseller_cannot_open_or_retarget_another_customer(): void
    {
        $this->router();
        $reseller = $this->reseller('edit-customer');
        $own = $this->customer(['reseller_id' => $reseller->id]);
        $own->pppUser->update(['password' => 'ppp-Pa55']);
        $other = $this->customer();
        $this->actingAs($reseller->user);

        $this->edit($other)->assertForbidden();
        $this->edit($own)->assertOk()->assertDontSee('ppp-Pa55')
            ->call('updateCustomer', 'pppUser.password', 'x')->assertForbidden();
        $this->edit($own)->call('updateCustomer', 'contact_person', 'Mine');
        $this->assertSame('Mine', $own->fresh()->contact_person);

        $this->expectException(CannotUpdateLockedPropertyException::class);
        $this->edit($own)->set('customerId', encrypt($other->customer_unique_id));
    }

    public function test_a_photo_path_cannot_delete_another_file(): void
    {
        $this->router();
        $this->actingAs($this->staff('edit-customer'));
        $name = 'security-test-'.uniqid().'.txt';
        $photo = 'customer-images/security-test-'.uniqid().'.jpg';
        $madeFolder = ! is_dir(public_path('customer-images')) && mkdir(public_path('customer-images'));
        file_put_contents(public_path($name), 'keep');
        file_put_contents(public_path($photo), 'photo');

        try {
            $this->edit($this->customer(['photo_url' => 'customer-images/../'.$name]))->call('deletePhoto');
            $this->assertFileExists(public_path($name));

            $this->edit($customer = $this->customer(['photo_url' => $photo]))->call('deletePhoto');
            $this->assertFileDoesNotExist(public_path($photo));
            $this->assertNull($customer->fresh()->photo_url);
        } finally {
            @unlink(public_path($name));
            @unlink(public_path($photo));
            if ($madeFolder) {
                @rmdir(public_path('customer-images'));
            }
        }
    }

    public function test_a_router_failure_changes_nothing(): void
    {
        $customer = $this->customer();
        $this->actingAs($this->staff('edit-customer'));

        $this->router(reachable: false);
        foreach ([['updateCustomer', 'official.status', 'disable'], ['updateCustomer', 'pppUser.password', 'changed'], ['deletePPPUser']] as $call) {
            $this->edit($customer)->call(...$call);
        }
        $fresh = $customer->fresh();
        $this->assertSame(['active', 'active', 'secret'], [$fresh->status, $fresh->pppUser->status, $fresh->pppUser->password]);

        $this->router();
        $this->edit($customer)->call('updateCustomer', 'official.status', 'disable')->call('updateCustomer', 'pppUser.password', 'changed');
        $fresh = $customer->fresh();
        $this->assertSame(['disable', 'disable', 'changed'], [$fresh->status, $fresh->pppUser->status, $fresh->pppUser->password]);

        $this->edit($customer)->call('deletePPPUser');
        $this->assertNull(PPPSecrets::find($customer->ppp_user_id));
        $this->assertSame('inactive', $customer->fresh()->status);
    }

    public function test_a_new_secret_is_quoted(): void
    {
        $customer = $this->customer(['ppp_user_id' => null, 'status' => 'inactive']);
        $sent = [];
        $router = $this->router();
        $router->shouldReceive('singleWrite')->andReturnUsing(function ($name, $command) use (&$sent) {
            $sent[] = $command;

            return 'OK';
        });
        $this->actingAs($this->staff('edit-customer'));

        $this->edit($customer)
            ->set('router_name', 'lab')->set('service', 'pppoe')->set('profile', '10M')
            ->set('username', 'new1')->set('password', 'p"; /system reboot')->set('comment', '$(x)')
            ->call('savePPPUser')->assertHasNoErrors();

        $this->assertStringContainsString('password="p\"; /system reboot"', $sent[0]);
        $this->assertStringContainsString('comment="\$(x)"', $sent[0]);
        $this->assertSame('new1', $customer->fresh()->pppUser->username);
    }

    public function test_a_failed_router_add_leaves_no_ppp_user(): void
    {
        $customer = $this->customer(['ppp_user_id' => null, 'status' => 'inactive']);
        $this->router()->shouldReceive('singleWrite')->once()->andThrow(new \Exception('router unreachable'));
        $this->actingAs($this->staff('edit-customer'));

        $this->edit($customer)
            ->set('router_name', 'lab')->set('service', 'pppoe')->set('profile', '10M')->set('username', 'new1')->set('password', 'pass')
            ->call('savePPPUser')->assertHasNoErrors();

        $this->assertFalse(PPPSecrets::where('username', 'new1')->exists());
        $this->assertSame('inactive', $customer->fresh()->status);
    }

    public function test_customer_text_is_escaped_on_the_edit_page(): void
    {
        $this->router();
        $customer = $this->customer(['customer_name' => '<img src=x onerror=alert(1)>', 'contact_person' => "';alert(2);'"]);
        $this->actingAs($this->staff('edit-customer'));

        $html = $this->edit($customer)->html();
        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringNotContainsString("'&#039;;alert(2);", $html);
    }

    public function test_a_remote_ip_is_sent_under_the_router_property_name(): void
    {
        $customer = $this->customer();
        $this->router()->shouldReceive('singleWrite')->once()
            ->withArgs(fn ($name, $command) => $name === 'lab' && str_contains($command, 'name="user1"') && str_contains($command, 'remote-address="10.0.0.9"'))->andReturn('OK');
        $this->actingAs($this->staff('edit-customer'));

        $this->edit($customer)->call('updateCustomer', 'pppUser.ppp_remote_ip', '10.0.0.9');

        $this->assertSame('10.0.0.9', $customer->fresh()->pppUser->ppp_remote_ip);
    }
}
