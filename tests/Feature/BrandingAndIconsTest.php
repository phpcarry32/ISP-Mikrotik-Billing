<?php

namespace Tests\Feature;

use App\Models\MainSiteData;
use App\Models\User;
use App\Support\SiteBranding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BrandingAndIconsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_browse_the_icons_page(): void
    {
        $user = User::factory()->create();
        Role::create(['name' => 'Super Admin']);
        $user->assignRole('Super Admin');

        $this->actingAs($user)->get('/admin/icons')
            ->assertOk()
            ->assertSee('Search icons')
            ->assertSee('router-fill')
            ->assertSee('site-icon.svg');
    }

    public function test_guest_cannot_browse_admin_icons(): void
    {
        $this->get('/admin/icons')->assertRedirect();
        $this->assertGuest();
    }

    public function test_reseller_cannot_browse_admin_icons(): void
    {
        $user = User::factory()->create();
        Role::create(['name' => 'Reseller']);
        $user->assignRole('Reseller');
        $this->actingAs($user)->get('/admin/icons')->assertForbidden();
    }

    public function test_missing_brand_files_fall_back_to_the_site_icon(): void
    {
        MainSiteData::setValue('site_logo', 'missing-logo.png');
        MainSiteData::setValue('site_favicon', 'missing-favicon.ico');
        $this->assertNull(SiteBranding::resolve('site_logo'));
        $this->assertSame(asset('images/site-icon.svg'), SiteBranding::asset('site_favicon'));
    }

    public function test_uploaded_icon_is_used_when_favicon_is_missing(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('branding/icon.png', 'test-image');
        MainSiteData::setValue('site_icon', ['branding/icon.png']);
        MainSiteData::setValue('site_favicon', 'missing.ico');

        $this->assertSame(asset('storage/branding/icon.png'), SiteBranding::asset('site_favicon'));
    }

    public function test_custom_logo_and_favicon_are_preserved(): void
    {
        MainSiteData::setValue('site_logo', 'https://example.com/logo.svg');
        MainSiteData::setValue('site_favicon', 'https://example.com/favicon.png');
        $this->assertSame('https://example.com/logo.svg', SiteBranding::resolve('site_logo'));
        $this->assertSame('https://example.com/favicon.png', SiteBranding::asset('site_favicon'));
    }
}
