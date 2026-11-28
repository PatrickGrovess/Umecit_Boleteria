<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();
        if (!$admin) return;

        $events = [
            ['title' => 'UMECIT FC vs Plaza Amador', 'slug' => 'umecit-fc-vs-plaza-amador', 'category' => 'sports', 'location' => 'Estadio Futuras Promesas', 'local' => '2026-11-14 19:30', 'capacity' => 1200, 'price' => '8.00'],
            ['title' => 'Alianza FC vs UMECIT FC', 'slug' => 'alianza-fc-vs-umecit-fc', 'category' => 'sports', 'location' => 'Estadio por confirmar', 'local' => '2026-11-21 17:00', 'capacity' => 800, 'price' => '8.00'],
            ['title' => 'UMECIT FC vs Tauro FC', 'slug' => 'umecit-fc-vs-tauro-fc', 'category' => 'sports', 'location' => 'Estadio Futuras Promesas', 'local' => '2026-11-28 18:00', 'capacity' => 1200, 'price' => '8.00'],
            ['title' => 'Encuentro de Innovación y Tecnología', 'slug' => 'encuentro-innovacion-tecnologia', 'category' => 'academic', 'location' => 'Auditorio UMECIT', 'local' => '2026-12-03 09:00', 'capacity' => 250, 'price' => '0.00'],
            ['title' => 'Festival Cultural de la Comunidad', 'slug' => 'festival-cultural-comunidad', 'category' => 'cultural', 'location' => 'Campus principal', 'local' => '2026-12-10 16:00', 'capacity' => 400, 'price' => '0.00'],
        ];
        foreach ($events as $data) {
            $start = Carbon::parse($data['local'], 'America/Panama')->utc();
            $event = Event::withTrashed()->firstOrCreate(['slug' => $data['slug']], [
                'title' => $data['title'], 'category' => $data['category'], 'location' => $data['location'],
                'description' => 'Actividad de demostración para el piloto UMECIT Experience. Confirma los detalles finales con la administración.',
                'starts_at' => $start, 'ends_at' => $start->copy()->addHours(2), 'booking_closes_at' => $start->copy()->subHour(),
                'capacity' => $data['capacity'], 'ticket_price' => $data['price'], 'status' => 'published', 'created_by' => $admin->id,
            ]);
            if ($event->wasRecentlyCreated) {
                $event->ticketTypes()->create(['name' => 'General', 'description' => 'Acceso general. Disponibilidad sujeta a aforo.', 'price' => $data['price'], 'capacity' => $data['category'] === 'sports' ? $data['capacity'] - 40 : $data['capacity'], 'is_active' => true]);
                if ($data['category'] === 'sports') $event->ticketTypes()->create(['name' => 'Accesible', 'description' => 'Ubicación accesible; coordina disponibilidad con la administración.', 'price' => $data['price'], 'capacity' => 40, 'is_active' => true]);
            }
        }

        $products = [
            ['name' => 'Camiseta Local 2026', 'slug' => 'camiseta-local-2026', 'sku' => 'UMF-CAM-LOC', 'category' => 'clothing', 'price' => '35.00', 'image' => 'merch/shirt-home.svg', 'sizes' => ['S','M','L','XL']],
            ['name' => 'Camiseta Visitante 2026', 'slug' => 'camiseta-visitante-2026', 'sku' => 'UMF-CAM-VIS', 'category' => 'clothing', 'price' => '35.00', 'image' => 'merch/shirt-away.svg', 'sizes' => ['S','M','L','XL']],
            ['name' => 'Camiseta Niño Local', 'slug' => 'camiseta-nino-local', 'sku' => 'UMF-CAM-NIN', 'category' => 'clothing', 'price' => '28.00', 'image' => 'merch/shirt-kids.svg', 'sizes' => ['6','8','10','12']],
            ['name' => 'Bufanda UMECIT FC', 'slug' => 'bufanda-umecit-fc', 'sku' => 'UMF-BUF-UNI', 'category' => 'accessory', 'price' => '15.00', 'image' => 'merch/scarf.svg', 'sizes' => ['Unica']],
            ['name' => 'Gorra UMECIT FC', 'slug' => 'gorra-umecit-fc', 'sku' => 'UMF-GOR-UNI', 'category' => 'accessory', 'price' => '18.00', 'image' => 'merch/cap.svg', 'sizes' => ['Ajustable']],
            ['name' => 'Botella del club', 'slug' => 'botella-del-club', 'sku' => 'UMF-BOT-750', 'category' => 'accessory', 'price' => '10.00', 'image' => 'merch/bottle.svg', 'sizes' => ['750ml']],
        ];
        foreach ($products as $data) {
            $product = Product::withTrashed()->firstOrCreate(['slug' => $data['slug']], ['name' => $data['name'], 'sku' => $data['sku'], 'category' => $data['category'], 'price' => $data['price'], 'description' => 'Artículo de demostración. La existencia final se confirma al aprobar la solicitud.', 'image_path' => $data['image'], 'is_active' => true]);
            if ($product->wasRecentlyCreated) {
                foreach ($data['sizes'] as $index => $size) $product->variants()->create(['sku' => $data['sku'].'-'.strtoupper($size), 'option_name' => $data['category'] === 'clothing' ? 'Talla' : 'Presentación', 'option_value' => $size, 'price' => null, 'stock_quantity' => 8 + ($index % 3) * 2, 'is_active' => true]);
                $product->update(['stock_quantity' => $product->variants()->where('is_active', true)->sum('stock_quantity')]);
            }
        }
    }
}
