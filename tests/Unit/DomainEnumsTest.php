<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\AchievementKind;
use App\Enums\AchievementModerationStatus;
use App\Enums\ContactRequestStatus;
use App\Enums\ContactValueType;
use App\Enums\ContactVisibility;
use App\Enums\EducationKind;
use App\Enums\EducationStatus;
use App\Enums\MembershipType;
use App\Enums\ProfileStatus;
use App\Enums\ProfileVisibility;
use App\Enums\UserRole;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DomainEnumsTest extends TestCase
{
    /**
     * @return array<string, array{0: class-string<\BackedEnum>}>
     */
    public static function enumProvider(): array
    {
        return [
            'UserRole' => [UserRole::class],
            'ProfileStatus' => [ProfileStatus::class],
            'ProfileVisibility' => [ProfileVisibility::class],
            'MembershipType' => [MembershipType::class],
            'ContactVisibility' => [ContactVisibility::class],
            'EducationKind' => [EducationKind::class],
            'EducationStatus' => [EducationStatus::class],
            'AchievementKind' => [AchievementKind::class],
            'AchievementModerationStatus' => [AchievementModerationStatus::class],
            'ContactValueType' => [ContactValueType::class],
            'ContactRequestStatus' => [ContactRequestStatus::class],
        ];
    }

    /**
     * @param  class-string<\BackedEnum>  $enumClass
     */
    #[DataProvider('enumProvider')]
    public function test_all_domain_enums_are_int_backed_with_non_empty_labels(string $enumClass): void
    {
        $cases = $enumClass::cases();
        $this->assertNotEmpty($cases);

        $values = [];
        foreach ($cases as $case) {
            $this->assertIsInt($case->value);
            $values[] = $case->value;
            $this->assertNotSame('', trim($case->label()));
        }

        $this->assertCount(count($cases), array_unique($values));
    }

    public function test_achievement_kind_uses_project_instead_of_award(): void
    {
        $names = array_map(static fn (AchievementKind $case): string => $case->name, AchievementKind::cases());

        $this->assertContains('Project', $names);
        $this->assertNotContains('Award', $names);
    }

    public function test_contact_value_type_uses_telegram_instead_of_handle(): void
    {
        $names = array_map(static fn (ContactValueType $case): string => $case->name, ContactValueType::cases());

        $this->assertContains('Telegram', $names);
        $this->assertNotContains('Handle', $names);
    }
}
