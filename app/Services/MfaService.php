<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class MfaService
{
    public function __construct(
        private readonly Google2FA $google2fa,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey(32);
    }

    public function getQrCodeSvg(User $user, string $secret): string
    {
        $otpAuthUrl = $this->google2fa->getQRCodeUrl(
            config('app.name', 'CIVICFLOW'),
            $user->email,
            $secret
        );

        $renderer = new ImageRenderer(
            new RendererStyle(200),
            new SvgImageBackEnd()
        );

        return (new Writer($renderer))->writeString($otpAuthUrl);
    }

    public function verifyCode(string $secret, string $code): bool
    {
        $normalized = preg_replace('/\s+/', '', $code) ?? '';

        return $this->google2fa->verifyKey($secret, $normalized, 1);
    }

    /**
     * @return array<int, string>
     */
    public function enableForUser(User $user, string $secret, string $code): array
    {
        if (! $this->verifyCode($secret, $code)) {
            throw new \InvalidArgumentException('Invalid authenticator verification code.');
        }

        $recoveryCodes = collect(range(1, 8))
            ->map(fn () => strtoupper(Str::random(4) . '-' . Str::random(4)))
            ->all();

        $user->forceFill([
            'mfa_secret' => $secret,
            'mfa_enabled' => true,
            'mfa_confirmed_at' => now(),
            'mfa_recovery_codes' => $recoveryCodes,
        ])->save();

        $this->auditLogger->log(
            action: 'mfa.enabled',
            actor: $user,
            auditable: $user,
        );

        return $recoveryCodes;
    }

    public function verifyUserChallenge(User $user, string $code): bool
    {
        if (! $user->mfa_enabled || ! $user->mfa_secret) {
            return false;
        }

        if ($this->verifyCode($user->mfa_secret, $code)) {
            $this->auditLogger->log('mfa.verified', $user, $user);

            return true;
        }

        $recoveryCodes = $user->mfa_recovery_codes ?? [];
        $normalized = strtoupper(trim($code));
        $index = array_search($normalized, $recoveryCodes, true);

        if ($index !== false) {
            unset($recoveryCodes[$index]);
            $user->forceFill([
                'mfa_recovery_codes' => array_values($recoveryCodes),
            ])->save();

            $this->auditLogger->log('mfa.recovery_used', $user, $user);

            return true;
        }

        $this->auditLogger->log('mfa.failed', $user, $user);

        return false;
    }

    public function disableForUser(User $user): void
    {
        $user->forceFill([
            'mfa_secret' => null,
            'mfa_enabled' => false,
            'mfa_confirmed_at' => null,
            'mfa_recovery_codes' => null,
        ])->save();

        $this->auditLogger->log('mfa.disabled', $user, $user);
    }
}
