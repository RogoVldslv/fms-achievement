<?php

declare(strict_types=1);

namespace App\Validators;

use App\Enums\ContactValueType;

class ContactValueValidator
{
    public function normalize(ContactValueType $type, string $value): string
    {
        $trimmed = trim($value);

        return match ($type) {
            ContactValueType::Telegram => ltrim($trimmed, '@'),
            ContactValueType::Email => mb_strtolower($trimmed),
            ContactValueType::Phone, ContactValueType::Url => $trimmed,
        };
    }

    public function validate(ContactValueType $type, string $value): ?string
    {
        $normalized = $this->normalize($type, $value);

        if ($normalized === '') {
            return 'Значение контакта не может быть пустым.';
        }

        return match ($type) {
            ContactValueType::Email => $this->validateEmail($normalized),
            ContactValueType::Phone => $this->validatePhone($normalized),
            ContactValueType::Telegram => $this->validateTelegram($normalized),
            ContactValueType::Url => $this->validateUrl($normalized),
        };
    }

    private function validateEmail(string $value): ?string
    {
        if (filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            return 'Укажите корректный email-адрес (например, name@example.com).';
        }

        return null;
    }

    private function validatePhone(string $value): ?string
    {
        if (preg_match('/^\+?[\d\s\-\(\)]+$/', $value) !== 1) {
            return 'Номер телефона может содержать только цифры, пробелы, скобки, дефисы и ведущий +.';
        }

        $digits = preg_replace('/\D/', '', $value) ?? '';
        $length = strlen($digits);

        if ($length < 10 || $length > 15) {
            return 'Укажите корректный номер телефона (от 10 до 15 цифр).';
        }

        return null;
    }

    private function validateTelegram(string $value): ?string
    {
        if (preg_match('/^[a-zA-Z][a-zA-Z0-9_]{4,31}$/', $value) !== 1) {
            return 'Укажите корректный Telegram username (5–32 символа: латинские буквы, цифры и _, начинается с буквы).';
        }

        return null;
    }

    private function validateUrl(string $value): ?string
    {
        if (filter_var($value, FILTER_VALIDATE_URL) === false) {
            return 'Укажите корректную ссылку (например, https://github.com/username).';
        }

        $scheme = parse_url($value, PHP_URL_SCHEME);
        if (! is_string($scheme) || ! in_array(strtolower($scheme), ['http', 'https'], true)) {
            return 'Ссылка должна начинаться с http:// или https://.';
        }

        return null;
    }
}
