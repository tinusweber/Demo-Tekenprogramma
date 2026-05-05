<?php

namespace Tests\Feature;

use App\Models\Drawing;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DrawingEditorTest extends TestCase
{
    use RefreshDatabase;

    public function test_drawing_can_be_uploaded(): void
    {
        Storage::fake('public');
        $path = tempnam(sys_get_temp_dir(), 'plan');
        file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAFgwJ/lUvn5wAAAABJRU5ErkJggg=='));

        $file = new UploadedFile($path, 'plan.png', 'image/png', null, true);

        $this->post(route('drawings.store'), [
            'name' => 'Begane grond',
            'description' => 'Upload test',
            'drawing' => $file,
        ])->assertRedirect();

        $drawing = Drawing::first();

        $this->assertSame('Begane grond', $drawing->name);
        $this->assertSame(1, $drawing->width_px);
        $this->assertSame(1, $drawing->height_px);
        Storage::disk('public')->assertExists($drawing->storage_path);
    }

    public function test_scale_calibration_calculates_pixels_per_centimeter(): void
    {
        $drawing = Drawing::create([
            'name' => 'Test plan',
            'original_filename' => 'plan.png',
            'storage_path' => 'drawings/plan.png',
            'mime_type' => 'image/png',
            'width_px' => 600,
            'height_px' => 400,
        ]);

        $response = $this->postJson(route('drawings.calibration.store', $drawing), [
            'start_x' => 10,
            'start_y' => 20,
            'end_x' => 210,
            'end_y' => 20,
            'real_distance_cm' => 100,
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('calibration.pixelDistance', 200)
            ->assertJsonPath('calibration.pixelsPerCm', 2);
    }

    public function test_product_cannot_be_placed_without_scale(): void
    {
        $drawing = Drawing::create([
            'name' => 'Test plan',
            'original_filename' => 'plan.png',
            'storage_path' => 'drawings/plan.png',
            'mime_type' => 'image/png',
            'width_px' => 600,
            'height_px' => 400,
        ]);

        $product = Product::create([
            'name' => 'Router',
            'category' => 'Netwerk',
            'icon' => 'router',
            'default_width_cm' => 22,
            'default_height_cm' => 16,
            'description' => 'Netwerkapparaat.',
        ]);

        $this->postJson(route('drawings.placements.store', $drawing), [
            'product_id' => $product->id,
            'label' => 'Router',
            'x' => 120,
            'y' => 140,
            'width_cm' => 22,
            'height_cm' => 16,
        ])->assertUnprocessable();
    }

    public function test_product_can_be_placed_after_scale(): void
    {
        $drawing = Drawing::create([
            'name' => 'Test plan',
            'original_filename' => 'plan.png',
            'storage_path' => 'drawings/plan.png',
            'mime_type' => 'image/png',
            'width_px' => 600,
            'height_px' => 400,
        ]);

        $drawing->scaleCalibration()->create([
            'start_x' => 0,
            'start_y' => 0,
            'end_x' => 200,
            'end_y' => 0,
            'pixel_distance' => 200,
            'real_distance_cm' => 100,
            'pixels_per_cm' => 2,
            'calibrated_at' => now(),
        ]);

        $product = Product::create([
            'name' => 'Camera',
            'category' => 'Beveiliging',
            'icon' => 'camera',
            'default_width_cm' => 14,
            'default_height_cm' => 10,
            'unit_price' => 125.00,
            'description' => 'Camerapositie.',
        ]);

        $this->postJson(route('drawings.placements.store', $drawing), [
            'product_id' => $product->id,
            'label' => 'Camera entree',
            'x' => 120,
            'y' => 140,
            'width_cm' => 14,
            'height_cm' => 10,
            'rotation_degrees' => 45,
            'note' => 'Boven deur',
        ])
            ->assertCreated()
            ->assertJsonPath('placedProduct.label', 'Camera entree')
            ->assertJsonPath('placedProduct.unitPrice', 125);

        $this->assertDatabaseHas('placed_products', [
            'drawing_id' => $drawing->id,
            'product_id' => $product->id,
            'label' => 'Camera entree',
        ]);
    }
}
