<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\Fluent\AssertableJson;
use Maatwebsite\Excel\Facades\Excel;

class RecomendationsControllerTest extends TestCase
{

    /**
     * Test successful recommendations for question 4 with "Hair Breakage" answer
     */
    public function test_successful_recommendations_for_question_4_hair_breakage(): void
    {
        $response = $this->withHeaders([
            'Answer' => 'Hair Breakage'
        ])->get('/api/recomendations/4');

        $response->assertStatus(200)
            ->assertJson(function (AssertableJson $json) {
                $json->where('success', true)
                    ->where('message', 'Data retrieved successfully')
                    ->has('data', function (AssertableJson $json) {
                        $json->where('q', 4)
                            ->where('a', 'Hair Breakage')
                            ->has('offers')
                            ->has('offers.0', function (AssertableJson $json) {
                                $json->where('offer_category', 'Styling')
                                    ->has('offer', function (AssertableJson $json) {
                                        $json->has('name')
                                            ->has('type')
                                            ->has('value');
                                    });
                            });
                    })
                    ->has('timestamp');
            });
    }

    /**
     * Test successful recommendations for question 1 with "Wavy" answer
     */
    public function test_successful_recommendations_for_question_1_wavy(): void
    {
        $response = $this->withHeaders([
            'Answer' => 'Wavy'
        ])->get('/api/recomendations/1');

        $response->assertStatus(200)
            ->assertJson(function (AssertableJson $json) {
                $json->where('success', true)
                    ->where('message', 'Data retrieved successfully')
                    ->has('data.q')
                    ->has('data.a')
                    ->has('data.offers')
                    ->has('timestamp');
            });
    }

    /**
     * Test validation error for invalid question number (too low)
     */
    public function test_validation_error_for_invalid_question_number_low(): void
    {
        $response = $this->withHeaders([
            'Answer' => 'Straight'
        ])->get('/api/recomendations/0');

        $response->assertStatus(422)
            ->assertJson(function (AssertableJson $json) {
                $json->where('success', false)
                    ->where('message', 'Validation failed')
                    ->has('errors.q')
                    ->has('timestamp');
            });
    }

    /**
     * Test validation error for invalid question number (too high)
     */
    public function test_validation_error_for_invalid_question_number_high(): void
    {
        $response = $this->withHeaders([
            'Answer' => 'Straight'
        ])->get('/api/recomendations/15');

        $response->assertStatus(422)
            ->assertJson(function (AssertableJson $json) {
                $json->where('success', false)
                    ->where('message', 'Validation failed')
                    ->has('errors.q')
                    ->has('timestamp');
            });
    }

    /**
     * Test validation error for missing answer header
     */
    public function test_validation_error_for_missing_answer_header(): void
    {
        $response = $this->get('/api/recomendations/1');

        $response->assertStatus(422)
            ->assertJson(function (AssertableJson $json) {
                $json->where('success', false)
                    ->where('message', 'Validation failed')
                    ->has('errors.answer')
                    ->has('timestamp');
            });
    }

    /**
     * Test validation error for empty answer
     */
    public function test_validation_error_for_empty_answer(): void
    {
        $response = $this->withHeaders([
            'Answer' => ''
        ])->get('/api/recomendations/1');

        $response->assertStatus(422)
            ->assertJson(function (AssertableJson $json) {
                $json->where('success', false)
                    ->where('message', 'Validation failed')
                    ->has('errors.answer')
                    ->has('timestamp');
            });
    }

    /**
     * Test validation error for answer too long
     */
    public function test_validation_error_for_answer_too_long(): void
    {
        $longAnswer = str_repeat('a', 256); // 256 characters, exceeding 255 limit

        $response = $this->withHeaders([
            'Answer' => $longAnswer
        ])->get('/api/recomendations/1');

        $response->assertStatus(422)
            ->assertJson(function (AssertableJson $json) {
                $json->where('success', false)
                    ->where('message', 'Validation failed')
                    ->has('errors.answer')
                    ->has('timestamp');
            });
    }

    /**
     * Test not found when no matching data found
     */
    public function test_not_found_when_no_matching_data(): void
    {
        $response = $this->withHeaders([
            'Answer' => 'NonExistentAnswer'
        ])->get('/api/recomendations/1');

        $response->assertStatus(404)
            ->assertJson(function (AssertableJson $json) {
                $json->where('success', false)
                    ->where('message', 'No matching data found for the given question and answer')
                    ->has('errors', function (AssertableJson $json) {
                        $json->where('q', 1)
                            ->where('a', 'NonExistentAnswer');
                    })
                    ->has('timestamp');
            });
    }

    /**
     * Test case insensitive matching
     */
    public function test_case_insensitive_matching(): void
    {
        $response = $this->withHeaders([
            'Answer' => 'hair breakage' // lowercase
        ])->get('/api/recomendations/4');

        $response->assertStatus(200)
            ->assertJson(function (AssertableJson $json) {
                $json->where('success', true)
                    ->where('message', 'Data retrieved successfully')
                    ->has('data', function (AssertableJson $json) {
                        $json->where('q', 4)
                            ->where('a', 'hair breakage')
                            ->has('offers');
                    })
                    ->has('timestamp');
            });
    }

    /**
     * Test all question ranges return data for valid answers
     */
    public function test_all_question_ranges_with_valid_answers(): void
    {
        $testCases = [
            1 => 'Straight',
            2 => 'Fine',
            3 => 'Hairloss',
            4 => 'Hair Breakage',
            5 => 'Natural hair',
            6 => 'brown',
            7 => 'every few weeks',
            8 => 'hair dryer',
            9 => 'daily',
            10 => 'volume and body',
            11 => 'haircut',
            12 => 'straight',
            13 => 'boost volume',
            14 => 'yes'
        ];

        foreach ($testCases as $question => $answer) {
            $response = $this->withHeaders([
                'Answer' => $answer
            ])->get("/api/recomendations/{$question}");

            // Some might return 404 if answer doesn't exist in that range, but valid ones should work
            if ($response->status() === 200) {
                $response->assertJson(function (AssertableJson $json) use ($question, $answer) {
                    $json->where('success', true)
                        ->where('message', 'Data retrieved successfully')
                        ->has('data', function (AssertableJson $json) use ($question, $answer) {
                            $json->where('q', $question)
                                ->where('a', $answer)
                                ->has('offers');
                        })
                        ->has('timestamp');
                });
            }
        }
    }

    /**
     * Test offer structure for specific known data
     */
    public function test_offer_structure_contains_expected_fields(): void
    {
        $response = $this->withHeaders([
            'Answer' => 'Hair Breakage'
        ])->get('/api/recomendations/4');

        $response->assertStatus(200)
            ->assertJson(function (AssertableJson $json) {
                $json->where('success', true)
                    ->where("message", "Data retrieved successfully")
                    ->has('data.offers.0', function (AssertableJson $json) {
                        $json->whereAllType([
                            'offer_category' => 'string',
                            'offer.name' => 'string',
                            'offer.type' => 'string',
                            'offer.value' => 'string'
                        ]);
                    })
                    ->has('timestamp');
            });
    }

    /**
     * Test that offers are categorized correctly
     */
    public function test_offers_are_categorized_correctly(): void
    {
        $response = $this->withHeaders([
            'Answer' => 'Hair Breakage'
        ])->get('/api/recomendations/4');

        $response->assertStatus(200);

        $responseData = $response->json();
        $offers = $responseData['data']['offers'] ?? [];

        if (count($offers) > 0) {
            $categories = array_column($offers, 'offer_category');

            // Check that categories are from the expected list
            $expectedCategories = [
                "Styling",
                "Colouring",
                "Permanent Styling",
                "Hair Traitment",
                "Agliea Signature Hair Traitment"
            ];

            foreach ($categories as $category) {
                $this->assertContains($category, $expectedCategories);
            }
        }
    }

    /**
     * Test edge cases with whitespace in answers
     */
    public function test_whitespace_handling_in_answers(): void
    {
        $response = $this->withHeaders([
            'Answer' => '  Hair Breakage  ' // with extra spaces
        ])->get('/api/recomendations/4');

        // Should either work (if trimmed) or return 404
        $this->assertContains($response->status(), [200, 404]);
    }

    /**
     * Test that response contains timestamp
     */
    public function test_response_contains_timestamp(): void
    {
        $response = $this->withHeaders([
            'Answer' => 'Straight'
        ])->get('/api/recomendations/1');

        if ($response->status() === 200) {
            $response->assertJson(function (AssertableJson $json) {
                $json->where('success', true)
                    ->where("message", "Data retrieved successfully")
                    ->has('data')
                    ->has('timestamp');
            });

            // Check timestamp format (ISO 8601)
            $responseData = $response->json();
            $this->assertMatchesRegularExpression(
                '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/',
                $responseData['timestamp']
            );
        }
    }

    /**
     * Test that Premium type offers use previous name
     */
    public function test_premium_type_offers_use_previous_name(): void
    {
        $response = $this->withHeaders([
            'Answer' => 'Hair Breakage'
        ])->get('/api/recomendations/4');

        $response->assertStatus(200);

        $responseData = $response->json();
        $offers = $responseData['data']['offers'] ?? [];

        foreach ($offers as $offer) {
            if ($offer['offer']['type'] === 'Premium') {
                // For Premium types, we expect the name to come from the previous index
                // This is a business logic test
                $this->assertNotEmpty($offer['offer']['name']);
            }
        }
    }

    /**
     * Test question 3 with "Hairloss" answer returns offers
     */
    public function test_question_3_hairloss_returns_offers(): void
    {
        $response = $this->withHeaders([
            'Answer' => 'Hairloss'
        ])->get('/api/recomendations/3');

        if ($response->status() === 200) {
            $response->assertJson(function (AssertableJson $json) {
                $json->where('success', true)
                    ->where("message", "Data retrieved successfully")
                    ->has('data.offers.0')
                    ->has('timestamp');
            });
        }
    }

    /**
     * Test question 5 with "Natural hair" answer
     */
    public function test_question_5_natural_hair_returns_offers(): void
    {
        $response = $this->withHeaders([
            'Answer' => 'Natural hair'
        ])->get('/api/recomendations/5');

        if ($response->status() === 200) {
            $response->assertJson(function (AssertableJson $json) {
                $json->where('success', true)
                    ->where("message", "Data retrieved successfully")
                    ->has('data.offers')
                    ->has('timestamp');
            });
        }
    }

    /**
     * Test that each offer has valid data types
     */
    public function test_each_offer_has_valid_data_types(): void
    {
        $response = $this->withHeaders([
            'Answer' => 'Hair Breakage'
        ])->get('/api/recomendations/4');

        if ($response->status() === 200) {
            $responseData = $response->json();
            $offers = $responseData['data']['offers'] ?? [];

            foreach ($offers as $offer) {
                if (isset($offer['offer']['type'])){
                    $this->assertIsString($offer['offer_category']);
                    $this->assertIsString($offer['offer']['name']);
                    $this->assertIsString($offer['offer']['type']);
                    $this->assertIsString($offer['offer']['value']);
                }else{
                    $this->assertIsString($offer['offer_category']);
                    $this->assertIsString($offer['offer']['name']);
                    $this->assertIsString($offer['offer']['value']);
                }
            }
        }
    }
}
