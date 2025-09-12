<?php

namespace Acme\MobileApiBundle\Tests\Controller\Api;

use Acme\MobileApiBundle\Controller\Api\UserRegistrationController;
use Acme\MobileApiBundle\Service\UserRegistrationService;
use Symfony\Component\HttpFoundation\Request;
use PHPUnit\Framework\TestCase;

class UserRegistrationControllerTest extends TestCase
{
    private UserRegistrationController $controller;
    private UserRegistrationService $userRegistrationService;

    protected function setUp(): void
    {
        $this->userRegistrationService = $this->createMock(UserRegistrationService::class);
        $this->controller = new UserRegistrationController($this->userRegistrationService);
    }

    public function testRegisterWithValidData(): void
    {
        $requestData = [
            'email' => 'test@example.com',
            'password' => 'password123',
            'firstName' => 'John',
            'lastName' => 'Doe'
        ];

        $request = new Request([], [], [], [], [], [], json_encode($requestData));

        $expectedResult = [
            'success' => true,
            'message' => 'User registered successfully',
            'data' => [
                'id' => 123,
                'email' => 'test@example.com',
                'firstName' => 'John',
                'lastName' => 'Doe',
                'enabled' => true
            ],
            'status_code' => 201
        ];

        $this->userRegistrationService->expects($this->once())
            ->method('registerUser')
            ->with($requestData)
            ->willReturn($expectedResult);

        $response = $this->controller->register($request);

        $this->assertEquals(201, $response->getStatusCode());
        $responseData = json_decode($response->getContent(), true);
        $this->assertTrue($responseData['success']);
        $this->assertEquals('User registered successfully', $responseData['message']);
    }

    public function testRegisterWithExistingEmail(): void
    {
        $requestData = [
            'email' => 'existing@example.com',
            'password' => 'password123',
            'firstName' => 'John',
            'lastName' => 'Doe'
        ];

        $request = new Request([], [], [], [], [], [], json_encode($requestData));

        $expectedResult = [
            'success' => false,
            'message' => 'Email already exists',
            'status_code' => 409
        ];

        $this->userRegistrationService->expects($this->once())
            ->method('registerUser')
            ->with($requestData)
            ->willReturn($expectedResult);

        $response = $this->controller->register($request);

        $this->assertEquals(409, $response->getStatusCode());
        $responseData = json_decode($response->getContent(), true);
        $this->assertFalse($responseData['success']);
        $this->assertEquals('Email already exists', $responseData['message']);
    }

    public function testRegisterWithInvalidEmail(): void
    {
        $requestData = [
            'email' => 'invalid-email',
            'password' => 'password123',
            'firstName' => 'John',
            'lastName' => 'Doe'
        ];

        $request = new Request([], [], [], [], [], [], json_encode($requestData));

        $expectedResult = [
            'success' => false,
            'message' => 'Invalid email format',
            'status_code' => 400
        ];

        $this->userRegistrationService->expects($this->once())
            ->method('registerUser')
            ->with($requestData)
            ->willReturn($expectedResult);

        $response = $this->controller->register($request);

        $this->assertEquals(400, $response->getStatusCode());
        $responseData = json_decode($response->getContent(), true);
        $this->assertFalse($responseData['success']);
        $this->assertEquals('Invalid email format', $responseData['message']);
    }

    public function testRegisterWithShortPassword(): void
    {
        $requestData = [
            'email' => 'test@example.com',
            'password' => '123',
            'firstName' => 'John',
            'lastName' => 'Doe'
        ];

        $request = new Request([], [], [], [], [], [], json_encode($requestData));

        $expectedResult = [
            'success' => false,
            'message' => 'Password must be at least 6 characters long',
            'status_code' => 400
        ];

        $this->userRegistrationService->expects($this->once())
            ->method('registerUser')
            ->with($requestData)
            ->willReturn($expectedResult);

        $response = $this->controller->register($request);

        $this->assertEquals(400, $response->getStatusCode());
        $responseData = json_decode($response->getContent(), true);
        $this->assertFalse($responseData['success']);
        $this->assertEquals('Password must be at least 6 characters long', $responseData['message']);
    }
}