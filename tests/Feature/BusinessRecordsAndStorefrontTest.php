<?php
namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Category;
use App\Models\ContactSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class BusinessRecordsAndStorefrontTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_admin' => 1, 'is_active' => true]);
    }

    private function payload(Branch $branch, array $overrides = []): array
    {
        return array_merge([
            'branch_id' => $branch->id, 'payee' => 'Example Supplier',
            'recorded_on' => now()->toDateString(), 'amount' => '125.50',
            'payment_method' => 'bank_transfer', 'reference' => 'INV-001',
            'submission_token' => (string) Str::uuid(),
        ], $overrides);
    }

    public function test_expenditure_records_totals_filters_and_duplicate_submission(): void
    {
        $branch = Branch::create(['name' => 'Test Shop', 'code' => 'TEST', 'is_active' => true]);
        $this->actingAs($this->admin())->withSession(['active_branch_id' => $branch->id]);
        $data = $this->payload($branch);
        $this->post(route('pos.admin.expenditure.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->post(route('pos.admin.expenditure.store'), $data)->assertRedirect();
        $this->assertDatabaseCount('business_records', 1);
        $this->post(route('pos.admin.expenditure.store'), $this->payload($branch, ['amount' => '24.50']))->assertSessionHasNoErrors();
        $this->post(route('pos.admin.expenditure.store'), $this->payload($branch, ['payee' => 'Another Company', 'amount' => '10']))->assertSessionHasNoErrors();
        $this->get(route('pos.admin.expenditure.index', ['payee' => 'Example Supplier']))
            ->assertOk()->assertViewHas('total', fn ($total) => (float) $total === 150.0)
            ->assertViewHas('records', fn ($records) => $records->total() === 2);
        $this->get(route('pos.admin.expenditure.index', ['to' => now()->toDateString()]))->assertOk();
    }

    public function test_payroll_records_pay_period_and_rejects_invalid_payment(): void
    {
        $branch = Branch::create(['name' => 'Payroll Shop', 'code' => 'PAY', 'is_active' => true]);
        $this->actingAs($this->admin())->withSession(['active_branch_id' => $branch->id]);
        $data = $this->payload($branch, ['payee' => 'Employee One', 'employee_number' => 'EMP-1', 'period_start' => '2026-10-01', 'period_end' => '2026-10-31']);
        $this->post(route('pos.admin.payroll.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('business_records', ['type' => 'payroll', 'employee_number' => 'EMP-1', 'amount' => 125.50]);
        $this->get(route('pos.admin.payroll.index'))->assertOk()->assertSee('Employee One');
        $this->post(route('pos.admin.payroll.store'), array_merge($data, ['amount' => '-1', 'period_end' => '2026-09-01']))->assertSessionHasErrors(['amount', 'period_end']);
        $this->post(route('pos.admin.payroll.store'), array_merge($data, ['payment_method' => 'credit']))->assertSessionHasErrors('payment_method');
        $this->assertDatabaseCount('business_records', 1);
    }

    public function test_branch_scoping_and_non_admin_access(): void
    {
        $one = Branch::create(['name' => 'Shop One', 'code' => 'ONE', 'is_active' => true]);
        $two = Branch::create(['name' => 'Shop Two', 'code' => 'TWO', 'is_active' => true]);
        $this->actingAs($this->admin())->withSession(['active_branch_id' => $one->id]);
        $this->post(route('pos.admin.expenditure.store'), $this->payload($two))->assertForbidden();
        $this->post(route('pos.admin.expenditure.store'), $this->payload($one))->assertRedirect();
        $this->withSession(['active_branch_id' => $two->id])->get(route('pos.admin.expenditure.index'))->assertOk()->assertViewHas('total', fn ($value) => (float) $value === 0.0);
        $this->actingAs(User::factory()->create(['role' => 'cashier', 'is_admin' => 0, 'is_active' => true]));
        foreach (['expenditure', 'payroll'] as $type) {
            $this->get(route('pos.admin.' . $type . '.index'))->assertForbidden();
            $this->post(route('pos.admin.' . $type . '.store'), $this->payload($one))->assertForbidden();
        }
    }

    public function test_unassigned_branch_admin_cannot_read_company_or_payroll_records(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'branch_admin', 'is_admin' => 0, 'is_active' => true]));
        foreach (['expenditure', 'payroll'] as $type) {
            $this->get(route('pos.admin.' . $type . '.index'))->assertForbidden();
        }
    }

    public function test_admin_content_reaches_public_pages_and_category_dropdown(): void
    {
        Category::create(['name' => 'Pantry']);
        $this->actingAs($this->admin())->put(route('admin.contact.update'), [
            'header_title_line1' => 'Call our shop', 'header_title_line2' => 'We can help',
            'homepage_heading_line1' => 'Your everyday shop', 'homepage_heading_line2' => 'Order today',
            'business_number' => '+233 20 111 2222', 'form_email' => 'shop@example.com',
            'office_address' => 'Example Road 42', 'facebook_link' => 'https://example.com/social',
        ])->assertSessionHasNoErrors()->assertRedirect();
        auth()->logout();
        foreach (['/', '/products', '/about', '/contact'] as $url) {
            $response = $this->get($url)->assertOk()->assertSee('Example Road 42')->assertSee('shop@example.com')
                ->assertSee('category=Pantry', false)->assertDontSee('Fresh Produce')->assertDontSee('fresh produce');
            if ($url === '/') $response->assertSee('Your everyday shop')->assertSee('Order today');
            if ($url === '/contact') $response->assertSee('href="tel:+233201112222"', false)->assertSee('Call our shop');
        }
    }
}
