<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Services\TwoFactorService;

class TestTwoFactor extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = '2fa:test {--user-id= : ID del usuario a probar} {--method=email : Método a probar (email/totp)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test the two-factor authentication system';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $twoFactorService = new TwoFactorService();
        
        // Get user
        $userId = $this->option('user-id');
        $user = $userId ? User::find($userId) : User::first();
        
        if (!$user) {
            $this->error('No user found');
            return 1;
        }

        $method = $this->option('method');
        
        $this->info("🔐 Testing 2FA with user: {$user->name} (ID: {$user->id})");
        $this->info("📧 Method: {$method}");
        $this->line('');

        // Check current status
        $this->info('📊 Current status:');
        $this->table(
            ['Field', 'Value'],
            [
                ['2FA Enabled', $user->hasTwoFactorEnabled() ? '✅ Yes' : '❌ No'],
                ['Method', $user->getTwoFactorMethod()],
                ['Needs Setup', $user->needsTwoFactorSetup() ? '✅ Yes' : '❌ No'],
                ['Verified', $user->two_factor_verified_at ? '✅ Yes' : '❌ No'],
            ]
        );

        // Enable 2FA
        $this->info('🚀 Enabling 2FA...');
        $result = $twoFactorService->enable($user, $method);
        
        if ($result['success']) {
            $this->info('✅ 2FA enabled successfully');
            
            if ($method === 'email') {
                $this->info('📧 Sending code via email...');
                $sent = $twoFactorService->sendEmailCode($user);
                
                if ($sent) {
                    $this->info('✅ Code sent via email');
                } else {
                    $this->warn('⚠️ Error sending code via email (check email configuration)');
                }
            } elseif ($method === 'totp') {
                $this->info('📱 TOTP Configuration:');
                $this->table(
                    ['Field', 'Value'],
                    [
                        ['Secret', $result['secret']],
                        ['QR Code URL', $result['qr_code_url']],
                    ]
                );
                
                $this->info('📋 To test TOTP:');
                $this->line('1. Scan the QR with Google Authenticator or Authy');
                $this->line('2. Use the generated code to verify');
            }
        } else {
            $this->error('❌ Error enabling 2FA');
            return 1;
        }

        // Generate recovery codes
        $this->info('🔑 Generating recovery codes...');
        $recoveryCodes = $twoFactorService->generateRecoveryCodes($user);
        
        if (!empty($recoveryCodes)) {
            $this->info('✅ Recovery codes generated:');
            $this->table(
                ['#', 'Code'],
                collect($recoveryCodes)->map(function ($code, $index) {
                    return [$index + 1, $code];
                })->toArray()
            );
        }

        // Show available methods
        $this->info('📋 Available methods:');
        $methods = $twoFactorService->getAvailableMethods();
        $this->table(
            ['Method', 'Enabled', 'Description'],
            collect($methods)->map(function ($config, $method) {
                return [
                    $method,
                    $config['enabled'] ? '✅ Yes' : '❌ No',
                    $config['description']
                ];
            })->toArray()
        );

        $this->info('🎉 Tests completed successfully');
        $this->line('');
        $this->info('📚 Next steps:');
        $this->line('1. Configure email system for OTP codes');
        $this->line('2. Test API endpoints');
        $this->line('3. Integrate with frontend');
        
        return 0;
    }
}
