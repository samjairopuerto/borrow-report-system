<?php

namespace Tests\Feature;

use App\Models\BorrowRequest;
use App\Models\Item;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HttpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
    }

    private function user(string $name): User
    {
        return User::where('email', "{$name}@example.com")->firstOrFail();
    }

    public function test_guests_are_sent_to_login_and_can_sign_in(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/login')->assertOk();
        $this->post('/login', ['email' => 'maria@example.com', 'password' => 'nope'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'maria@example.com', 'password' => 'password'])->assertRedirect('/dashboard');
    }

    public function test_suspended_users_are_signed_out(): void
    {
        $maria = $this->user('maria');
        $maria->update(['status' => 'suspended']);

        $this->actingAs($maria)->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_every_page_renders_for_an_admin(): void
    {
        $admin = $this->user('admin');
        $item = Item::first();
        $pickup = BorrowRequest::awaitingPickup()->first();
        $pages = ['/dashboard', '/catalog', '/catalog?q=laptop&availability=available', "/catalog/{$item->id}", '/cart', '/requests',
            '/items', '/items/create', "/items/{$item->id}/edit", '/categories', '/reports', '/users', '/users/create',
            "/users/{$admin->id}/edit", '/settings', '/audit-logs', '/password', "/requests/{$pickup->id}/checkout"];

        foreach (BorrowRequest::pluck('id') as $id) {
            $pages[] = "/requests/{$id}";
            $pages[] = "/requests/{$id}/return";
        }
        foreach ($pages as $page) {
            $this->actingAs($admin)->get($page)->assertOk();
        }
        foreach (['loans', 'overdue', 'inventory'] as $report) {
            $this->assertNotEmpty($this->actingAs($admin)->get("/reports/{$report}")->assertOk()->streamedContent());
        }
    }

    public function test_role_boundaries(): void
    {
        $maria = $this->user('maria');
        $custodian = $this->user('custodian');
        $others = BorrowRequest::where('borrower_id', '!=', $maria->id)->first();

        foreach (['/items', '/reports', '/users', '/settings', '/audit-logs', "/requests/{$others->id}"] as $page) {
            $this->actingAs($maria)->get($page)->assertForbidden();
        }
        $this->actingAs($maria)->post("/requests/{$others->id}/approve")->assertForbidden();
        $this->actingAs($maria)->post("/requests/{$others->id}/cancel")->assertSessionHas('error');

        $this->actingAs($custodian)->get('/items')->assertOk();
        foreach (['/users', '/settings', '/audit-logs'] as $page) {
            $this->actingAs($custodian)->get($page)->assertForbidden();
        }
    }

    public function test_request_then_approve_check_out_and_return_through_the_screens(): void
    {
        $maria = $this->user('liza');
        $custodian = $this->user('custodian');
        $item = Item::where('asset_tag', 'TD-002')->first();

        $this->actingAs($maria)->post("/cart/{$item->id}")->assertRedirect();
        $this->actingAs($maria)->post('/requests', [
            'pickup_date' => today()->toDateString(), 'due_date' => today()->addDays(2)->toDateString(),
            'purpose' => 'Screen testing', 'quantities' => [$item->id => 1],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $loan = BorrowRequest::latest('id')->first();
        $line = $loan->lines()->first();

        $this->actingAs($custodian)->post("/requests/{$loan->id}/approve")->assertSessionHas('success');
        $this->actingAs($custodian)->post("/requests/{$loan->id}/checkout", ['lines' => [$line->id => ['selected' => 1, 'condition' => 'Good']]])
            ->assertSessionHasErrors('identity_verified');
        $this->actingAs($custodian)->post("/requests/{$loan->id}/checkout", [
            'identity_verified' => 1, 'lines' => [$line->id => ['selected' => 1, 'condition' => 'Good', 'checks' => ['intact', 'works']]],
        ])->assertSessionHas('success');
        $this->actingAs($custodian)->post("/requests/{$loan->id}/return", [
            'lines' => [$line->id => ['selected' => 1, 'condition' => 'Good', 'checks' => ['intact', 'works']]],
        ])->assertSessionHas('success');

        $this->assertSame('completed', $loan->fresh()->status->value);
        $this->assertSame('available', $item->fresh()->status->value);
    }

    public function test_admin_can_change_settings_and_cannot_demote_themselves(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->put('/settings', [
            'max_loan_days' => 7, 'max_active_items' => 3, 'grace_period_days' => 1,
            'max_advance_days' => 14, 'auto_approve_low_risk' => 0, 'auto_approve_trusted' => 1,
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('settings', ['key' => 'max_loan_days', 'value' => '7']);

        $this->actingAs($admin)->put("/users/{$admin->id}", [
            'name' => 'Ada', 'email' => 'admin@example.com', 'role' => 'borrower', 'status' => 'active',
        ])->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->isAdmin());
    }
}
