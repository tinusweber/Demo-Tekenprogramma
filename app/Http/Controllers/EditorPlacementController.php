<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePlacedProductRequest;
use App\Http\Requests\UpdatePlacedProductRequest;
use App\Models\Drawing;
use App\Models\PlacedProduct;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class EditorPlacementController extends Controller
{
    public function store(StorePlacedProductRequest $request, Drawing $drawing): JsonResponse
    {
        if (! $drawing->scaleCalibration()->exists()) {
            throw ValidationException::withMessages([
                'scale' => 'Stel eerst de schaal in voordat je producten plaatst.',
            ]);
        }

        $data = $request->validated();
        $product = Product::findOrFail($data['product_id']);

        $placedProduct = $drawing->placedProducts()->create([
            'product_id' => $product->id,
            'label' => $data['label'] ?: $product->name,
            'x' => $data['x'],
            'y' => $data['y'],
            'width_cm' => $data['width_cm'],
            'height_cm' => $data['height_cm'],
            'rotation_degrees' => $data['rotation_degrees'] ?? 0,
            'note' => $data['note'] ?? null,
            'sort_order' => $drawing->placedProducts()->count() + 1,
        ]);

        return response()->json([
            'message' => 'Product geplaatst.',
            'placedProduct' => $this->placedProductPayload($placedProduct->load('product')),
        ], 201);
    }

    public function update(
        UpdatePlacedProductRequest $request,
        Drawing $drawing,
        PlacedProduct $placedProduct,
    ): JsonResponse {
        $this->ensurePlacementBelongsToDrawing($drawing, $placedProduct);

        $placedProduct->update($request->validated());

        return response()->json([
            'message' => 'Product opgeslagen.',
            'placedProduct' => $this->placedProductPayload($placedProduct->load('product')),
        ]);
    }

    public function destroy(Drawing $drawing, PlacedProduct $placedProduct): JsonResponse
    {
        $this->ensurePlacementBelongsToDrawing($drawing, $placedProduct);
        $placedProduct->delete();

        return response()->json([
            'message' => 'Product verwijderd.',
        ]);
    }

    private function ensurePlacementBelongsToDrawing(Drawing $drawing, PlacedProduct $placedProduct): void
    {
        abort_unless($placedProduct->drawing_id === $drawing->id, 404);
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
