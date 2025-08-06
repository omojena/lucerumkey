<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\API\BaseApiController;
use App\Services\TwoFactorService;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class TwoFactorController extends BaseApiController
{
    protected $twoFactorService;

    public function __construct(TwoFactorService $twoFactorService)
    {
        $this->twoFactorService = $twoFactorService;
    }

    /**
     * Get available 2FA methods
     */
    public function getMethods(): JsonResponse
    {
        $methods = $this->twoFactorService->getAvailableMethods();
        
        return $this->successResponse($methods, 'Available 2FA methods');
    }

    /**
     * Enable 2FA for authenticated user
     */
    public function enable(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'method' => 'required|string|in:email,totp',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors());
        }

        $user = Auth::user();
        $method = $request->input('method');

        if (!$this->twoFactorService->isMethodEnabled($method)) {
            return $this->errorResponse('2FA method not available', 400);
        }

        if ($user->hasTwoFactorEnabled()) {
            return $this->errorResponse('2FA is already enabled', 400);
        }

        $result = $this->twoFactorService->enable($user, $method);

        if ($method === 'email') {
            // Send code via email
            $this->twoFactorService->sendEmailCode($user);
        }

        return $this->successResponse($result, '2FA enabled successfully');
    }

    /**
     * Verify 2FA code
     */
    public function verify(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'code' => 'required|string|max:10',
            'type' => 'sometimes|string|in:email,totp,recovery',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors());
        }

        $user = Auth::user();
        $code = $request->input('code');
        $type = $request->input('type', $user->getTwoFactorMethod());

        if (!$user->needsTwoFactorSetup()) {
            return $this->errorResponse('2FA does not require verification', 400);
        }

        $verified = false;

        switch ($type) {
            case 'recovery':
                $verified = $this->twoFactorService->verifyRecoveryCode($user, $code);
                break;
            case 'totp':
                $verified = $this->twoFactorService->verifyTOTP($user, $code);
                break;
            default:
                $verified = $this->twoFactorService->verifyEmailCode($user, $code);
                break;
        }

        if (!$verified) {
            return $this->errorResponse('Invalid or expired code', 400);
        }

        return $this->successResponse([
            'verified' => true,
            'method' => $user->getTwoFactorMethod(),
        ], '2FA verified successfully');
    }

    /**
     * Resend code via email
     */
    public function resendCode(): JsonResponse
    {
        $user = Auth::user();

        if (!$user->needsTwoFactorSetup()) {
            return $this->errorResponse('2FA does not require verification', 400);
        }

        if ($user->getTwoFactorMethod() !== 'email') {
            return $this->errorResponse('2FA method is not email', 400);
        }

        $sent = $this->twoFactorService->sendEmailCode($user);

        if (!$sent) {
            return $this->errorResponse('Error sending code', 500);
        }

        return $this->successResponse([], 'Code resent successfully');
    }

    /**
     * Get TOTP setup configuration (QR code)
     */
    public function getTOTPSetup(): JsonResponse
    {
        $user = Auth::user();

        if (!$user->needsTwoFactorSetup() || $user->getTwoFactorMethod() !== 'totp') {
            return $this->errorResponse('TOTP configuration not available', 400);
        }

        $result = $this->twoFactorService->setupTOTP($user);

        return $this->successResponse($result, 'TOTP configuration generated');
    }

    /**
     * Generate recovery codes
     */
    public function generateRecoveryCodes(): JsonResponse
    {
        $user = Auth::user();

        if (!$user->hasTwoFactorEnabled()) {
            return $this->errorResponse('2FA is not enabled', 400);
        }

        $codes = $this->twoFactorService->generateRecoveryCodes($user);

        return $this->successResponse([
            'codes' => $codes,
            'count' => count($codes),
        ], 'Recovery codes generated');
    }

    /**
     * Get existing recovery codes
     */
    public function getRecoveryCodes(): JsonResponse
    {
        $user = Auth::user();

        if (!$user->hasTwoFactorEnabled()) {
            return $this->errorResponse('2FA is not enabled', 400);
        }

        $codes = $user->two_factor_recovery_codes ?? [];

        return $this->successResponse([
            'codes' => $codes,
            'count' => count($codes),
        ], 'Recovery codes retrieved');
    }

    /**
     * Disable 2FA
     */
    public function disable(): JsonResponse
    {
        $user = Auth::user();

        if (!$user->hasTwoFactorEnabled()) {
            return $this->errorResponse('2FA is not enabled', 400);
        }

        $disabled = $this->twoFactorService->disable($user);

        if (!$disabled) {
            return $this->errorResponse('Error disabling 2FA', 500);
        }

        return $this->successResponse([], '2FA disabled successfully');
    }

    /**
     * Get current 2FA status
     */
    public function status(): JsonResponse
    {
        $user = Auth::user();

        $status = [
            'enabled' => $user->hasTwoFactorEnabled(),
            'method' => $user->getTwoFactorMethod(),
            'needs_setup' => $user->needsTwoFactorSetup(),
            'verified_at' => $user->two_factor_verified_at,
            'setup_at' => $user->two_factor_setup_at,
        ];

        return $this->successResponse($status, '2FA status retrieved');
    }

    /**
     * Verify code during login (public endpoint)
     */
    public function verifyLogin(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|integer|exists:users,id',
            'code' => 'required|string|max:10',
            'type' => 'sometimes|string|in:email,totp,recovery',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors());
        }

        $user = User::find($request->input('user_id'));
        $code = $request->input('code');
        $type = $request->input('type', $user->getTwoFactorMethod());

        if (!$user->needsTwoFactorSetup()) {
            return $this->errorResponse('2FA does not require verification', 400);
        }

        $verified = false;

        switch ($type) {
            case 'recovery':
                $verified = $this->twoFactorService->verifyRecoveryCode($user, $code);
                break;
            case 'totp':
                $verified = $this->twoFactorService->verifyTOTP($user, $code);
                break;
            default:
                $verified = $this->twoFactorService->verifyEmailCode($user, $code);
                break;
        }

        if (!$verified) {
            return $this->errorResponse('Invalid or expired code', 400);
        }

        return $this->successResponse([
            'verified' => true,
            'user_id' => $user->id,
        ], '2FA verified successfully');
    }
}
