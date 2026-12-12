<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantThemePalettes;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TenantThemePaletteTest extends TestCase
{
    use DatabaseTransactions;

    public function test_tenant_without_configuration_uses_ocean(): void
    {
        $tenant = Tenant::create([
            'name' => 'Theme Default Tenant',
            'slug' => 'theme-default-'.str()->random(6),
        ]);

        $this->assertSame(TenantThemePalettes::DEFAULT, $tenant->fresh()->theme_palette);
        $this->assertSame(TenantThemePalettes::DEFAULT, TenantThemePalettes::normalize(null));
        $this->assertSame(TenantThemePalettes::DEFAULT, TenantThemePalettes::normalize('unknown'));
        $this->assertSame(['ocean', 'dark'], TenantThemePalettes::keys());
        $this->assertSame('dark', TenantThemePalettes::normalize('dark'));
        foreach (['violet', 'forest', 'sunset'] as $legacyPalette) {
            $this->assertSame('ocean', TenantThemePalettes::normalize($legacyPalette));
        }
    }

    public function test_admin_can_save_allowed_palette_for_own_tenant(): void
    {
        [$tenant, $user] = $this->tenantUser('admin-save', 'admin');
        $tenant->update(['theme_palette' => 'forest']);

        $this->withoutMiddleware();
        $this->actingAs($user)
            ->patch(route('client.mi-configuracion.appearance.update'), [
                'theme_palette' => 'dark',
            ])
            ->assertRedirect(route('client.mi-configuracion.index', ['tab' => 'apariencia']));

        $this->assertSame('dark', $tenant->fresh()->theme_palette);
    }

    public function test_client_admin_can_save_allowed_palette_for_own_tenant(): void
    {
        [$tenant, $user] = $this->tenantUser('client-admin-save', 'client-admin');
        $tenant->update(['theme_palette' => 'forest']);

        $this->withoutMiddleware();
        $this->actingAs($user)
            ->patch(route('client.mi-configuracion.appearance.update'), [
                'theme_palette' => 'dark',
            ])
            ->assertRedirect(route('client.mi-configuracion.index', ['tab' => 'apariencia']));

        $this->assertSame('dark', $tenant->fresh()->theme_palette);
    }

    public function test_invalid_palette_is_rejected(): void
    {
        [$tenant, $user] = $this->tenantUser('invalid', 'admin');

        $this->withoutMiddleware();
        $this->actingAs($user)
            ->from(route('client.mi-configuracion.index', ['tab' => 'apariencia']))
            ->patch(route('client.mi-configuracion.appearance.update'), [
                'theme_palette' => 'forest',
            ])
            ->assertRedirect(route('client.mi-configuracion.index', ['tab' => 'apariencia']))
            ->assertSessionHasErrors('theme_palette');

        $this->assertSame(TenantThemePalettes::DEFAULT, $tenant->fresh()->theme_palette);
    }

    public function test_non_admin_cannot_change_palette(): void
    {
        [$tenant, $user] = $this->tenantUser('assistant', 'asistente');
        $tenant->update(['theme_palette' => 'violet']);

        $this->withoutMiddleware();
        $this->actingAs($user)
            ->patch(route('client.mi-configuracion.appearance.update'), [
                'theme_palette' => 'ocean',
            ])
            ->assertForbidden();

        $this->assertSame('violet', $tenant->fresh()->theme_palette);
    }

    public function test_tenant_primary_contact_can_save_appearance_without_admin_role(): void
    {
        [$tenant, $user] = $this->tenantUser('primary-contact', 'asistente');
        $tenant->update(['email' => $user->email, 'theme_palette' => 'forest']);

        $this->withoutMiddleware();
        $this->actingAs($user)
            ->patch(route('client.mi-configuracion.appearance.update'), [
                'theme_palette' => 'dark',
            ])
            ->assertRedirect(route('client.mi-configuracion.index', ['tab' => 'apariencia']));

        $this->assertSame('dark', $tenant->fresh()->theme_palette);
    }

    public function test_tenant_creator_can_save_appearance_without_admin_role(): void
    {
        [$tenant, $user] = $this->tenantUser('creator', 'asistente');
        $tenant->update(['created_by' => $user->id, 'theme_palette' => 'violet']);

        $this->withoutMiddleware();
        $this->actingAs($user)
            ->patch(route('client.mi-configuracion.appearance.update'), [
                'theme_palette' => 'dark',
            ])
            ->assertRedirect(route('client.mi-configuracion.index', ['tab' => 'apariencia']));

        $this->assertSame('dark', $tenant->fresh()->theme_palette);
    }

    public function test_palette_change_is_isolated_between_tenants(): void
    {
        [$firstTenant, $firstUser] = $this->tenantUser('first', 'admin');
        [$secondTenant] = $this->tenantUser('second', 'admin');
        $firstTenant->update(['theme_palette' => 'forest']);
        $secondTenant->update(['theme_palette' => 'sunset']);

        $this->withoutMiddleware();
        $this->actingAs($firstUser)
            ->patch(route('client.mi-configuracion.appearance.update'), [
                'theme_palette' => 'dark',
            ])
            ->assertRedirect();

        $this->assertSame('dark', $firstTenant->fresh()->theme_palette);
        $this->assertSame('sunset', $secondTenant->fresh()->theme_palette);
    }

    public function test_admin_can_upload_tenant_logo_to_r2(): void
    {
        Storage::fake('r2');
        [$tenant, $user] = $this->tenantUser('logo', 'admin');
        $tenant->update(['theme_palette' => 'forest']);

        $this->withoutMiddleware();
        $this->actingAs($user)
            ->patch(route('client.mi-configuracion.appearance.update'), [
                'theme_palette' => 'ocean',
                'logo' => UploadedFile::fake()->image('logo.png', 128, 128),
            ])
            ->assertRedirect(route('client.mi-configuracion.index', ['tab' => 'apariencia']));

        $tenant->refresh();

        $this->assertSame('forest', $tenant->theme_palette);
        $this->assertNotNull($tenant->logo);
        $this->assertStringStartsWith('tenants/'.$tenant->id.'/branding/logo-', $tenant->logo);
        Storage::disk('r2')->assertExists($tenant->logo);
    }

    public function test_admin_can_remove_tenant_logo_from_r2(): void
    {
        Storage::fake('r2');
        [$tenant, $user] = $this->tenantUser('remove-logo', 'admin');

        Storage::disk('r2')->put('tenants/'.$tenant->id.'/branding/logo-old.png', 'old');
        $tenant->update(['logo' => 'tenants/'.$tenant->id.'/branding/logo-old.png']);

        $this->withoutMiddleware();
        $this->actingAs($user)
            ->patch(route('client.mi-configuracion.appearance.update'), [
                'remove_logo' => '1',
            ])
            ->assertRedirect(route('client.mi-configuracion.index', ['tab' => 'apariencia']));

        Storage::disk('r2')->assertMissing('tenants/'.$tenant->id.'/branding/logo-old.png');
        $this->assertNull($tenant->fresh()->logo);
    }

    public function test_header_switch_persists_both_modes_and_returns_to_the_current_page(): void
    {
        [$tenant, $user] = $this->tenantUser('header-switch', 'admin');
        [$otherTenant] = $this->tenantUser('header-other', 'admin');
        $returnUrl = route('client.customers.index');

        $this->withoutMiddleware();
        $this->actingAs($user);
        foreach (['dark', 'ocean'] as $palette) {
            $this->from($returnUrl)
                ->patch(route('client.mi-configuracion.appearance.switch'), ['theme_palette' => $palette])
                ->assertRedirect($returnUrl);

            $this->assertSame($palette, $tenant->fresh()->theme_palette);
            $this->assertSame('ocean', $otherTenant->fresh()->theme_palette);
        }
    }

    public function test_header_switch_rejects_unauthorized_users_and_retired_palettes(): void
    {
        [$tenant, $user] = $this->tenantUser('header-forbidden', 'asistente');
        [, $admin] = $this->tenantUser('header-invalid', 'admin');
        $url = route('client.mi-configuracion.appearance.switch');

        $this->withoutMiddleware();
        $this->actingAs($user)->patch($url, ['theme_palette' => 'dark'])->assertForbidden();
        $this->actingAs($admin)->patch($url, ['theme_palette' => 'forest'])->assertSessionHasErrors('theme_palette');

        $this->assertSame('ocean', $tenant->fresh()->theme_palette);
    }

    public function test_theme_can_be_saved_from_the_header_and_settings_without_a_redirect(): void
    {
        [$tenant, $user] = $this->tenantUser('theme-json', 'admin');
        $this->withoutMiddleware()->actingAs($user);

        $this->patchJson(route('client.mi-configuracion.appearance.switch'), ['theme_palette' => 'dark'])
            ->assertOk()
            ->assertExactJson(['palette' => 'dark']);
        $this->assertSame('dark', $tenant->fresh()->theme_palette);

        $this->patchJson(route('client.mi-configuracion.appearance.update'), ['theme_palette' => 'ocean'])
            ->assertOk()
            ->assertExactJson(['palette' => 'ocean']);
        $this->assertSame('ocean', $tenant->fresh()->theme_palette);
    }

    private function tenantUser(string $suffix, string $role): array
    {
        $tenant = Tenant::create([
            'name' => 'Theme Tenant '.$suffix,
            'slug' => 'theme-tenant-'.$suffix.'-'.str()->random(6),
        ]);

        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'is_active' => true,
        ]);

        Role::findOrCreate($role, 'web');
        $user->assignRole($role);

        return [$tenant, $user];
    }
}
