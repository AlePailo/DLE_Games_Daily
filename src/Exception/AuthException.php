<?php declare(strict_types = 1);

namespace App\Exception;

class AuthException extends \RuntimeException {
    public const INVALID_CREDENTIALS = 101;
    public const EMAIL_NOT_VERIFIED = 102;
    public const USERNAME_ALREADY_TAKEN = 103;
    public const EMAIL_ALREADY_TAKEN = 104;
    public const INVALID_TOKEN = 105;
    public const EXPIRED_TOKEN = 106;
    public const DUPLICATE_ENTRY = 107;
    public const RESEND_COOLDOWN = 108;
    public const INVALID_AVATAR = 109;
    public const EMAIL_SEND_FAILED = 110;
    public const INVALID_INPUT = 111;
    public const SAME_PASSWORD = 112;
    public const INCORRECT_PASSWORD = 113;

    public static function invalidCredentials() : self {
        return new self('Invalid credentials.', self::INVALID_CREDENTIALS);
    }

    public static function emailNotVerified() : self {
        return new self('Email is not verified.', self::EMAIL_NOT_VERIFIED);
    }

    public static function usernameAlreadyTaken() : self {
        return new self('Username is already in use.', self::USERNAME_ALREADY_TAKEN);
    }

    public static function emailAlreadyTaken() : self {
        return new self('Email is already in use.', self::EMAIL_ALREADY_TAKEN);
    }

    public static function invalidToken() : self {
        return new self('Invalid Token.', self::INVALID_TOKEN);
    }

    public static function expiredToken() : self {
        return new self('Token is expired.', self::EXPIRED_TOKEN);
    }

    public static function duplicateEntry() : self {
        return new self('Entry already exists.', self::DUPLICATE_ENTRY);
    }

    public static function resendCooldown() : self {
        return new self('Please wait before requesting a new verification email.', self::RESEND_COOLDOWN);
    }

    public static function invalidAvatar() : self {
        return new self('Selected avatar is not valid.', self::INVALID_AVATAR);
    }

    public static function emailSendFailed() : self {
        return new self('We could not send the verification email. Please try again later.', self::EMAIL_SEND_FAILED);
    }

    public static function invalidInput(string $message) : self {
        return new self($message, self::INVALID_INPUT);
    }

    public static function samePassword() : self {
        return new self('The new password must be different from the current one.', self::SAME_PASSWORD);
    }

    public static function incorrectPassword() : self {
        return new self('Current password is incorrect.', self::INCORRECT_PASSWORD);
    }
}