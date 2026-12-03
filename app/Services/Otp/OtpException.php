<?php

namespace App\Services\Otp;

use RuntimeException;

/**
 * Thrown for expected OTP problems (wrong code, expired, too many attempts,
 * resend too soon). The message is safe to show to the user.
 */
class OtpException extends RuntimeException
{
}
