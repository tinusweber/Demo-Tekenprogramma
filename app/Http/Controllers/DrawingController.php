<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDrawingRequest;
use App\Models\Drawing;
use App\Models\PlacedProduct;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DrawingController extends Controller
{
    public function index(): View
    {
        $drawings = Drawing::query()
            ->with('scaleCalibration')
            ->withCount('placedProducts')
            ->latest()
            ->get();

        return view('drawings.index', [
            'drawings' => $drawings,
            'productCount' => Product::query()->where('is_active', true)->count(),
        ]);
    }

    public function create(): View
    {
        return view('drawings.create');
    }

    public function store(StoreDrawingRequest $request): RedirectResponse
    {
        $uploadedFile = $request->file('drawing');
        $path = $uploadedFile->store('drawings', 'public');
        [$width, $height] = getimagesize($uploadedFile->getRealPath()) ?: [null, null];

        $drawing = Drawing::create([
            'name' => $request->string('name')->toString(),
            'original_filename' => $uploadedFile->getClientOriginalName(),
            'storage_path' => $path,
            'mime_type' => $uploadedFile->getMimeType() ?: 'application/octet-stream',
            'width_px' => $width,
            'height_px' => $height,
            'description' => $request->string('description')->toString() ?: null,
        ]);

        return redirect()
            ->route('drawings.show', $drawing)
            ->with('status', 'Upload gelukt. De tekening staat klaar in de editor.');
    }

    public function show(Drawing $drawing): View
    {
        $drawing->load(['scaleCalibration', 'placedProducts.product']);

        $products = Product::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('drawings.show', [
            'drawing' => $drawing,
            'products' => $products,
            'editorPayload' => $this->editorPayload($drawing, $products),
        ]);
    }

    private function editorPayload(Drawing $drawing, Collection $products): array
    {
        return [
            'drawing' => [
                'id' => $drawing->id,
                'name' => $drawing->name,
                'imageUrl' => $drawing->imageUrl(),
                'widthPx' => $drawing->width_px,
                'heightPx' => $drawing->height_px,
            ],
            'routes' => [
                'calibration' => route('drawings.calibration.store', $drawing, false),
                'placements' => route('drawings.placements.store', $drawing, false),
                'placementsBase' => "/drawings/{$drawing->id}/placements",
            ],
            'products' => $products->map(fn (Product $product) => [
                'id' => $product->id,
                'name' => $product->name,
                'category' => $product->category,
                'icon' => $product->icon,
                'defaultWidthCm' => $product->default_width_cm,
                'defaultHeightCm' => $product->default_height_cm,
                'unitPrice' => $product->unit_price ?? 0,
                'description' => $product->description,
            ])->values(),
            'placedProducts' => $drawing->placedProducts
                ->map(fn (PlacedProduct $placedProduct) => $this->placedProductPayload($placedProduct))
                ->values(),
            'calibration' => $drawing->scaleCalibration ? [
                'id' => $drawing->scaleCalibration->id,
                'startX' => $drawing->scaleCalibration->start_x,
                'startY' => $drawing->scaleCalibration->start_y,
                'endX' => $drawing->scaleCalibration->end_x,
                'endY' => $drawing->scaleCalibration->end_y,
                'pixelDistance' => $drawing->scaleCalibration->pixel_distance,
                'realDistanceCm' => $drawing->scaleCalibration->real_distance_cm,
                'pixelsPerCm' => $drawing->scaleCalibration->pixels_per_cm,
            ] : null,
        ];
    }

    private function placedProductPayload(PlacedProduct $placedProduct): array
    {
        return [
            'id' => $placedProduct->id,
            'productId' => $placedProduct->product_id,
            'productName' => $placedProduct->product?->name,
            'category' => $placedProduct->product?->category,
            'icon' => $placedProduct->product?->icon ?? 'box',
            'unitPrice' => $placedProduct->product?->unit_price ?? 0,
            'label' => $placedProduct->label,
            'x' => $placedProduct->x,
            'y' => $placedProduct->y,
            'widthCm' => $placedProduct->width_cm,
            'heightCm' => $placedProduct->height_cm,
            'rotationDegrees' => $placedProduct->rotation_degrees,
            'note' => $placedProduct->note,
        ];
    }
}
