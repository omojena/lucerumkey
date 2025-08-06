<?php

namespace App\Services;

use App\Models\User;
use App\Models\TwoFactorCode;
use Carbon\Carbon;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use App\Notifications\TwoFactorCodeNotification;

class TwoFactorService
{
    protected $google2fa;

    public function __construct()
    {
        $this->google2fa = new Google2FA();
    }

    /**
     * Enable 2FA for a user
     */
    public function enable(User $user, string $method = 'email'): array
    {
        $user->update([
            'two_factor_enabled' => true,
            'two_factor_method' => $method,
            'two_factor_setup_at' => Carbon::now(),
        ]);

        if ($method === 'totp') {
            return $this->setupTOTP($user);
        }

        return [
            'success' => true,
            'method' => $method,
            'message' => '2FA enabled. Verification required.',
        ];
    }

    /**
     * Setup TOTP for a user
     */
    public function setupTOTP(User $user): array
    {
        $secret = $this->google2fa->generateSecretKey();
        
        $user->update(['two_factor_secret' => $secret]);

        $qrCodeUrl = $this->google2fa->getQRCodeUrl(
            config('two-factor.totp.issuer'),
            $user->email,
            $secret
        );

        return [
            'success' => true,
            'method' => 'totp',
            'secret' => $secret,
            'qr_code_url' => $qrCodeUrl,
            'message' => 'TOTP setup completed. Scan the QR code.',
        ];
    }

    /**
     * Generate verification code
     */
    public function generateCode(User $user, string $type = 'email'): ?TwoFactorCode
    {
        // Clean expired codes
        $this->cleanExpiredCodes($user);

        // Check attempt limit
        if ($this->hasReachedMaxAttempts($user)) {
            return null;
        }

        $code = $this->generateRandomCode();
        $expiresAt = Carbon::now()->addSeconds(config('two-factor.codes.expires_in'));

        return TwoFactorCode::create([
            'user_id' => $user->id,
            'code' => $code,
            'type' => $type,
            'expires_at' => $expiresAt,
        ]);
    }

    /**
     * Send code via email
     */
    public function sendEmailCode(User $user): bool
    {
        $code = $this->generateCode($user, 'email');
        
        if (!$code) {
            return false;
        }

        try {
            $email = $user->Email;
            if (!$email) {
                Log::error('User without email configured', ['user_id' => $user->id]);
                return false;
            }

            // Send email notification
            $user->notify(new TwoFactorCodeNotification($code->code, $code->expires_at));

            return true;
        } catch (\Exception $e) {
            Log::error('Error sending 2FA code via email', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Verify code
     */
    public function verifyCode(User $user, string $code, string $type = 'email'): bool
    {
        if ($type === 'totp') {
            return $this->verifyTOTP($user, $code);
        }

        return $this->verifyEmailCode($user, $code);
    }

    /**
     * Verify TOTP code
     */
    public function verifyTOTP(User $user, string $code): bool
    {
        if (!$user->two_factor_secret) {
            return false;
        }

        $window = config('two-factor.totp.window', 1);
        $valid = $this->google2fa->verifyKey($user->two_factor_secret, $code, $window);

        if ($valid) {
            $this->markUserAsVerified($user);
        }

        return $valid;
    }

    /**
     * Verify email code
     */
    public function verifyEmailCode(User $user, string $code): bool
    {
        $twoFactorCode = TwoFactorCode::where('user_id', $user->id)
            ->where('code', $code)
            ->where('type', 'email')
            ->valid()
            ->first();

        if (!$twoFactorCode) {
            return false;
        }

        $twoFactorCode->markAsUsed();
        $this->markUserAsVerified($user);

        return true;
    }

    /**
     * Verify recovery code
     */
    public function verifyRecoveryCode(User $user, string $code): bool
    {
        $valid = $user->verifyRecoveryCode($code);
        
        if ($valid) {
            $this->markUserAsVerified($user);
        }

        return $valid;
    }

    /**
     * Disable 2FA
     */
    public function disable(User $user): bool
    {
        return $user->update([
            'two_factor_enabled' => false,
            'two_factor_method' => null,
            'two_factor_secret' => null,
            'two_factor_verified_at' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_setup_at' => null,
        ]);
    }

    /**
     * Generate recovery codes
     */
    public function generateRecoveryCodes(User $user): array
    {
        return $user->generateRecoveryCodes();
    }

    /**
     * Mark user as verified
     */
    protected function markUserAsVerified(User $user): void
    {
        $user->update([
            'two_factor_verified_at' => Carbon::now(),
        ]);
    }

    /**
     * Generate random code
     */
    protected function generateRandomCode(): string
    {
        $length = config('two-factor.codes.length', 6);
        return str_pad(random_int(0, pow(10, $length) - 1), $length, '0', STR_PAD_LEFT);
    }

    /**
     * Clean expired codes
     */
    protected function cleanExpiredCodes(User $user): void
    {
        TwoFactorCode::where('user_id', $user->id)
            ->where('expires_at', '<', Carbon::now())
            ->delete();
    }

    /**
     * Check if maximum attempts reached
     */
    protected function hasReachedMaxAttempts(User $user): bool
    {
        $maxAttempts = config('two-factor.codes.max_attempts', 3);
        $throttle = config('two-factor.codes.throttle', 60);
        
        $key = "two_factor_attempts_{$user->id}";
        
        try {
            $attempts = Cache::get($key, 0);

            if ($attempts >= $maxAttempts) {
                return true;
            }

            Cache::put($key, $attempts + 1, $throttle);
            return false;
        } catch (\Exception $e) {
            // If cache fails, allow the request but log the error
            Log::warning('Cache error in 2FA throttling', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Get available methods
     */
    public function getAvailableMethods(): array
    {
        return config('two-factor.methods', []);
    }

    /**
     * Check if method is enabled
     */
    public function isMethodEnabled(string $method): bool
    {
        $methods = $this->getAvailableMethods();
        return isset($methods[$method]) && $methods[$method]['enabled'];
    }
} 