<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Services\TwoFactorService;

class TwoFactorTestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $twoFactorService = new TwoFactorService();

        // Find an existing user to test
        $user = User::first();
        
        if (!$user) {
            $this->command->error('No user found to test 2FA');
            return;
        }

        $this->command->info("Testing 2FA with user: {$user->name} (ID: {$user->id})");

        // Enable 2FA by email
        $this->command->info('Enabling 2FA by email...');
        $result = $twoFactorService->enable($user, 'email');
        
        if ($result['success']) {
            $this->command->info('✅ 2FA enabled by email');
            
            // Send test code
            $this->command->info('Sending code via email...');
            $sent = $twoFactorService->sendEmailCode($user);
            
            if ($sent) {
                $this->command->info('✅ Code sent via email');
            } else {
                $this->command->error('❌ Error sending code via email');
            }
        } else {
            $this->command->error('❌ Error enabling 2FA');
        }

        // Test TOTP
        $this->command->info('Testing TOTP configuration...');
        $totpResult = $twoFactorService->setupTOTP($user);
        
        if ($totpResult['success']) {
            $this->command->info('✅ TOTP configuration generated');
            $this->command->info("Secret: {$totpResult['secret']}");
            $this->command->info("QR Code URL: {$totpResult['qr_code_url']}");
        } else {
            $this->command->error('❌ Error configuring TOTP');
        }

        // Generate recovery codes
        $this->command->info('Generating recovery codes...');
        $recoveryCodes = $twoFactorService->generateRecoveryCodes($user);
        
        if (!empty($recoveryCodes)) {
            $this->command->info('✅ Recovery codes generated:');
            foreach ($recoveryCodes as $code) {
                $this->command->info("  - {$code}");
            }
        } else {
            $this->command->error('❌ Error generating recovery codes');
        }

        $this->command->info('🎉 2FA tests completed');
    }
}
