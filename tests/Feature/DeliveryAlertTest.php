<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\MessageSetting;
use App\Models\User;
use App\Role;
use App\Services\DeliveryAlerts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DeliveryAlertTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_live_paid_invoices_go_to_the_verified_buyer_and_are_deduplicated(): void
    {
        $transport = new ArrayTransport;
        Mail::extend('smtp', fn (array $config) => $transport);
        MessageSetting::factory()->create(['enabled' => true]);
        $teacher = User::factory()->create();
        $owner = User::factory()->create(['role' => Role::Owner]);
        $invoice = Invoice::factory()->for($teacher)->create(['mode' => 'live', 'status' => 'paid', 'paid_at' => now()]);
        $alerts = app(DeliveryAlerts::class);
        $alerts->queueInvoice($invoice);
        $this->assertDatabaseCount('invoice_mail', 0);
        $this->actingAs($owner)->get('/admin/invoice-mail')->assertOk();
        $this->put('/admin/invoice-mail', ['automatic' => 1])->assertRedirect();
        $alerts->queueInvoice($invoice);
        $alerts->queueInvoice($invoice);
        $alerts->queueInvoice(Invoice::factory()->create(['mode' => 'test', 'status' => 'paid']));
        $this->assertDatabaseCount('invoice_mail', 1);
        $this->artisan('invoices:mail')->assertSuccessful();
        $this->artisan('invoices:mail')->assertSuccessful();
        $this->assertDatabaseHas('invoice_mail', ['status' => 'sent']);
        $email = $transport->messages()->sole()->getOriginalMessage();
        $this->assertSame($teacher->email, $email->getTo()[0]->getAddress());
        $this->assertStringContainsString($invoice->number, $email->getHtmlBody());
        $this->assertStringContainsString(route('billing.show', $invoice, false), $email->getHtmlBody());
        $this->get('/admin/invoice-mail')->assertSee('قبلها مزود البريد');
        $url = route('billing.email', $invoice);
        $this->actingAs(User::factory()->create())->post($url)->assertForbidden();
        $this->actingAs($teacher)->get('/admin/invoice-mail')->assertForbidden();
        $this->post($url, ['email' => 'different@example.org'])->assertRedirect();
        $this->assertSame($teacher->email, $transport->messages()->last()->getOriginalMessage()->getTo()[0]->getAddress());
        $this->assertCount(2, $transport->messages());
        $teacher->forceFill(['email_verified_at' => null])->save();
        $this->post($url)->assertSessionHasErrors('email');
        $this->assertCount(2, $transport->messages());
    }
}
