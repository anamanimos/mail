<?php

namespace Tests\Unit;

use App\Services\OtpDetector;
use PHPUnit\Framework\TestCase;

class OtpDetectorTest extends TestCase
{
    public function test_detects_otp_from_indonesian_and_english_messages(): void
    {
        $this->assertSame('482910', OtpDetector::detect('Kode verifikasi', 'Kode OTP Anda adalah: 482910'));
        $this->assertSame('123456', OtpDetector::detect('Verify your account', 'Your verification code is 123456.'));
        $this->assertSame('9042', OtpDetector::detect('Login PIN', '9042 is your verification code for ExampleApp'));
    }

    public function test_returns_null_when_no_otp_context_present(): void
    {
        $this->assertNull(OtpDetector::detect('Newsletter December 2026', 'Thank you for subscribing to our updates.'));
    }
}
