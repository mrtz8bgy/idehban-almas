<?php

namespace App\AI\Tools;

use RuntimeException;

/** خطای کنترل‌شده داخل ابزار (پیام فارسی قابل نمایش) */
class ToolException extends RuntimeException
{
    public function __construct(string $message, public readonly string $errorCode = 'tool_error', public readonly string $status = 'error')
    {
        parent::__construct($message);
    }

    public static function notFound(string $what): self
    {
        return new self("{$what} یافت نشد یا به آن دسترسی ندارید.", 'not_found', 'not_found');
    }

    public static function denied(string $message = 'مجوز لازم برای این عملیات را ندارید.'): self
    {
        return new self($message, 'forbidden', 'denied');
    }
}
