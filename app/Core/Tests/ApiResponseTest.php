<?php

namespace App\Core\Tests;

use App\Core\Traits\ApiResponse;

class ApiResponseTest
{
    use ApiResponse;

    /**
     * Test success response
     */
    public function testSuccessResponse()
    {
        $response = $this->success(['id' => 1, 'name' => 'John'], 'Data retrieved');
        
        return $response;
    }

    /**
     * Test error response
     */
    public function testErrorResponse()
    {
        $response = $this->error('Something went wrong', 400, ['field' => 'Error message']);
        
        return $response;
    }

    /**
     * Test validation error response
     */
    public function testValidationError()
    {
        $errors = [
            'email' => ['The email field is required.'],
            'password' => ['The password field is required.'],
        ];
        
        $response = $this->validationError($errors);
        
        return $response;
    }

    /**
     * Test created response
     */
    public function testCreatedResponse()
    {
        $response = $this->created(['id' => 1, 'name' => 'John'], 'Employee created successfully');
        
        return $response;
    }
}
