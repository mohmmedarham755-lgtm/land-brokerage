<?php

namespace Tests\Feature\Admin;

use App\Models\City;
use App\Models\Commission;
use App\Models\CustomerProfile;
use App\Models\District;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\Province;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Feature\Database\MySqlDatabaseTestCase;

class AdminExpenseManagementTest extends MySqlDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_guest_is_redirected_to_login_for_admin_expense_routes(): void
    {
        $expense = $this->createExpense();

        $this->get(route('admin.expenses.index', ['locale' => 'en']))
            ->assertRedirect(route('login', ['locale' => 'en']));
        $this->get(route('admin.expenses.create', ['locale' => 'en']))
            ->assertRedirect(route('login', ['locale' => 'en']));
        $this->get(route('admin.expenses.show', ['locale' => 'en', 'expense' => $expense->id]))
            ->assertRedirect(route('login', ['locale' => 'en']));
        $this->get(route('admin.expenses.edit', ['locale' => 'en', 'expense' => $expense->id]))
            ->assertRedirect(route('login', ['locale' => 'en']));
    }

    #[TestWith(['customer'])]
    #[TestWith(['staff'])]
    public function test_non_admin_roles_receive_403_for_admin_expense_routes(string $roleSlug): void
    {
        $expense = $this->createExpense();
        $actor = $this->createUserWithRole($roleSlug);

        $this->actingAs($actor);

        $this->get(route('admin.expenses.index', ['locale' => 'en']))->assertForbidden();
        $this->get(route('admin.expenses.create', ['locale' => 'en']))->assertForbidden();
        $this->post(route('admin.expenses.store', ['locale' => 'en']), array_merge([], ['_token' => csrf_token()]))->assertForbidden();
        $this->get(route('admin.expenses.show', ['locale' => 'en', 'expense' => $expense->id]))->assertForbidden();
        $this->get(route('admin.expenses.edit', ['locale' => 'en', 'expense' => $expense->id]))->assertForbidden();
        $this->put(route('admin.expenses.update', ['locale' => 'en', 'expense' => $expense->id]), array_merge([], ['_token' => csrf_token()]))->assertForbidden();
    }

    public function test_admin_without_finances_manage_receives_403(): void
    {
        $staff = $this->createUserWithRole('staff');
        $staffRole = Role::query()->where('slug', 'staff')->firstOrFail();
        $permission = Permission::query()->where('slug', 'finances.manage')->firstOrFail();
        $staffRole->permissions()->attach($permission->id);

        $expense = $this->createExpense();
        $this->actingAs($staff);

        $this->get(route('admin.expenses.index', ['locale' => 'en']))->assertForbidden();
    }

    public function test_admin_can_list_expenses_with_pagination(): void
    {
        $admin = $this->createUserWithRole('admin');
        $this->actingAs($admin);

        for ($i = 0; $i < 15; $i++) {
            $this->createExpense($admin);
        }

        $response = $this->get(route('admin.expenses.index', ['locale' => 'en']));
        $response->assertOk();
        $response->assertSee(__('ui.admin_expenses_title'));
    }

    public function test_admin_can_create_expense(): void
    {
        $admin = $this->createUserWithRole('admin');
        $this->actingAs($admin);

        $response = $this->post(route('admin.expenses.store', ['locale' => 'en']), array_merge([
            'category' => 'Office Rent',
            'description' => 'Monthly office rent payment',
            'amount' => '150000.00',
            'currency' => 'LKR',
            'expense_date' => '2026-06-15',
            'reference_number' => 'REF-'.Str::upper(Str::random(8)),
        ], ['_token' => csrf_token()]));

        $response->assertRedirect(route('admin.expenses.index', ['locale' => 'en']));
        $response->assertSessionHas('success', __('ui.expense_created_successfully'));

        $this->assertDatabaseHas('expenses', [
            'category' => 'Office Rent',
            'description' => 'Monthly office rent payment',
            'amount' => '150000.00',
            'currency' => 'LKR',
            'recorded_by' => $admin->id,
        ]);
    }

    public function test_expense_creation_validates_required_fields(): void
    {
        $admin = $this->createUserWithRole('admin');
        $this->actingAs($admin);

        $this->from(route('admin.expenses.create', ['locale' => 'en']))
            ->post(route('admin.expenses.store', ['locale' => 'en']), array_merge([], ['_token' => csrf_token()]))
            ->assertSessionHasErrors(['category', 'description', 'amount', 'currency', 'expense_date']);
    }

    public function test_expense_creation_rejects_future_date(): void
    {
        $admin = $this->createUserWithRole('admin');
        $this->actingAs($admin);

        $this->from(route('admin.expenses.create', ['locale' => 'en']))
            ->post(route('admin.expenses.store', ['locale' => 'en']), array_merge([
                'category' => 'Office Rent',
                'description' => 'Test',
                'amount' => '100.00',
                'currency' => 'LKR',
                'expense_date' => Carbon::tomorrow()->format('Y-m-d'),
            ], ['_token' => csrf_token()]))
            ->assertSessionHasErrors(['expense_date']);
    }

    public function test_expense_creation_rejects_negative_amount(): void
    {
        $admin = $this->createUserWithRole('admin');
        $this->actingAs($admin);

        $this->from(route('admin.expenses.create', ['locale' => 'en']))
            ->post(route('admin.expenses.store', ['locale' => 'en']), array_merge([
                'category' => 'Office Rent',
                'description' => 'Test',
                'amount' => '-50.00',
                'currency' => 'LKR',
                'expense_date' => '2026-06-15',
            ], ['_token' => csrf_token()]))
            ->assertSessionHasErrors(['amount']);
    }

    public function test_admin_can_view_expense_detail(): void
    {
        $admin = $this->createUserWithRole('admin');
        $expense = $this->createExpense($admin);

        $this->actingAs($admin)
            ->get(route('admin.expenses.show', ['locale' => 'en', 'expense' => $expense->id]))
            ->assertOk()
            ->assertSee($expense->category)
            ->assertSee($expense->description)
            ->assertSee(number_format($expense->amount, 2))
            ->assertSee($expense->currency);
    }

    public function test_admin_can_edit_expense(): void
    {
        $admin = $this->createUserWithRole('admin');
        $expense = $this->createExpense($admin);

        $this->actingAs($admin)
            ->put(route('admin.expenses.update', ['locale' => 'en', 'expense' => $expense->id]), array_merge([
                'category' => 'Updated Category',
                'description' => 'Updated description',
                'amount' => '200000.00',
                'currency' => 'USD',
                'expense_date' => '2026-06-20',
            ], ['_token' => csrf_token()]))
            ->assertRedirect(route('admin.expenses.index', ['locale' => 'en']))
            ->assertSessionHas('success', __('ui.expense_updated_successfully'));

        $this->assertDatabaseHas('expenses', [
            'id' => $expense->id,
            'category' => 'Updated Category',
            'amount' => '200000.00',
            'currency' => 'USD',
        ]);
    }

    public function test_expense_update_records_audit_history(): void
    {
        $admin = $this->createUserWithRole('admin');
        $expense = $this->createExpense($admin);

        $this->actingAs($admin)
            ->put(route('admin.expenses.update', ['locale' => 'en', 'expense' => $expense->id]), array_merge([
                'category' => 'Audited Category',
                'description' => $expense->description,
                'amount' => $expense->amount,
                'currency' => $expense->currency,
                'expense_date' => $expense->expense_date->format('Y-m-d'),
            ], ['_token' => csrf_token()]))
            ->assertRedirect(route('admin.expenses.index', ['locale' => 'en']));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'event' => 'expense.updated',
        ]);
    }

    public function test_expense_search_filter_works(): void
    {
        $admin = $this->createUserWithRole('admin');
        $this->actingAs($admin);

        $this->createExpense($admin, 'Office Rent', 'Monthly office rent');
        $this->createExpense($admin, 'Marketing', 'Digital advertising campaign');

        $response = $this->get(route('admin.expenses.index', ['locale' => 'en', 'search' => 'Marketing']));
        $response->assertOk();
        $response->assertSee('Marketing');
        $response->assertDontSee('Monthly office rent');
    }

    public function test_expense_category_filter_works(): void
    {
        $admin = $this->createUserWithRole('admin');
        $this->actingAs($admin);

        $this->createExpense($admin, 'Office Rent', 'Monthly office rent');
        $this->createExpense($admin, 'Marketing', 'Digital advertising campaign');

        $response = $this->get(route('admin.expenses.index', ['locale' => 'en', 'category' => 'Office Rent']));
        $response->assertOk();
        $response->assertSee('Office Rent');
        $response->assertDontSee('Digital advertising campaign');
    }

    public function test_financial_dashboard_shows_correct_totals(): void
    {
        $admin = $this->createUserWithRole('admin');
        $this->actingAs($admin);

        // Create payments
        Payment::query()->create([
            'customer_profile_id' => $this->createCustomerProfile($admin)->id,
            'amount' => '50000.00',
            'currency' => 'LKR',
            'status' => 'paid',
            'recorded_by' => $admin->id,
        ]);
        Payment::query()->create([
            'customer_profile_id' => $this->createCustomerProfile($admin)->id,
            'amount' => '30000.00',
            'currency' => 'LKR',
            'status' => 'pending',
            'recorded_by' => $admin->id,
        ]);
        Payment::query()->create([
            'customer_profile_id' => $this->createCustomerProfile($admin)->id,
            'amount' => '10000.00',
            'currency' => 'LKR',
            'status' => 'cancelled',
            'recorded_by' => $admin->id,
        ]);

        // Create commissions
        $property = $this->createProperty();
        Commission::query()->create([
            'property_id' => $property->id,
            'staff_id' => $admin->id,
            'rate_percent' => 2.5000,
            'basis_amount' => 5000000.00,
            'amount' => 125000.00,
            'currency' => 'LKR',
            'status' => 'paid',
        ]);
        Commission::query()->create([
            'property_id' => $property->id,
            'staff_id' => $admin->id,
            'rate_percent' => 3.0000,
            'basis_amount' => 5000000.00,
            'amount' => 150000.00,
            'currency' => 'LKR',
            'status' => 'pending',
        ]);

        // Create expenses
        $this->createExpense($admin, 'Office Rent', 'Monthly rent', '50000.00');
        $this->createExpense($admin, 'Marketing', 'Ads', '25000.00');

        $response = $this->get(route('admin.dashboard', ['locale' => 'en']));
        $response->assertOk();
        $response->assertSee('50,000.00'); // total received
        $response->assertSee('30,000.00'); // pending
        $response->assertSee('10,000.00'); // cancelled
        $response->assertSee('125,000.00'); // paid commissions
        $response->assertSee('150,000.00'); // unpaid commissions
        $response->assertSee('75,000.00'); // total expenses
    }

    private function createExpense(?User $recordedBy = null, string $category = 'Test Expense', string $description = 'Test description', string $amount = '1000.00'): Expense
    {
        $recordedBy ??= $this->createUserWithRole('admin');
        $property = $this->createProperty();

        return Expense::query()->create([
            'category' => $category,
            'description' => $description,
            'amount' => $amount,
            'currency' => 'LKR',
            'expense_date' => '2026-06-15',
            'reference_number' => 'REF-'.Str::upper(Str::random(8)),
            'recorded_by' => $recordedBy->id,
        ]);
    }

    private function createCustomerProfile(?User $user = null): CustomerProfile
    {
        $user ??= $this->createUserWithRole('customer');

        return CustomerProfile::query()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'phone' => '+9477'.rand(1000000, 9999999),
                'preferred_locale' => 'en',
            ]
        );
    }

    private function createUserWithRole(string $roleSlug, ?string $name = null): User
    {
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();

        return User::query()->create([
            'name' => $name ?? ucfirst($roleSlug).' '.Str::random(6),
            'email' => $roleSlug.'-'.Str::uuid().'@example.com',
            'password' => 'password123',
            'role' => $roleSlug,
            'role_id' => $role->id,
        ]);
    }

    private function createProperty(): Property
    {
        $province = Province::query()->create([
            'name' => 'Province '.Str::uuid(),
            'slug' => Str::uuid()->toString(),
        ]);
        $district = District::query()->create([
            'province_id' => $province->id,
            'name' => 'District '.Str::random(6),
            'slug' => Str::uuid()->toString(),
        ]);
        $city = City::query()->create([
            'district_id' => $district->id,
            'name' => 'Colombo '.Str::random(4),
        ]);
        $category = PropertyCategory::query()->create([
            'slug' => Str::uuid()->toString(),
            'name' => 'Residential land',
        ]);

        return Property::query()->create([
            'reference_number' => Str::upper(Str::random(12)),
            'property_category_id' => $category->id,
            'city_id' => $city->id,
            'title' => 'Test Land '.Str::random(6),
            'description' => 'Property description',
            'address' => '123 Galle Road',
            'land_size' => '15.0000',
            'measurement_unit' => 'perches',
            'price' => '5000000.00',
            'currency' => 'LKR',
            'property_type' => 'land',
            'listing_type' => 'sale',
            'publication_status' => 'published',
            'availability_status' => 'available',
            'published_at' => now(),
        ]);
    }
}
