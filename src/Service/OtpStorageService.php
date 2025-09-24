<?php

namespace App\Service;

use Predis\ClientInterface;

/**
 * Service pour la gestion des codes OTP avec Redis
 */
class OtpStorageService
{
    private ClientInterface $redis;
    private int $otpExpiration = 300; // 5 minutes en secondes

    public function __construct(ClientInterface $redis)
    {
        $this->redis = $redis;
    }

    /**
     * Stocke un code OTP pour un numéro de téléphone
     */
    public function storeOtp(string $phoneNumber, string $otpCode): void
    {
        $key = $this->getOtpKey($phoneNumber);
        $data = [
            'code' => $otpCode,
            'attempts' => 0,
            'created_at' => time()
        ];

        $this->redis->setex($key, $this->otpExpiration, json_encode($data));
    }

    /**
     * Vérifie un code OTP
     */
    public function verifyOtp(string $phoneNumber, string $otpCode): bool
    {
        $key = $this->getOtpKey($phoneNumber);
        $data = $this->redis->get($key);

        if (!$data) {
            return false;
        }

        $otpData = json_decode($data, true);
        
        // Vérifier le nombre de tentatives (max 3)
        if ($otpData['attempts'] >= 3) {
            $this->redis->del($key);
            return false;
        }

        // Vérifier le code
        if (!hash_equals($otpData['code'], $otpCode)) {
            $otpData['attempts']++;
            $this->redis->setex($key, $this->redis->ttl($key), json_encode($otpData));
            return false;
        }

        // Code valide - supprimer immédiatement
        $this->redis->del($key);
        return true;
    }

    /**
     * Vérifie si un code OTP existe pour un numéro
     */
    public function hasOtp(string $phoneNumber): bool
    {
        $key = $this->getOtpKey($phoneNumber);
        return $this->redis->exists($key);
    }

    /**
     * Supprime un code OTP
     */
    public function clearOtp(string $phoneNumber): void
    {
        $key = $this->getOtpKey($phoneNumber);
        $this->redis->del($key);
    }

    /**
     * Obtient le temps restant pour un code OTP
     */
    public function getOtpTimeRemaining(string $phoneNumber): int
    {
        $key = $this->getOtpKey($phoneNumber);
        return $this->redis->ttl($key);
    }

    /**
     * Génère une clé Redis pour un numéro de téléphone
     */
    private function getOtpKey(string $phoneNumber): string
    {
        return 'otp:' . md5($phoneNumber);
    }

    /**
     * Reset method pour le kernel reset
     */
    public function reset(): void
    {
        // Cette méthode sera appelée lors du reset du kernel
        // Utile pour les tests
    }
}