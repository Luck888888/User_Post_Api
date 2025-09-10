<?php

namespace Tests\Unit\Requests\Comments;

use App\Http\Requests\Comments\StoreCommentRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StoreCommentRequestTest extends TestCase
{
    /**
     * Test that valid data passes validation
     */
    public function test_valid_data_passes_validation(): void
    {
        $request = new StoreCommentRequest();

        $validData = [
            'body' => 'This is a valid comment'
        ];

        $validator = Validator::make($validData, $request->rules());

        $this->assertTrue($validator->passes());
    }

    /**
     * Test that body is required
     */
    public function test_body_is_required(): void
    {
        $request = new StoreCommentRequest();

        $invalidData = [];

        $validator = Validator::make($invalidData, $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('body', $validator->errors()->toArray());
    }

    /**
     * Test that body must be a string
     */
    public function test_body_must_be_string(): void
    {
        $request = new StoreCommentRequest();

        $invalidData = [
            'body' => 123 // not a string
        ];

        $validator = Validator::make($invalidData, $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('body', $validator->errors()->toArray());
    }

    /**
     * Test that body must have minimum 1 character
     */
    public function test_body_minimum_length(): void
    {
        $request = new StoreCommentRequest();

        $invalidData = [
            'body' => '' // empty string
        ];

        $validator = Validator::make($invalidData, $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('body', $validator->errors()->toArray());
    }

    /**
     * Test authorize method returns true
     */
    public function test_authorize_returns_true(): void
    {
        $request = new StoreCommentRequest();

        $this->assertTrue($request->authorize());
    }

    /**
     * Test custom error messages
     */
    public function test_custom_error_messages(): void
    {
        $request = new StoreCommentRequest();

        $validator = Validator::make([], $request->rules(), $request->messages());
        $this->assertTrue($validator->fails());
        $this->assertEquals('Comment content is required', $validator->errors()->first('body'));

        $validator = Validator::make(['body' => ''], $request->rules(), $request->messages());
        $this->assertTrue($validator->fails());
        $this->assertEquals('Comment content is required', $validator->errors()->first('body'));
    }
}
