<?php

namespace Tests\Feature;

use App\Http\Controllers\Client\CustomerController;
use App\Models\Animal;
use App\Models\AnimalType;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class CustomerIndexSortTest extends TestCase
{
    use DatabaseTransactions;

    public function test_live_search_returns_only_the_filtered_list_and_keeps_pagination_filters(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->create(['tenant_id' => $tenant->id]);
        foreach (range(1, 16) as $number) {
            Customer::create(['tenant_id' => $tenant->id, 'name' => 'Coincidencia '.$number]);
        }
        Customer::create(['tenant_id' => $tenant->id, 'name' => 'Cliente distinto']);

        view()->share('errors', new ViewErrorBag);

        $this->withoutMiddleware()
            ->actingAs($user)
            ->get(route('client.customers.index', [
                'q' => 'Coin',
                'per_page' => 15,
                'sort' => 'animals_count',
                'direction' => 'desc',
            ]), ['X-Live-Table-Search' => '1'])
            ->assertOk()
            ->assertSee('data-live-search-results', false)
            ->assertSee('Coincidencia')
            ->assertDontSee('Cliente distinto')
            ->assertDontSee('<html', false)
            ->assertSee('de 16 resultados')
            ->assertSee('q=Coin')
            ->assertSee('sort=animals_count')
            ->assertSee('page=2');
    }

    public function test_customer_list_sorts_by_animal_count_in_both_billing_modes(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->create(['tenant_id' => $tenant->id]);
        $this->actingAs($user);

        $type = AnimalType::create(['tenant_id' => $tenant->id, 'name' => 'Caballo', 'slug' => 'caballo']);
        $withoutHorses = Customer::create(['tenant_id' => $tenant->id, 'name' => 'Cliente sin caballos']);
        $withHorse = Customer::create(['tenant_id' => $tenant->id, 'name' => 'Cliente con caballo']);
        Animal::create([
            'tenant_id' => $tenant->id,
            'customer_id' => $withHorse->id,
            'animal_type_id' => $type->id,
            'name' => 'Caballo de prueba',
        ]);

        foreach ([Tenant::BILLING_MODE_MONTHLY_CUTOFF, Tenant::BILLING_MODE_NOTE_BASED] as $mode) {
            $tenant->update(['billing_mode' => $mode]);
            $user->setRelation('tenant', $tenant);

            foreach (['desc' => [$withHorse->id, $withoutHorses->id], 'asc' => [$withoutHorses->id, $withHorse->id]] as $direction => $expected) {
                $request = Request::create('/client/customers', 'GET', [
                    'sort' => 'animals_count',
                    'direction' => $direction,
                ]);
                $rows = app(CustomerController::class)->index($request)->getData()['customers']->getCollection();

                $this->assertSame($expected, $rows->modelKeys());
                $this->assertSame(1, (int) $rows->find($withHorse->id)->animals_count);
                $this->assertSame(0, (int) $rows->find($withoutHorses->id)->animals_count);
                $this->assertSame(0.0, (float) $rows->first()->general_debt);
            }
        }
    }
}
