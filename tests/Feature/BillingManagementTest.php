<?php

namespace Tests\Feature;

use App\Livewire\Admin\Billing\Index as BillingIndex;
use App\Livewire\Admin\Customer\Index as CustomerIndex;
use App\Models\Area;
use App\Models\Billing;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class BillingManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_overdue_filter_includes_due_billings(): void
    {
        Carbon::setTestNow('2026-09-16');

        $area = Area::factory()->create();
        $customer = Customer::create([
            'name' => 'Filter Customer',
            'area_id' => $area->id,
            'monthly_price' => 1000,
            'latest_billing_date' => '2026-09-01',
            'billing_cycle_days' => 31,
            'status' => 'active',
        ]);

        Billing::create([
            'customer_id' => $customer->id,
            'period_start' => '2026-08-01',
            'period_end' => '2026-09-20',
            'amount_due' => 1000,
            'amount_paid' => 0,
            'balance' => 1000,
            'due_date' => '2026-09-15',
            'status' => 'overdue',
        ]);

        Billing::create([
            'customer_id' => $customer->id,
            'period_start' => '2026-09-01',
            'period_end' => '2026-09-30',
            'amount_due' => 1000,
            'amount_paid' => 0,
            'balance' => 1000,
            'due_date' => '2026-09-16',
            'status' => 'unpaid',
        ]);

        Billing::create([
            'customer_id' => $customer->id,
            'period_start' => '2026-09-17',
            'period_end' => '2026-10-16',
            'amount_due' => 1000,
            'amount_paid' => 0,
            'balance' => 1000,
            'due_date' => '2026-09-20',
            'status' => 'unpaid',
        ]);

        Livewire::test(BillingIndex::class)
            ->set('monthFilter', 9)
            ->set('yearFilter', 2026)
            ->set('statusFilter', 'Overdue')
            ->assertViewHas('totalFilteredBillings', 2);

        Livewire::test(BillingIndex::class)
            ->set('monthFilter', 10)
            ->set('yearFilter', 2026)
            ->set('statusFilter', 'On Time')
            ->assertViewHas('totalFilteredBillings', 1);
    }

    public function test_billing_month_filter_uses_period_end_month(): void
    {
        $area = Area::factory()->create();
        $customer = Customer::create([
            'name' => 'Period End Filter Customer',
            'area_id' => $area->id,
            'monthly_price' => 1000,
            'latest_billing_date' => '2026-08-20',
            'billing_cycle_days' => 31,
            'status' => 'active',
        ]);

        foreach ([
            ['2026-08-20', '2026-09-20'],
            ['2026-09-05', '2026-10-05'],
            ['2026-09-05', '2026-10-01'],
        ] as [$periodStart, $periodEnd]) {
            Billing::create([
                'customer_id' => $customer->id,
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'amount_due' => 1000,
                'amount_paid' => 0,
                'balance' => 1000,
                'due_date' => $periodEnd,
                'status' => 'unpaid',
            ]);
        }

        Livewire::test(BillingIndex::class)
            ->set('monthFilter', 9)
            ->set('yearFilter', 2026)
            ->assertViewHas('totalFilteredBillings', 1)
            ->set('monthFilter', 10)
            ->assertViewHas('totalFilteredBillings', 2);
    }

    public function test_unpaid_billing_can_be_deleted_after_confirmation(): void
    {
        $area = Area::factory()->create();
        $customer = Customer::create([
            'name' => 'Delete Billing Customer',
            'area_id' => $area->id,
            'monthly_price' => 1000,
            'latest_billing_date' => '2026-09-01',
            'billing_cycle_days' => 31,
            'status' => 'active',
        ]);
        $billing = Billing::create([
            'customer_id' => $customer->id,
            'period_start' => '2026-09-01',
            'period_end' => '2026-10-01',
            'amount_due' => 1000,
            'amount_paid' => 0,
            'balance' => 1000,
            'due_date' => '2026-10-01',
            'status' => 'unpaid',
        ]);

        Livewire::test(BillingIndex::class)
            ->call('openDeleteModal', $billing->id)
            ->assertSet('showDeleteModal', true)
            ->call('confirmDelete')
            ->assertSet('showDeleteModal', false);

        $this->assertDatabaseMissing('billings', ['id' => $billing->id]);
    }

    public function test_paid_billing_can_be_deleted_while_payment_history_is_preserved(): void
    {
        $area = Area::factory()->create();
        $customer = Customer::create([
            'name' => 'Paid Billing Customer',
            'area_id' => $area->id,
            'monthly_price' => 1000,
            'latest_billing_date' => '2026-09-01',
            'billing_cycle_days' => 31,
            'status' => 'active',
        ]);
        $billing = Billing::create([
            'customer_id' => $customer->id,
            'period_start' => '2026-09-01',
            'period_end' => '2026-10-01',
            'amount_due' => 1000,
            'amount_paid' => 1000,
            'balance' => 0,
            'due_date' => '2026-10-01',
            'status' => 'paid',
        ]);
        $payment = Payment::create([
            'customer_id' => $customer->id,
            'amount_paid' => 1000,
            'payment_date' => '2026-09-01',
            'payment_method' => 'cash',
        ]);
        PaymentAllocation::create([
            'payment_id' => $payment->id,
            'billing_id' => $billing->id,
            'amount' => 1000,
        ]);

        Livewire::test(BillingIndex::class)
            ->assertDontSee('Edit billing period for Paid Billing Customer')
            ->call('openDeleteModal', $billing->id)
            ->assertSet('showDeleteModal', true)
            ->assertSet('deletingBillingHasPayments', true)
            ->call('confirmDelete')
            ->assertSet('showDeleteModal', false);

        $this->assertDatabaseMissing('billings', ['id' => $billing->id]);
        $this->assertDatabaseMissing('payment_allocations', ['billing_id' => $billing->id]);
        $this->assertDatabaseHas('payments', ['id' => $payment->id]);
    }

    public function test_billing_period_start_can_be_changed_within_its_month(): void
    {
        $area = Area::factory()->create();
        $customer = Customer::create([
            'name' => 'Period Edit Customer',
            'area_id' => $area->id,
            'monthly_price' => 1000,
            'latest_billing_date' => '2026-09-02',
            'billing_cycle_days' => 31,
            'status' => 'active',
        ]);
        $billing = Billing::create([
            'customer_id' => $customer->id,
            'period_start' => '2026-09-02',
            'period_end' => '2026-10-02',
            'amount_due' => 1000,
            'amount_paid' => 0,
            'balance' => 1000,
            'due_date' => '2026-10-02',
            'status' => 'unpaid',
        ]);

        Livewire::test(BillingIndex::class)
            ->call('openEditBillingPeriod', $billing->id)
            ->assertSet('showPeriodModal', true)
            ->assertSet('periodStartMin', '2026-09-01')
            ->assertSet('periodStartMax', '2026-09-30')
            ->set('periodStart', '2026-09-12')
            ->call('saveBillingPeriod')
            ->assertSet('showPeriodModal', false);

        $billing->refresh();
        $this->assertSame('2026-09-12', $billing->period_start->toDateString());
        $this->assertSame('2026-10-12', $billing->period_end->toDateString());
        $this->assertSame('2026-10-12', $billing->due_date->toDateString());
    }

    public function test_billing_period_start_cannot_be_changed_to_another_month(): void
    {
        $area = Area::factory()->create();
        $customer = Customer::create([
            'name' => 'Period Boundary Customer',
            'area_id' => $area->id,
            'monthly_price' => 1000,
            'latest_billing_date' => '2026-09-02',
            'billing_cycle_days' => 31,
            'status' => 'active',
        ]);
        $billing = Billing::create([
            'customer_id' => $customer->id,
            'period_start' => '2026-09-02',
            'period_end' => '2026-10-02',
            'amount_due' => 1000,
            'amount_paid' => 0,
            'balance' => 1000,
            'due_date' => '2026-10-02',
            'status' => 'unpaid',
        ]);

        Livewire::test(BillingIndex::class)
            ->call('openEditBillingPeriod', $billing->id)
            ->set('periodStart', '2026-10-01')
            ->call('saveBillingPeriod')
            ->assertSet('periodError', 'The billing start date must stay within September 2026.');

        $billing->refresh();
        $this->assertSame('2026-09-02', $billing->period_start->toDateString());
        $this->assertSame('2026-10-02', $billing->period_end->toDateString());
    }

    public function test_customer_save_creates_first_billing_for_the_next_calendar_month(): void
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
            ->set('billingStartDate', '2026-09-14')
            ->set('status', 'active')
            ->set('remarks', '')
            ->call('saveCustomer');

        $customer = Customer::query()->where('name', 'Cycle Customer')->firstOrFail();

        $this->assertDatabaseHas('billings', [
            'customer_id' => $customer->id,
            'period_start' => '2026-09-14 00:00:00',
            'period_end' => '2026-10-14 00:00:00',
            'due_date' => '2026-10-14 00:00:00',
            'amount_due' => 1000,
            'amount_paid' => 0,
            'balance' => 1000,
            'status' => 'unpaid',
        ]);
    }

    public function test_editing_customer_start_date_updates_an_expired_latest_billing_monthly(): void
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
            ->set('billingStartDate', '2026-09-14')
            ->call('saveCustomer');

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'billing_cycle_days' => 31,
        ]);

        $this->assertDatabaseHas('billings', [
            'customer_id' => $customer->id,
            'period_start' => '2026-09-14 00:00:00',
            'period_end' => '2026-10-14 00:00:00',
            'due_date' => '2026-10-14 00:00:00',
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
            'period_end' => '2026-11-01 00:00:00',
            'due_date' => '2026-11-01 00:00:00',
            'amount_paid' => 1000,
            'status' => 'paid',
        ]);

        $this->assertDatabaseHas('billings', [
            'customer_id' => $customer->id,
            'period_start' => '2026-11-01 00:00:00',
            'period_end' => '2026-12-01 00:00:00',
            'due_date' => '2026-12-01 00:00:00',
            'amount_paid' => 0,
            'status' => 'unpaid',
        ]);
    }

    public function test_late_payment_continues_from_the_current_period_end(): void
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
            'period_end' => '2026-09-27 00:00:00',
            'due_date' => '2026-09-27 00:00:00',
        ]);
    }

    public function test_payment_on_october_seventh_creates_cycle_from_september_twentieth(): void
    {
        Carbon::setTestNow('2026-10-07');
        $area = Area::factory()->create();
        $customer = Customer::create([
            'name' => 'No Skipped Cycle Customer',
            'area_id' => $area->id,
            'monthly_price' => 1000,
            'latest_billing_date' => '2026-08-20',
            'billing_cycle_days' => 31,
            'status' => 'active',
        ]);
        $billing = Billing::create([
            'customer_id' => $customer->id,
            'period_start' => '2026-08-20',
            'period_end' => '2026-09-20',
            'amount_due' => 1000,
            'amount_paid' => 0,
            'balance' => 1000,
            'due_date' => '2026-09-20',
            'status' => 'overdue',
        ]);

        Livewire::test(BillingIndex::class)
            ->set('payForm', [
                'billing_id' => $billing->id,
                'months' => 1,
                'amount' => '1000',
                'date' => today()->toDateString(),
                'method' => 'Cash',
                'reference' => '',
                'remarks' => '',
            ])
            ->call('savePayment');

        $this->assertDatabaseHas('billings', [
            'customer_id' => $customer->id,
            'period_start' => '2026-09-20 00:00:00',
            'period_end' => '2026-10-20 00:00:00',
            'due_date' => '2026-10-20 00:00:00',
        ]);

        Carbon::setTestNow();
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
