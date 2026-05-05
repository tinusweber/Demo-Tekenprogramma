<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreScaleCalibrationRequest;
use App\Models\Drawing;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class ScaleCalibrationController extends Controller
{
    public function store(StoreScaleCalibrationRequest $request, Drawing $drawing): JsonResponse
    {
        $data = $request->validated();
        $pixelDistance = sqrt(
            (($data['end_x'] - $data['start_x']) ** 2)
            + (($data['end_y'] - $data['start_y']) ** 2)
        );

        if ($pixelDistance < 4) {
            throw ValidationException::withMessages([
                'calibration' => 'De kalibratielijn is te kort om betrouwbaar te gebruiken.',
            ]);
        }

        // Pixels per centimeter is the central scale factor. Products store real
        // centimeter sizes; the canvas converts them to drawing pixels with this value.
        $pixelsPerCm = $pixelDistance / (float) $data['real_distance_cm'];

        $calibration = $drawing->scaleCalibration()->updateOrCreate(
            ['drawing_id' => $drawing->id],
            [
                'start_x' => $data['start_x'],
                'start_y' => $data['start_y'],
                'end_x' => $data['end_x'],
                'end_y' => $data['end_y'],
                'pixel_distance' => $pixelDistance,
                'real_distance_cm' => $data['real_distance_cm'],
                'pixels_per_cm' => $pixelsPerCm,
                'calibrated_at' => now(),
            ],
        );

        return response()->json([
            'message' => 'Schaal ingesteld.',
            'calibration' => [
                'id' => $calibration->id,
                'startX' => $calibration->start_x,
                'startY' => $calibration->start_y,
                'endX' => $calibration->end_x,
                'endY' => $calibration->end_y,
                'pixelDistance' => $calibration->pixel_distance,
                'realDistanceCm' => $calibration->real_distance_cm,
                'pixelsPerCm' => $calibration->pixels_per_cm,
            ],
        ]);
    }
}
