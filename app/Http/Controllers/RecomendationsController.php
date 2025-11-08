<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Validator;

/**
 * @OA\Info(
 *     title="Hair Solution API",
 *     version="1.0.0",
 *     description="API for retrieving product/services recommendations based on user answers"
 * )
 * @OA\Schema(
 *     schema="RecommendationResponse",
 *     type="object",
 *     @OA\Property(property="success", type="boolean", example=true),
 *     @OA\Property(property="message", type="string", example="Data retrieved successfully"),
 *     @OA\Property(
 *         property="data",
 *         type="object",
 *         @OA\Property(property="q", type="integer", example=1),
 *         @OA\Property(property="a", type="string", example="user answer"),
 *         @OA\Property(
 *             property="offers",
 *             type="array",
 *             @OA\Items(
 *                 type="object",
 *                 @OA\Property(property="offer_category", type="string", example="Styling"),
 *                 @OA\Property(
 *                     property="offer",
 *                     type="object",
 *                     @OA\Property(property="name", type="string", example="Product Name"),
 *                     @OA\Property(property="type", type="string", example="Premium"),
 *                     @OA\Property(property="value", type="string", example="Product Value")
 *                 )
 *             )
 *         )
 *     ),
 *     @OA\Property(property="timestamp", type="string", format="date-time")
 * )
 * 
 * @OA\Schema(
 *     schema="ErrorResponse",
 *     type="object",
 *     @OA\Property(property="success", type="boolean", example=false),
 *     @OA\Property(property="message", type="string", example="Error message"),
 *     @OA\Property(property="errors", type="object", example={"field": {"Error message"}}),
 *     @OA\Property(property="timestamp", type="string", format="date-time")
 * )
 */
class RecomendationsController extends Controller
{
    private array $questions_range = [
        1 => [8, 11],
        2 => [12, 14],
        3 => [15, 20],
        4 => [21, 27],
        5 => [28, 31],
        6 => [32, 36],
        7 => [37, 41],
        8 => [42, 46],
        9 => [47, 51],
        10 => [52, 57],
        11 => [58, 62],
        12 => [63, 67],
        13 => [68, 73],
        14 => [74, 75]
    ];

    private array $categories = [
        [3, 12, "Styling"],
        [13, 17, "Colouring"],
        [18, 23, "Permanent Styling"],
        [24, 28, "Hair Traitment"],
        [29, 30, "Agliea Signature Hair Traitment"]
    ];

    /**
     * @OA\Get(
     *     path="/api/recomendations/{q}",
     *     summary="Get recommendations",
     *     operationId="getRecommendations",
     *     tags={"Recommendations"},
     *     @OA\Parameter(name="q", in="path", required=true, @OA\Schema(type="integer", minimum=1, maximum=14)),
     *     @OA\Parameter(name="Answer", in="header", required=true, @OA\Schema(type="string", maxLength=255)),
     *     @OA\Response(response=200, description="Success", @OA\JsonContent(ref="#/components/schemas/RecommendationResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=500, description="Server error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function recomendations(int $q, Request $request)
    {
        // Validate input
        if ($errorResponse = $this->validateInput($q, $request)) {
            return $errorResponse;
        }
        
        $a = $request->header('Answer');

        $dataResult = $this->loadExcelData();
        if ($dataResult instanceof JsonResponse) {
            return $dataResult;
        }

        $data = $dataResult;

        // Find matching row
        $row = $this->findMatchingRow($q, $a, $data);
        if (empty($row)) {
            return $this->errorResponse('No matching data found for the given question and answer', 404, [
                "q" => $q,
                "a" => $a
            ]);
        }

        // Generate offers
        $offers = $this->generateOffers($row, $data);

        return $this->successResponse([
            "q" => $q,
            "a" => $a,
            "offers" => $offers,
        ]);
    }

    private function validateInput(int $q, Request $request): ?JsonResponse
    {
        $validator = Validator::make([
            'q' => $q,
            'answer' => $request->header('Answer')
        ], [
            'q' => 'required|integer|between:1,14',
            'answer' => 'required|string|max:255'
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation failed', 422, $validator->errors());
        }

        return null;
    }

    private function loadExcelData(): array|JsonResponse
    {
        try {
            $filePath = storage_path('app/Files/pemilihan_produk.xlsx');

            if (!file_exists($filePath)) {
                throw new \Exception('Data file not found');
            }

            $data = Excel::toArray([], $filePath);

            if (empty($data) || empty($data[0])) {
                throw new \Exception('Excel file is empty or invalid format');
            }

            return $data;
        } catch (\Exception $e) {
            return $this->errorResponse('Server error: ' . $e->getMessage(), 500);
        }
    }

    private function findMatchingRow(int $q, string $answer, array $data): array
    {
        if (!isset($this->questions_range[$q])) {
            return [];
        }

        [$start, $end] = $this->questions_range[$q];

        if (!isset($data[0][$start]) || !isset($data[0][$end])) {
            return [];
        }


        for ($i = $start; $i <= $end; $i++) {
            if (isset($data[0][$i][2]) && !strcasecmp(trim($answer), trim($data[0][$i][2]))) {
                return $data[0][$i];
            }
        }

        return [];
    }

    private function generateOffers(array $row, array $data): array
    {
        $offers = [];

        if (!isset($data[0][6]) || !isset($data[0][7])) {
            return $offers;
        }

        for ($i = 0; $i <= 30; $i++) {
            if (!isset($row[$i])) continue;

            foreach ($this->categories as [$start, $end, $category]) {
                if ($i >= $start && $i <= $end) {
                    // createOffer

                    $name = $data[0][6][$i];
                    $type = $data[0][7][$i];
                    if ($type == "Premium" && isset($data[0][6][$i - 1])) {
                        $name = $data[0][6][$i - 1];
                    }

                    $offers[] = [
                        "offer_category" => $category,
                        "offer" => [
                            "name" => $name,
                            "type" => $type,
                            "value" => $row[$i]
                        ]
                    ];

                    break;
                }
            }
        }

        return $offers;
    }

    private function successResponse(array $data): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Data retrieved successfully',
            'data' => $data,
            'timestamp' => now()->toDateTimeString()
        ]);
    }

    private function errorResponse(string $message, int $code = 400, mixed $errors = null): JsonResponse
    {
        $response = [
            'success' => false,
            'message' => $message,
            'timestamp' => now()->toDateTimeString()
        ];

        if ($errors) {
            $response['errors'] = $errors;
        }

        return response()->json($response, $code);
    }
}
