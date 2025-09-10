<?php

namespace Tests\Unit\Requests\Comments;

use App\Http\Requests\Comments\UpdateCommentRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class UpdateCommentRequestTest extends TestCase
{
    /**
     * Test that valid data passes validation
     */
    public function test_valid_data_passes_validation(): void
    {
        $request = new UpdateCommentRequest();

        $validData = [
            'body' => 'This is an updated comment'
        ];
        $validator = Validator::make($validData, $request->rules());

        $this->assertTrue($validator->passes());
    }

    /**
     * Test that empty data passes validation (body is optional for update)
     */
    public function test_empty_data_passes_validation(): void
    {
        $request = new UpdateCommentRequest();

        $validData = [];

        $validator = Validator::make($validData, $request->rules());

        $this->assertTrue($validator->passes());
    }

    /**
     * Test that body must be a string when provided
     */
    public function test_body_must_be_string_when_provided(): void
    {
        $request = new UpdateCommentRequest();

        $invalidData = [
            'body' => 123
        ];
        $validator = Validator::make($invalidData, $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('body', $validator->errors()->toArray());
    }


    /**
     * Test that body cannot exceed 1000 characters
     */
    public function test_body_maximum_length(): void
    {
        $request = new UpdateCommentRequest();

        $invalidData = [
            'body' => str_repeat('a', 1001)
        ];
        $validator = Validator::make($invalidData, $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('body', $validator->errors()->toArray());
    }

    /**
     * Test that body with exactly 1000 characters passes
     */
    public function test_body_exactly_maximum_length_passes(): void
    {
        $request = new UpdateCommentRequest();

        $validData = [
            'body' => str_repeat('a', 1000)
        ];
        $validator = Validator::make($validData, $request->rules());

        $this->assertTrue($validator->passes());
    }

    /**
     * Test authorize method returns true
     */
    public function test_authorize_returns_true(): void
    {
        $request = new UpdateCommentRequest();

        $this->assertTrue($request->authorize());
    }

    /**
     * Test custom error messages
     */
    public function test_custom_error_messages(): void
    {
        $request = new UpdateCommentRequest();

        // Test maximum length message
        $validator = Validator::make(['body' => str_repeat('a', 1001)], $request->rules(), $request->messages());
        $this->assertTrue($validator->fails());
        $this->assertEquals('Comment cannot exceed 1000 characters', $validator->errors()->first('body'));
    }
}
