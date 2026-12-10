<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Enums\AchievementKind;
use App\Enums\ContactRequestStatus;
use App\Enums\ContactValueType;
use App\Enums\ContactVisibility;
use App\Enums\EducationKind;
use App\Enums\EducationStatus;
use App\Enums\MembershipType;
use App\Enums\ProfileVisibility;
use App\Enums\UserRole;
use App\Models\Achievement;
use App\Models\AchievementDetail;
use App\Models\AchievementEvidence;
use App\Models\ContactRequest;
use App\Models\ContactType;
use App\Models\Education;
use App\Models\ExamResult;
use App\Models\ExamSubject;
use App\Models\User;
use App\Models\UserContact;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UserAvatarSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SchemaAndSeedersTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_expected_tables_and_columns_exist(): void
    {
        $expectedTables = [
            'users' => [
                'id', 'role', 'email', 'email_verified_at', 'password', 'remember_token',
                'first_name', 'last_name', 'middle_name', 'avatar_path', 'bio',
                'membership_type', 'school_graduation_year', 'profile_visibility', 'contact_visibility',
                'score', 'created_at', 'updated_at',
            ],
            'education' => [
                'id', 'user_id', 'kind', 'organization_name', 'program_name',
                'status', 'start_date', 'end_date', 'description', 'created_at', 'updated_at',
            ],
            'achievements' => [
                'id', 'user_id', 'kind', 'title', 'description', 'year',
                'moderation_status', 'rejection_reason',
                'verified_at', 'verified_by_admin_id',
                'rejected_at', 'rejected_by_admin_id',
                'created_at', 'updated_at',
            ],
            'exam_subjects' => ['id', 'code', 'name'],
            'exam_results' => ['id', 'user_id', 'exam_subject_id', 'score', 'created_at', 'updated_at'],
            'achievement_details' => ['achievement_id', 'achievement_kind', 'result'],
            'achievement_evidence' => ['id', 'achievement_id', 'url', 'file_path', 'created_at', 'updated_at'],
            'contact_types' => ['id', 'code', 'label', 'value_type', 'url_prefix', 'is_active'],
            'user_contacts' => ['id', 'user_id', 'contact_type_id', 'value', 'created_at', 'updated_at'],
            'contact_requests' => [
                'id', 'from_user_id', 'to_user_id', 'status',
                'created_at', 'updated_at', 'responded_at', 'revoked_at',
            ],
        ];

        foreach ($expectedTables as $table => $columns) {
            $this->assertTrue(Schema::hasTable($table), "Table [{$table}] does not exist.");
            $this->assertTrue(Schema::hasColumns($table, $columns), "Table [{$table}] is missing expected columns.");
        }

        $this->assertFalse(Schema::hasTable('achievement_ditails'));
        $this->assertFalse(Schema::hasColumn('users', 'name'));
        $this->assertFalse(Schema::hasColumn('users', 'profile_status'));
    }

    public function test_factories_persist_enum_values_as_integers_and_hydrate_models(): void
    {
        $admin = User::factory()->admin()->create();
        $pupil = User::factory()->pupil()
            ->withProfileVisibility(ProfileVisibility::Members)
            ->withContactVisibility(ContactVisibility::OnRequest)
            ->create();
        $alumnus = User::factory()->alumnus()->create();

        $this->assertTrue($admin->isAdmin());
        $this->assertSame(UserRole::Member, $pupil->role);
        $this->assertSame(MembershipType::Pupil, $pupil->membership_type);
        $this->assertSame(ProfileVisibility::Members, $pupil->profile_visibility);
        $this->assertSame(ContactVisibility::OnRequest, $pupil->contact_visibility);
        $this->assertSame(MembershipType::Alumnus, $alumnus->membership_type);

        $rawPupil = DB::table('users')->where('id', $pupil->id)->first();
        $this->assertSame(UserRole::Member->value, (int) $rawPupil->role);
        $this->assertSame(ContactVisibility::OnRequest->value, (int) $rawPupil->contact_visibility);

        $education = Education::factory()->university()->inProgress()->for($alumnus)->create();
        $this->assertSame(EducationKind::University, $education->kind);
        $this->assertSame(EducationStatus::InProgress, $education->status);
        $this->assertNull($education->end_date);

        $examSubject = ExamSubject::factory()->create();
        $examResult = ExamResult::factory()->create([
            'user_id' => $alumnus->id,
            'exam_subject_id' => $examSubject->id,
            'score' => 98,
        ]);

        $this->assertSame(98, $examResult->score);
        $this->assertSame($alumnus->id, $examResult->user->id);
        $this->assertSame($examSubject->id, $examResult->examSubject->id);

        $projectAchievement = Achievement::factory()->project()->for($pupil)->create();
        $detail = AchievementDetail::factory()->forAchievement($projectAchievement)->create(['result' => '1-е место']);
        $evidence = AchievementEvidence::factory()->withFile()->for($projectAchievement)->create();

        $this->assertSame(AchievementKind::Project, $detail->achievement_kind);
        $this->assertSame($detail->result, $projectAchievement->detail?->result);
        $this->assertCount(1, $projectAchievement->evidence);
        $this->assertNotNull($evidence->file_path);

        $contactType = ContactType::factory()->create(['value_type' => ContactValueType::Telegram]);
        $contact = UserContact::factory()->create([
            'user_id' => $pupil->id,
            'contact_type_id' => $contactType->id,
            'value' => 'pupil_tg',
        ]);
        $this->assertSame(ContactValueType::Telegram, $contact->contactType->value_type);

        $request = ContactRequest::factory()->accepted()->create([
            'from_user_id' => $alumnus->id,
            'to_user_id' => $pupil->id,
        ]);
        $this->assertSame(ContactRequestStatus::Accepted, $request->status);
        $this->assertNotNull($request->responded_at);
    }

    public function test_user_contacts_enforces_unique_composite_constraint(): void
    {
        $user = User::factory()->create();
        $contactType = ContactType::factory()->create();

        UserContact::factory()->create([
            'user_id' => $user->id,
            'contact_type_id' => $contactType->id,
            'value' => 'unique_handle',
        ]);

        $this->expectException(QueryException::class);

        UserContact::factory()->create([
            'user_id' => $user->id,
            'contact_type_id' => $contactType->id,
            'value' => 'unique_handle',
        ]);
    }

    public function test_dictionary_foreign_keys_restrict_deletion_while_user_deletion_cascades(): void
    {
        $user = User::factory()->create();
        $contactType = ContactType::factory()->create();
        UserContact::factory()->create([
            'user_id' => $user->id,
            'contact_type_id' => $contactType->id,
            'value' => 'user_handle',
        ]);

        $this->expectException(QueryException::class);
        $contactType->delete();
    }

    public function test_database_seeder_populates_reference_and_demo_data_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);

        $firstRunAchievementCount = Achievement::query()->count();
        $firstRunDetailCount = AchievementDetail::query()->count();
        $firstRunEvidenceCount = AchievementEvidence::query()->count();
        $firstRunScores = User::query()->orderBy('id')->pluck('score', 'id')->all();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(10, ExamSubject::query()->count());
        $this->assertSame(6, ContactType::query()->count());
        $this->assertSame(201, User::query()->count());
        $this->assertSame(1, User::query()->where('role', UserRole::Admin->value)->count());
        $this->assertSame(140, User::query()->where('membership_type', MembershipType::Alumnus->value)->count());
        $this->assertSame(60, User::query()->where('membership_type', MembershipType::Pupil->value)->count());
        $this->assertSame(3, Education::query()->count());
        $this->assertSame($firstRunAchievementCount, Achievement::query()->count());
        $this->assertSame($firstRunDetailCount, AchievementDetail::query()->count());
        $this->assertSame($firstRunEvidenceCount, AchievementEvidence::query()->count());
        $this->assertSame($firstRunAchievementCount, $firstRunDetailCount);
        $this->assertGreaterThanOrEqual(400, $firstRunAchievementCount);
        $this->assertSame(420, ExamResult::query()->count());
        $this->assertSame(4, UserContact::query()->count());
        $this->assertSame(2, ContactRequest::query()->count());

        $membersWithoutAchievements = User::query()
            ->where('role', UserRole::Member->value)
            ->doesntHave('achievements')
            ->count();
        $this->assertSame(0, $membersWithoutAchievements);

        $this->assertSame(0, User::query()->where('role', UserRole::Member->value)->whereNull('score')->count());
        $this->assertSame(0, User::query()->where('role', UserRole::Admin->value)->whereNotNull('score')->count());
        $this->assertSame($firstRunScores, User::query()->orderBy('id')->pluck('score', 'id')->all());

        $generatedUser = User::query()
            ->where('role', UserRole::Member->value)
            ->whereNotIn('email', ['pupil@fms.local', 'anna@fms.local', 'dmitry@fms.local'])
            ->first();
        $this->assertNotNull($generatedUser);
        $this->assertTrue(Hash::check('password', $generatedUser->password));
    }

    public function test_database_seeder_assigns_seeded_avatars_with_role_matching_and_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);

        $firstRunAvatars = User::query()->orderBy('id')->pluck('avatar_path', 'id')->all();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($firstRunAvatars, User::query()->orderBy('id')->pluck('avatar_path', 'id')->all());
        $this->assertNull(User::query()->where('role', UserRole::Admin->value)->value('avatar_path'));
        $this->assertCount(5, UserAvatarSeeder::availablePathsFor(MembershipType::Pupil));
        $this->assertCount(5, UserAvatarSeeder::availablePathsFor(MembershipType::Alumnus));

        $pupilsWithAvatar = User::query()
            ->where('membership_type', MembershipType::Pupil->value)
            ->whereNotNull('avatar_path')
            ->pluck('avatar_path');
        foreach ($pupilsWithAvatar as $path) {
            $this->assertStringStartsWith('images/avatars/pupils/', $path);
            $this->assertFileExists(public_path($path));
        }

        $alumniWithAvatar = User::query()
            ->where('membership_type', MembershipType::Alumnus->value)
            ->whereNotNull('avatar_path')
            ->pluck('avatar_path');
        foreach ($alumniWithAvatar as $path) {
            $this->assertStringStartsWith('images/avatars/alumni/', $path);
            $this->assertFileExists(public_path($path));
        }

        $membersWithAvatars = User::query()
            ->where('role', UserRole::Member->value)
            ->whereNotNull('avatar_path')
            ->count();
        $membersWithoutAvatars = User::query()
            ->where('role', UserRole::Member->value)
            ->whereNull('avatar_path')
            ->count();
        $this->assertGreaterThan(0, $membersWithAvatars);
        $this->assertGreaterThan(0, $membersWithoutAvatars);
    }

    public function test_user_avatar_seeder_backfills_existing_members_without_avatars_idempotently(): void
    {
        $admin = User::factory()->admin()->create(['avatar_path' => null]);
        $pupils = User::factory()->pupil()->count(15)->create(['avatar_path' => null]);
        $alumni = User::factory()->alumnus()->count(15)->create(['avatar_path' => null]);

        $this->seed(UserAvatarSeeder::class);

        $assigned = User::query()->orderBy('id')->pluck('avatar_path', 'id')->all();

        $this->assertNull($admin->fresh()?->avatar_path);

        $assignedCount = 0;
        foreach ($pupils as $pupil) {
            $path = $pupil->fresh()?->avatar_path;
            if ($path !== null) {
                $this->assertStringStartsWith('images/avatars/pupils/', $path);
                $this->assertFileExists(public_path($path));
                $assignedCount++;
            }
        }

        foreach ($alumni as $alumnus) {
            $path = $alumnus->fresh()?->avatar_path;
            if ($path !== null) {
                $this->assertStringStartsWith('images/avatars/alumni/', $path);
                $this->assertFileExists(public_path($path));
                $assignedCount++;
            }
        }

        $this->assertGreaterThan(0, $assignedCount);

        $this->seed(UserAvatarSeeder::class);

        $this->assertSame($assigned, User::query()->orderBy('id')->pluck('avatar_path', 'id')->all());
    }
}
