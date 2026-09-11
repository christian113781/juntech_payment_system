<?php

namespace Tests\Feature;

use App\Livewire\Admin\Billing\Index as BillingIndex;
use App\Livewire\Admin\Customer\Index as CustomerIndex;
use App\Models\Area;
use App\Models\Billing;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BillingManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_save_creates_first_billing_with_cycle_day_window_from_latest_billing_date(): void
    {
        $area = Area::factory()->create([
            'name' => 'Main Area',
        ]);

        Livewire::test(CustomerIndex::class)
            ->set('name', 'Cycle Customer')
            ->set('areaId', (string) $area->id)
            ->set('contactNumber', '09171234567')
            ->set('address', 'Sample address')
            ->set('monthlyPrice', '1000')
            ->set('billingStartDate', '2026-09-10')
            ->set('billingCycleDays', '10')
            ->set('status', 'active')
            ->set('remarks', '')
            ->call('saveCustomer');

        $customer = Customer::query()->where('name', 'Cycle Customer')->firstOrFail();

        $this->assertDatabaseHas('billings', [
            'customer_id' => $customer->id,
            'period_start' => '2026-09-10',
            'period_end' => '2026-09-19',
            'due_date' => '2026-09-20',
            'amount_due' => 1000,
            'amount_paid' => 0,
            'balance' => 1000,
            'status' => 'unpaid',
        ]);
    }

    public function test_editing_customer_cycle_updates_an_expired_latest_billing(): void
    {
        $area = Area::factory()->create();
        $customer = Customer::create([
            'name' => 'Expired Cycle Customer',
            'area_id' => $area->id,
            'monthly_price' => 1000,
            'latest_billing_date' => '2026-08-01',
            'billing_cycle_days' => 31,
            'status' => 'active',
        ]);

        Billing::create([
            'customer_id' => $customer->id,
            'period_start' => '2026-08-01',
            'period_end' => '2026-08-31',
            'amount_due' => 1000,
            'amount_paid' => 0,
            'balance' => 1000,
            'due_date' => '2026-09-01',
            'status' => 'overdue',
        ]);

        Livewire::test(CustomerIndex::class)
            ->call('openEditModal', $customer->id)
            ->set('billingCycleDays', '20')
            ->call('saveCustomer');

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'billing_cycle_days' => 20,
        ]);

        $this->assertDatabaseHas('billings', [
            'customer_id' => $customer->id,
            'period_start' => '2026-08-01 00:00:00',
            'period_end' => '2026-08-20 00:00:00',
            'due_date' => '2026-08-21 00:00:00',
        ]);
    }

    public function test_payment_creates_next_cycle_bill_and_keeps_latest_future_bill_on_time(): void
    {
        $area = Area::factory()->create([
            'name' => 'Main Area',
        ]);

        $customer = Customer::create([
            'name' => 'Juan Dela Cruz',
            'area_id' => $area->id,
            'contact_number' => '09171234567',
            'address' => 'Sample address',
            'monthly_price' => 1000,
            'latest_billing_date' => '2026-09-02',
            'billing_cycle_days' => 31,
            'status' => 'active',
        ]);

        $billing = Billing::create([
            'customer_id' => $customer->id,
            'period_start' => '2026-09-02 00:00:00',
            'period_end' => '2026-10-01',
            'amount_due' => 1000,
            'amount_paid' => 0,
            'balance' => 1000,
            'due_date' => '2026-10-01 00:00:00',
            'status' => 'unpaid',
        ]);

        Livewire::test(BillingIndex::class)
            ->set('payForm', [
                'billing_id' => $billing->id,
                'months' => 2,
                'amount' => '1000',
                'date' => '2026-09-02',
                'method' => 'Cash',
                'reference' => '',
                'remarks' => '',
            ])
            ->call('savePayment');

        $this->assertDatabaseHas('billings', [
            'customer_id' => $customer->id,
            'period_start' => '2026-09-02 00:00:00',
            'due_date' => '2026-10-01 00:00:00',
            'amount_paid' => 1000,
            'status' => 'paid',
        ]);

        $this->assertDatabaseHas('billings', [
            'customer_id' => $customer->id,
            'period_start' => '2026-10-01 00:00:00',
            'period_end' => '2026-10-31 00:00:00',
            'due_date' => '2026-10-31 00:00:00',
            'amount_paid' => 1000,
            'status' => 'paid',
        ]);

        $this->assertDatabaseHas('billings', [
            'customer_id' => $customer->id,
            'period_start' => '2026-11-01 00:00:00',
            'period_end' => '2026-11-30 00:00:00',
            'due_date' => '2026-12-01 00:00:00',
            'amount_paid' => 0,
            'status' => 'unpaid',
        ]);
    }

    public function test_late_payment_keeps_next_billing_on_the_existing_cycle(): void
    {
        $area = Area::factory()->create();
        $customer = Customer::create([
            'name' => 'Late Payment Customer',
            'area_id' => $area->id,
            'monthly_price' => 1000,
            'latest_billing_date' => '2026-07-28',
            'billing_cycle_days' => 31,
            'status' => 'active',
        ]);

        $billing = Billing::create([
            'customer_id' => $customer->id,
            'period_start' => '2026-07-28',
            'period_end' => '2026-08-27',
            'amount_due' => 1000,
            'amount_paid' => 0,
            'balance' => 1000,
            'due_date' => '2026-08-27',
            'status' => 'overdue',
        ]);

        Livewire::test(BillingIndex::class)
            ->set('payForm', [
                'billing_id' => $billing->id,
                'months' => 1,
                'amount' => '1000',
                'date' => '2026-09-11',
                'method' => 'Cash',
                'reference' => '',
                'remarks' => '',
            ])
            ->call('savePayment');

        $this->assertDatabaseHas('billings', [
            'customer_id' => $customer->id,
            'period_start' => '2026-08-27 00:00:00',
            'period_end' => '2026-09-26 00:00:00',
            'due_date' => '2026-09-26 00:00:00',
        ]);
    }

    public function test_partial_billing_can_only_accept_remaining_balance_without_creating_another_billing(): void
    {
        $area = Area::factory()->create();
        $customer = Customer::create([
            'name' => 'Partial Customer',
            'area_id' => $area->id,
            'contact_number' => '09171234567',
            'address' => 'Sample address',
            'monthly_price' => 1000,
            'latest_billing_date' => '2026-09-02',
            'billing_cycle_days' => 31,
            'status' => 'active',
        ]);

        $billing = Billing::create([
            'customer_id' => $customer->id,
            'period_start' => '2026-09-02',
            'period_end' => '2026-10-01',
            'amount_due' => 1000,
            'amount_paid' => 800,
            'balance' => 200,
            'due_date' => '2026-10-01',
            'status' => 'partial',
        ]);

        Livewire::test(BillingIndex::class)
            ->set('payForm', [
                'billing_id' => $billing->id,
                'months' => 1,
                'amount' => '200',
                'date' => '2026-09-02',
                'method' => 'Cash',
                'reference' => '',
                'remarks' => '',
            ])
            ->call('savePayment');

        $this->assertDatabaseCount('billings', 1);
        $this->assertDatabaseHas('billings', [
            'id' => $billing->id,
            'amount_paid' => 1000,
            'balance' => 0,
            'status' => 'paid',
        ]);
    }

    public function test_payment_cannot_exceed_billing_balance(): void
    {
        $area = Area::factory()->create();
        $customer = Customer::create([
            'name' => 'Balance Customer',
            'area_id' => $area->id,
            'contact_number' => '09171234567',
            'address' => 'Sample address',
            'monthly_price' => 1000,
            'latest_billing_date' => '2026-09-02',
            'billing_cycle_days' => 31,
            'status' => 'active',
        ]);

        $billing = Billing::create([
            'customer_id' => $customer->id,
            'period_start' => '2026-09-02',
            'period_end' => '2026-10-01',
            'amount_due' => 1000,
            'amount_paid' => 800,
            'balance' => 200,
            'due_date' => '2026-10-01',
            'status' => 'partial',
        ]);

        Livewire::test(BillingIndex::class)
            ->set('payForm', [
                'billing_id' => $billing->id,
                'months' => 1,
                'amount' => '300',
                'date' => '2026-09-02',
                'method' => 'Cash',
                'reference' => '',
                'remarks' => '',
            ])
            ->call('savePayment')
            ->assertSet('payErrors.amount', 'Payment amount cannot exceed the remaining balance of 200.00.');

        $this->assertDatabaseHas('billings', [
            'id' => $billing->id,
            'amount_paid' => 800,
            'balance' => 200,
            'status' => 'partial',
        ]);
    }
}
