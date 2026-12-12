<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class LiveTableSearchTest extends TestCase
{
    use DatabaseTransactions;

    public function test_each_list_returns_a_search_fragment_without_the_page_layout(): void
    {
        $tenant = Tenant::factory()->create(['billing_mode' => Tenant::BILLING_MODE_MONTHLY_CUTOFF]);
        $user = User::factory()->create(['tenant_id' => $tenant->id]);
        view()->share('errors', new ViewErrorBag);
        $this->withoutMiddleware()->actingAs($user);

        foreach (['animals', 'clubes', 'ventas', 'servicios'] as $list) {
            $this->search($list);
        }

        $tenant->update(['billing_mode' => Tenant::BILLING_MODE_NOTE_BASED]);
        $user->setRelation('tenant', $tenant);
        $this->search('ventas');
    }

    private function search(string $list): void
    {
        $this->get(route("client.{$list}.index", ['q' => 'Cab', 'per_page' => 30]), [
            'X-Live-Table-Search' => '1',
        ])
            ->assertOk()
            ->assertSee('data-live-search-results', false)
            ->assertSee('data-live-search-pagination', false)
            ->assertSee('value="Cab"', false)
            ->assertSee('value="30"', false)
            ->assertDontSee('<html', false);
    }
}
