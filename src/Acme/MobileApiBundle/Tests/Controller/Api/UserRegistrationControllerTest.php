<?php

namespace Acme\MobileApiBundle\Tests\Controller\Api;

use Acme\MobileApiBundle\Controller\Api\UserRegistrationController;
use Oro\Bundle\UserBundle\Entity\User;
use Oro\Bundle\UserBundle\Entity\UserManager;
use Oro\Bundle\SecurityBundle\Encoder\MessageDigestPasswordEncoder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Validator\ConstraintViolationList;
use PHPUnit\Framework\TestCase;

class UserRegistrationControllerTest extends TestCase
{
    private UserRegistrationController $controller;
    private EntityManagerInterface $entityManager;
    private UserManager $userManager;
    private MessageDigestPasswordEncoder $passwordEncoder;
    private ValidatorInterface $validator;

    protected function setUp(): void
    {
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->userManager = $this->createMock(UserManager::class);
        $this->passwordEncoder = $this->createMock(MessageDigestPasswordEncoder::class);
        $this->validator = $this->createMock(ValidatorInterface::class);

        $this->controller = new UserRegistrationController(
            $this->entityManager,
            $this->userManager,
            $this->passwordEncoder,
            $this->validator
        );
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

        $this->userManager->expects($this->once())
            ->method('findUserByEmail')
            ->with('test@example.com')
            ->willReturn(null);

        $this->passwordEncoder->expects($this->once())
            ->method('encodePassword')
            ->willReturn('encoded_password');

        $this->validator->expects($this->once())
            ->method('validate')
            ->willReturn(new ConstraintViolationList());

        $this->entityManager->expects($this->once())
            ->method('persist');
        $this->entityManager->expects($this->once())
            ->method('flush');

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

        $existingUser = new User();
        $this->userManager->expects($this->once())
            ->method('findUserByEmail')
            ->with('existing@example.com')
            ->willReturn($existingUser);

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

        $response = $this->controller->register($request);

        $this->assertEquals(400, $response->getStatusCode());
        $responseData = json_decode($response->getContent(), true);
        $this->assertFalse($responseData['success']);
        $this->assertEquals('Password must be at least 6 characters long', $responseData['message']);
    }
}