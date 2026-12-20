<?php

namespace App\Services;

class OtpDetector
{
    /**
     * Extract a 4-8 digit OTP/verification code from email subject or body.
     */
    public static function detect(?string $subject, ?string $textBody, ?string $htmlBody = null): ?string
    {
        $haystack = trim(implode("\n", array_filter([
            $subject ?? '',
            $textBody ?? '',
            $textBody ? '' : strip_tags((string) $htmlBody),
        ])));

        if ($haystack === '') {
            return null;
        }

        // Pattern 1: keyword followed by separator and 4-8 digits (e.g., "Kode OTP: 482910", "verification code is 123456")
        if (preg_match('/\b(?:otp|kode(?:\s+verifikasi)?|verification\s+code|verify\s+code|passcode|security\s+code|pin|code|token)\b[^\d]{0,30}\b(\d{4,8})\b/i', $haystack, $m)) {
            return $m[1];
        }

        // Pattern 2: 4-8 digits followed by keyword (e.g., "482910 is your verification code")
        if (preg_match('/\b(\d{4,8})\b[^\n]{0,35}\b(?:is\s+your\s+(?:otp|code|verification|pin)|adalah\s+kode|kode\s+verifikasi)\b/i', $haystack, $m)) {
            return $m[1];
        }

        return null;
    }
}
