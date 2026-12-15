<?php

namespace Tests\Feature;

use App\Http\Middleware\CheckTenantSubscription;
use App\Http\Middleware\EnsureTenantHasActivePlan;
use App\Http\Middleware\EnsureValidWebAccessSession;
use App\Models\Customer;
use App\Models\PlannedVisit;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VisitPlannerTest extends TestCase
{
    use DatabaseTransactions;

    public function test_mobile_planner_shares_visits_with_web_and_enforces_tenant_access(): void
    {
        $this->withoutMiddleware([
            EnsureValidWebAccessSession::class,
            EnsureTenantHasActivePlan::class,
            CheckTenantSubscription::class,
            \App\Http\Middleware\EnsureValidMobileAccessSession::class,
            \App\Http\Middleware\EnsureApiTenantAccess::class,
        ]);

        Role::findOrCreate('client-admin', 'web');
        $tenant = Tenant::factory()->create();
        $other = Tenant::factory()->create();
        $admin = User::factory()->create(['tenant_id' => $tenant->id, 'is_active' => true])->assignRole('client-admin');
        $outsider = User::factory()->create(['tenant_id' => $other->id, 'is_active' => true])->assignRole('client-admin');
        $customer = Customer::create(['tenant_id' => $tenant->id, 'name' => 'Visita desde el móvil']);
        foreach ([$tenant, $other] as $clinic) {
            $clinic->visit_planner_enabled = true;
            $clinic->save();
        }

        $api = '/api/v1/visit-planner';
        $this->getJson($api)->assertUnauthorized();
        \Laravel\Sanctum\Sanctum::actingAs($admin);
        $this->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('user.tenant.can_use_visit_planner', true);
        $this->getJson("$api/customers/{$customer->id}/animals")->assertOk()->assertExactJson([]);
        $payload = ['customer_id' => $customer->id, 'visit_date' => '2040-05-16'];
        $first = $this->postJson($api, $payload)->assertCreated()->assertJsonPath('data.visit_time', null)->json('data.id');
        $second = $this->postJson($api, $payload)->assertCreated()->json('data.id');
        $this->patchJson("$api/$second/order", ['direction' => 'up'])->assertNoContent();
        $this->getJson("$api?vista=dia&fecha=2040-05-16")->assertOk()
            ->assertJsonPath('meta.start', '2040-05-16')->assertJsonPath('data.0.id', $second);
        $this->patchJson("$api/$first", array_replace($payload, ['visit_date' => '2040-05-17', 'visit_time' => '09:30']))
            ->assertOk()->assertJsonPath('data.visit_time', '09:30');
        $this->actingAs($admin, 'web')->get(route('client.visit-planner.index', ['fecha' => '2040-05-17']))
            ->assertOk()->assertSee('Visita desde el móvil')->assertSee('09:30');

        \Laravel\Sanctum\Sanctum::actingAs($outsider);
        $this->getJson("$api/$first")->assertNotFound();
        $this->patchJson("$api/$first/cancel")->assertNotFound();
        \Laravel\Sanctum\Sanctum::actingAs($admin);
        $this->patchJson("$api/$first/cancel")->assertNoContent();
        $this->getJson("$api/$first")->assertOk()->assertJsonMissing(['cancelled_at' => null]);

        $tenant->visit_planner_enabled = false;
        $tenant->save();
        $admin->unsetRelation('tenant');
        $this->getJson($api)->assertForbidden();
    }

    public function test_planner_permissions_and_daily_workflow(): void
    {
        $this->withoutMiddleware([
            EnsureValidWebAccessSession::class,
            EnsureTenantHasActivePlan::class,
            CheckTenantSubscription::class,
        ]);

        $tenant = Tenant::factory()->create();
        $otherTenant = Tenant::factory()->create();
        Role::findOrCreate('client-admin', 'web');
        Role::findOrCreate('customer', 'web');
        $admin = User::factory()->create(['tenant_id' => $tenant->id, 'is_active' => true])->assignRole('client-admin');
        $staff = User::factory()->create(['tenant_id' => $tenant->id, 'is_active' => true]);
        $portal = User::factory()->create(['tenant_id' => $tenant->id, 'is_active' => true])->assignRole('customer');
        $first = Customer::create(['tenant_id' => $tenant->id, 'name' => 'Propietario Uno']);
        $second = Customer::create(['tenant_id' => $tenant->id, 'name' => 'Propietario Dos']);
        $foreign = Customer::create(['tenant_id' => $otherTenant->id, 'name' => 'Propietario Externo']);

        $index = route('client.visit-planner.index');
        $toggle = route('client.mi-configuracion.menu-modules.update');
        $this->actingAs($staff)->patch($toggle, ['visit_planner_enabled' => '1'])->assertForbidden();
        $this->actingAs($admin)->get($index)->assertForbidden();
        $this->get(route('client.mi-configuracion.index', ['tab' => 'preferencias']))
            ->assertOk()->assertSee('name="visit_planner_enabled"', false);
        $this->patch($toggle, ['visit_planner_enabled' => '1'])->assertRedirect();
        $this->actingAs($portal)->get($index)->assertForbidden();
        $this->actingAs($admin)->get($index)->assertOk()->assertSee('Planificador de visitas');

        $this->get(route('client.visit-planner.create'))->assertOk()->assertSee('Escribe al menos 3 caracteres.');
        $this->getJson(route('client.api.buscar-clientes', ['q' => 'Propietario']))
            ->assertOk()->assertJsonFragment(['id' => $first->id])
            ->assertJsonMissing(['id' => $foreign->id]);

        $day = '2040-05-16';
        $store = route('client.visit-planner.store');
        $this->post($store, ['customer_id' => $first->id, 'visit_date' => $day, 'visit_time' => '09:30'])->assertRedirect();
        $this->post($store, ['customer_id' => $first->id, 'visit_date' => $day])->assertRedirect();
        $this->post($store, ['customer_id' => $second->id, 'visit_date' => $day])->assertRedirect();
        $this->post($store, ['customer_id' => $foreign->id, 'visit_date' => $day])->assertSessionHasErrors('customer_id');
        $this->get(route('client.visit-planner.customer-animals', $foreign))->assertNotFound();

        $this->get(route('client.visit-planner.index', ['fecha' => $day]))
            ->assertOk()->assertViewHas('view', 'semana');
        $this->get(route('client.visit-planner.index', ['vista' => 'mes', 'fecha' => $day]))
            ->assertOk()->assertViewHas('view', 'mes')->assertSee('Mayo 2040')
            ->assertSee('16/05/2040, 3 visitas');

        [$timed, $unscheduled, $moved] = PlannedVisit::where('tenant_id', $tenant->id)->orderBy('id')->get()->all();
        $this->get(route('client.visit-planner.edit', $timed))->assertOk()->assertSee($first->full_name);
        $this->patch(route('client.visit-planner.reorder', $timed), ['direction' => 'down'])->assertNotFound();
        $this->patch(route('client.visit-planner.reorder', $moved), ['direction' => 'up'])->assertRedirect();
        $this->assertSame(1, (int) $moved->fresh()->day_position);
        $this->assertSame(2, (int) $unscheduled->fresh()->day_position);
        $this->get(route('client.visit-planner.index', ['vista' => 'dia', 'fecha' => $day]))
            ->assertOk()->assertSeeInOrder(['09:30', 'Propietario Dos', 'Propietario Uno']);

        $taskPage = route('client.visit-planner.tasks', $moved);
        $this->post(route('client.visit-planner.tasks.store', $moved), ['title' => 'Revisión hecha'])->assertRedirect();
        $this->post(route('client.visit-planner.tasks.store', $moved), ['title' => 'Llevar documentos'])->assertRedirect();
        [$done, $pending] = $moved->tasks()->orderBy('id')->get()->all();
        $this->patch(route('client.visit-planner.tasks.update', [$unscheduled, $done]), ['completed' => '1'])->assertNotFound();
        $this->patch(route('client.visit-planner.tasks.update', [$moved, $done]), ['completed' => '1'])->assertRedirect();
        $this->get($taskPage)->assertOk()->assertSee('1 de 2 completadas');
        $this->post(route('client.visit-planner.tasks.reschedule', $moved), ['new_date' => '2040-05-17'])->assertRedirect();
        $this->assertSame($moved->id, $done->fresh()->planned_visit_id);
        $followUp = PlannedVisit::findOrFail($pending->fresh()->planned_visit_id);
        $this->assertNotSame($moved->id, $followUp->id);
        $this->assertSame('2040-05-17', $followUp->visit_date->toDateString());

        $this->patch(route('client.visit-planner.cancel', $followUp))->assertRedirect();
        $this->post(route('client.visit-planner.tasks.store', $followUp), ['title' => 'No permitida'])->assertNotFound();
        $this->patch($toggle, ['visit_planner_enabled' => '0'])->assertRedirect();
        $this->get($taskPage)->assertForbidden();
        $this->assertSame(4, PlannedVisit::where('tenant_id', $tenant->id)->count());
    }
}
