<?php

namespace Tests\Unit\Requests\Posts;

use App\Http\Requests\Posts\StorePostRequest;
use App\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StorePostRequestTest extends TestCase
{
    /**
     * Test that valid data passes validation
     */
    public function test_valid_data_passes_validation(): void
    {
        $request = new StorePostRequest();
        
        $validData = [
            'body' => 'This is a valid post content',
            'status' => PostStatus::ACTIVE->value
        ];

        $validator = Validator::make($validData, $request->rules());

        $this->assertTrue($validator->passes());
    }

    /**
     * Test that body is required
     */
    public function test_body_is_required(): void
    {
        $request = new StorePostRequest();
        
        $invalidData = [
            'status' => PostStatus::DRAFT->value
            // body is missing
        ];

        $validator = Validator::make($invalidData, $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('body', $validator->errors()->toArray());
    }

    /**
     * Test that body must be a string
     */
    public function test_body_must_be_string(): void
    {
        $request = new StorePostRequest();
        
        $invalidData = [
            'body' => 123, // not a string
            'status' => PostStatus::DRAFT->value
        ];

        $validator = Validator::make($invalidData, $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('body', $validator->errors()->toArray());
    }

    /**
     * Test that status must be valid enum value
     */
    public function test_status_must_be_valid_enum(): void
    {
        $request = new StorePostRequest();
        
        $invalidData = [
            'body' => 'Valid content',
            'status' => 'invalid_status'
        ];

        $validator = Validator::make($invalidData, $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('status', $validator->errors()->toArray());
    }

    /**
     * Test that status is optional (should default)
     */
    public function test_status_is_optional(): void
    {
        $request = new StorePostRequest();
        
        $validData = [
            'body' => 'Valid content without status'
            // status is missing, should be optional
        ];

        $validator = Validator::make($validData, $request->rules());

        $this->assertTrue($validator->passes());
    }

    /**
     * Test all valid status values
     */
    public function test_all_valid_status_values_pass(): void
    {
        $request = new StorePostRequest();
        
        foreach (PostStatus::values() as $status) {
            $validData = [
                'body' => 'Valid content',
                'status' => $status
            ];

            $validator = Validator::make($validData, $request->rules());

            $this->assertTrue($validator->passes(), "Status '{$status}' should be valid");
        }
    }

    /**
     * Test authorize method returns true
     */
    public function test_authorize_returns_true(): void
    {
        $request = new StorePostRequest();
        
        $this->assertTrue($request->authorize());
    }
}
