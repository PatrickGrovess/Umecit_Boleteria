<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\TicketType;
use App\Models\User;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_returns_api_status(): void
    {
        $this->getJson('/api/v1/health')->assertOk()->assertJsonPath('success', true)->assertJsonPath('data.status', 'ok');
    }

    public function test_students_cannot_access_admin_api(): void
    {
        $student = User::create(['name' => 'Estudiante Demo', 'email' => 'student@example.test', 'password' => 'password-password', 'role' => 'student', 'is_active' => true]);
        $this->actingAs($student)->getJson('/api/v1/admin/dashboard')->assertForbidden();
    }

    public function test_admin_creates_event_with_multiple_ticket_categories_under_global_capacity(): void
    {
        $admin = User::create(['name' => 'Admin Demo', 'email' => 'admin@example.test', 'password' => 'password-password', 'role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin);
        $payload = [
            'title' => 'Feria de innovación', 'category' => 'academic', 'location' => 'Auditorio',
            'starts_at' => now()->addDays(5)->toISOString(), 'ends_at' => now()->addDays(5)->addHours(3)->toISOString(),
            'capacity' => 50, 'ticket_price' => 0, 'status' => 'draft',
            'ticket_types' => [
                ['name' => 'General', 'price' => 0, 'capacity' => 30, 'is_active' => true],
                ['name' => 'Preferencial', 'price' => 5, 'capacity' => 20, 'is_active' => true],
            ],
        ];
        $created = $this->postJson('/api/v1/admin/events', $payload)->assertCreated()->assertJsonPath('data.status', 'draft');
        $this->assertCount(2, $created->json('data.ticket_types'));
        $payload['ticket_types'][1]['capacity'] = 25;
        $this->postJson('/api/v1/admin/events', $payload)->assertStatus(409);
    }

    public function test_student_reserves_capacity_once_receives_private_qr_and_admin_checks_in_once(): void
    {
        $student = User::create(['name' => 'Estudiante Demo', 'email' => 'student@example.test', 'password' => 'password-password', 'role' => 'student', 'is_active' => true]);
        $admin = User::create(['name' => 'Admin Demo', 'email' => 'admin@example.test', 'password' => 'password-password', 'role' => 'admin', 'is_active' => true]);
        $event = Event::create([
            'title' => 'Partido de prueba', 'slug' => 'partido-prueba', 'category' => 'sports', 'location' => 'Estadio',
            'starts_at' => now()->addDays(3), 'ends_at' => now()->addDays(3)->addHours(2), 'capacity' => 1,
            'ticket_price' => 0, 'status' => 'published', 'created_by' => $admin->id,
        ]);
        $type = TicketType::create(['event_id' => $event->id, 'name' => 'General', 'price' => 0, 'capacity' => 1, 'is_active' => true]);
        $this->actingAs($student);
        $key = (string) Str::uuid();
        $first = $this->postJson('/api/v1/events/'.$event->id.'/tickets', ['idempotency_key' => $key, 'items' => [['ticket_type_id' => $type->id, 'quantity' => 1]]])
            ->assertCreated()->assertJsonPath('data.tickets.0.status', 'reserved')->assertJsonPath('data.tickets.0.payment_status', 'not_required');
        $this->assertNotEmpty($first->json('data.tickets.0.qr_payload'));
        $firstUuid = $first->json('data.tickets.0.uuid');
        $this->get('/api/v1/tickets/'.$firstUuid.'/download')->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $replay = $this->postJson('/api/v1/events/'.$event->id.'/tickets', ['idempotency_key' => $key, 'items' => [['ticket_type_id' => $type->id, 'quantity' => 1]]])->assertOk();
        $this->assertSame($firstUuid, $replay->json('data.tickets.0.uuid'));
        $this->assertStringContainsString('no-store', $first->headers->get('Cache-Control'));

        $payload = $first->json('data.tickets.0.qr_payload');
        $this->actingAs($admin)->postJson('/api/v1/admin/tickets/check-in', ['qr_payload' => $payload])->assertOk()->assertJsonPath('data.status', 'checked_in');
        $this->postJson('/api/v1/admin/tickets/check-in', ['qr_payload' => $payload])->assertStatus(409);

        $this->actingAs($student)->postJson('/api/v1/events/'.$event->id.'/tickets', ['idempotency_key' => (string) Str::uuid(), 'items' => [['ticket_type_id' => $type->id, 'quantity' => 1]]])->assertStatus(409);
    }

    public function test_merchandise_request_confirms_inventory_and_manual_payment_before_delivery(): void
    {
        $student = User::create(['name' => 'Estudiante Demo', 'email' => 'student@example.test', 'password' => 'password-password', 'role' => 'student', 'is_active' => true]);
        $admin = User::create(['name' => 'Admin Demo', 'email' => 'admin@example.test', 'password' => 'password-password', 'role' => 'admin', 'is_active' => true]);
        $product = Product::create(['name' => 'Camiseta UMECIT', 'slug' => 'camiseta-umecit', 'sku' => 'UM-CAM', 'category' => 'clothing', 'price' => '20.00', 'stock_quantity' => 13, 'is_active' => true]);
        $small = $product->variants()->create(['sku' => 'UM-CAM-S', 'option_name' => 'Talla', 'option_value' => 'S', 'stock_quantity' => 5, 'is_active' => true]);
        $product->variants()->create(['sku' => 'UM-CAM-M', 'option_name' => 'Talla', 'option_value' => 'M', 'stock_quantity' => 8, 'is_active' => true]);

        $this->actingAs($student);
        $response = $this->postJson('/api/v1/orders', ['product_id' => $product->id, 'variant_id' => $small->id, 'quantity' => 3, 'idempotency_key' => (string) Str::uuid()])->assertCreated();
        $orderId = $response->json('data.order.id');
        $this->assertSame(13, $product->fresh()->stock_quantity, 'Stock is not deducted until an administrator confirms the request.');

        $this->actingAs($admin)->patchJson('/api/v1/admin/orders/'.$orderId.'/confirm')->assertOk()->assertJsonPath('data.status', 'confirmed');
        $this->assertSame(10, $product->fresh()->stock_quantity, 'The aggregate stock retains the remaining M variant.');
        $this->patchJson('/api/v1/admin/orders/'.$orderId.'/mark-paid')->assertOk()->assertJsonPath('data.payment_status', 'paid_manual');
        $this->patchJson('/api/v1/admin/orders/'.$orderId.'/deliver')->assertOk()->assertJsonPath('data.status', 'delivered');
    }
}
