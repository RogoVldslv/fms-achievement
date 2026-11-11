<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\ContactValueType;
use App\Validators\ContactValueValidator;
use PHPUnit\Framework\TestCase;

class ContactValueValidatorTest extends TestCase
{
    private ContactValueValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new ContactValueValidator;
    }

    public function test_it_validates_and_normalizes_telegram_usernames(): void
    {
        $this->assertSame('asmirnov_fms', $this->validator->normalize(ContactValueType::Telegram, '  @asmirnov_fms  '));
        $this->assertNull($this->validator->validate(ContactValueType::Telegram, '@asmirnov_fms'));
        $this->assertNull($this->validator->validate(ContactValueType::Telegram, 'asmirnov_fms'));

        $this->assertNotNull($this->validator->validate(ContactValueType::Telegram, '@abc'));
        $this->assertNotNull($this->validator->validate(ContactValueType::Telegram, '@1invalid'));
        $this->assertNotNull($this->validator->validate(ContactValueType::Telegram, 'bad-user!'));
    }

    public function test_it_validates_and_normalizes_emails(): void
    {
        $this->assertSame('user@fms.edu.ru', $this->validator->normalize(ContactValueType::Email, '  USER@FMS.EDU.RU '));
        $this->assertNull($this->validator->validate(ContactValueType::Email, 'user@fms.edu.ru'));
        $this->assertNotNull($this->validator->validate(ContactValueType::Email, 'not-an-email'));
    }

    public function test_it_validates_phones(): void
    {
        $this->assertNull($this->validator->validate(ContactValueType::Phone, '+7 999 123-45-67'));
        $this->assertNull($this->validator->validate(ContactValueType::Phone, '8(999)1234567'));
        $this->assertNotNull($this->validator->validate(ContactValueType::Phone, '12345'));
        $this->assertNotNull($this->validator->validate(ContactValueType::Phone, '+7 999 abc-45-67'));
    }

    public function test_it_validates_urls(): void
    {
        $this->assertNull($this->validator->validate(ContactValueType::Url, 'https://github.com/fms-user'));
        $this->assertNull($this->validator->validate(ContactValueType::Url, 'http://example.org'));
        $this->assertNotNull($this->validator->validate(ContactValueType::Url, 'ftp://example.org'));
        $this->assertNotNull($this->validator->validate(ContactValueType::Url, 'github.com/fms-user'));
    }
}
