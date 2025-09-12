<?php

namespace Acme\MobileApiBundle\Tests\Service;

use Acme\MobileApiBundle\Service\UserRegistrationService;
use Oro\Bundle\UserBundle\Entity\User;
use Oro\Bundle\UserBundle\Entity\UserManager;
use Oro\Bundle\SecurityBundle\Encoder\MessageDigestPasswordEncoder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Validator\ConstraintViolationList;
use PHPUnit\Framework\TestCase;

class UserRegistrationServiceTest extends TestCase
{
    private UserRegistrationService $service;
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

        $this->service = new UserRegistrationService(
            $this->entityManager,
            $this->userManager,
            $this->passwordEncoder,
            $this->validator
        );
    }

    public function testRegisterUserWithValidData(): void
    {
        $data = [
            'email' => 'test@example.com',
            'password' => 'password123',
            'firstName' => 'John',
            'lastName' => 'Doe'
        ];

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

        $result = $this->service->registerUser($data);

        $this->assertTrue($result['success']);
        $this->assertEquals('User registered successfully', $result['message']);
        $this->assertEquals(201, $result['status_code']);
        $this->assertArrayHasKey('data', $result);
    }

    public function testRegisterUserWithExistingEmail(): void
    {
        $data = [
            'email' => 'existing@example.com',
            'password' => 'password123',
            'firstName' => 'John',
            'lastName' => 'Doe'
        ];

        $existingUser = new User();
        $this->userManager->expects($this->once())
            ->method('findUserByEmail')
            ->with('existing@example.com')
            ->willReturn($existingUser);

        $result = $this->service->registerUser($data);

        $this->assertFalse($result['success']);
        $this->assertEquals('Email already exists', $result['message']);
        $this->assertEquals(409, $result['status_code']);
    }

    public function testRegisterUserWithInvalidEmail(): void
    {
        $data = [
            'email' => 'invalid-email',
            'password' => 'password123',
            'firstName' => 'John',
            'lastName' => 'Doe'
        ];

        $result = $this->service->registerUser($data);

        $this->assertFalse($result['success']);
        $this->assertEquals('Invalid email format', $result['message']);
        $this->assertEquals(400, $result['status_code']);
    }

    public function testRegisterUserWithShortPassword(): void
    {
        $data = [
            'email' => 'test@example.com',
            'password' => '123',
            'firstName' => 'John',
            'lastName' => 'Doe'
        ];

        $result = $this->service->registerUser($data);

        $this->assertFalse($result['success']);
        $this->assertEquals('Password must be at least 6 characters long', $result['message']);
        $this->assertEquals(400, $result['status_code']);
    }

    public function testRegisterUserWithMissingFields(): void
    {
        $data = [
            'email' => 'test@example.com',
            'password' => 'password123'
            // firstName et lastName manquants
        ];

        $result = $this->service->registerUser($data);

        $this->assertFalse($result['success']);
        $this->assertStringContains('required', $result['message']);
        $this->assertEquals(400, $result['status_code']);
    }
}