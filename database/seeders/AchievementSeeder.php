<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AchievementKind;
use App\Enums\AchievementModerationStatus;
use App\Enums\UserRole;
use App\Models\Achievement;
use App\Models\AchievementDetail;
use App\Models\AchievementEvidence;
use App\Models\User;
use Database\Factories\AchievementFactory;
use Illuminate\Database\Seeder;

class AchievementSeeder extends Seeder
{
    private const int MIN_ACHIEVEMENTS_PER_USER = 2;

    private const int MAX_ACHIEVEMENTS_PER_USER = 4;

    /**
     * @var array<int, array<int, array{title: string, description: string, results: list<?string>}>>
     */
    private const array TEMPLATES = [
        AchievementKind::Olympiad->value => [
            [
                'title' => 'Всероссийская олимпиада школьников по математике (региональный этап)',
                'description' => 'Успешное выступление на региональном этапе среди профильных классов.',
                'results' => ['Победитель', 'Призёр', 'Диплом II степени'],
            ],
            [
                'title' => 'Всероссийская олимпиада школьников по физике (муниципальный этап)',
                'description' => 'Решение теоретического и экспериментального туров олимпиады.',
                'results' => ['Победитель', 'Призёр', '1-е место'],
            ],
            [
                'title' => 'Всероссийская олимпиада школьников по информатике (региональный этап)',
                'description' => 'Соревнование по спортивному программированию и алгоритмам.',
                'results' => ['Призёр', 'Диплом I степени', 'Диплом III степени'],
            ],
            [
                'title' => 'Олимпиада «Физтех» по математике',
                'description' => 'Заключительный этап перечневой олимпиады МФТИ.',
                'results' => ['Призёр', 'Победитель', 'Диплом II степени'],
            ],
            [
                'title' => 'Олимпиада «Физтех» по физике',
                'description' => 'Заключительный тур по углублённой программе физики.',
                'results' => ['Победитель', 'Призёр', 'Диплом III степени'],
            ],
            [
                'title' => 'Московская математическая олимпиада',
                'description' => 'Традиционная олимпиада по нестандартным математическим задачам.',
                'results' => ['Призёр', 'Похвальная грамота', 'Диплом II степени'],
            ],
            [
                'title' => 'Открытая олимпиада школьников по программированию',
                'description' => 'Финал всероссийского контеста по алгоритмам и структурам данных.',
                'results' => ['Диплом I степени', 'Диплом II степени', 'Финалист'],
            ],
            [
                'title' => 'Олимпиада «Ломоносов» по информатике',
                'description' => 'Олимпиада МГУ по программированию и дискретной математике.',
                'results' => ['Победитель', 'Призёр'],
            ],
            [
                'title' => 'Всесибирская открытая олимпиада школьников по физике',
                'description' => 'Заключительный этап олимпиады первого уровня.',
                'results' => ['Призёр', 'Диплом II степени', 'Диплом III степени'],
            ],
            [
                'title' => 'Турнир Ломоносова',
                'description' => 'Многопредметный интеллектуальный турнир для школьников.',
                'results' => ['Грамота по математике', 'Грамота по физике', 'Победитель'],
            ],
        ],
        AchievementKind::Certificate->value => [
            [
                'title' => 'Сертификат профильной смены ОЦ «Сириус»',
                'description' => 'Интенсивная образовательная программа по математике и информатике.',
                'results' => ['С отличием', 'Успешное завершение', null],
            ],
            [
                'title' => 'Сертификат курса «Алгоритмы и структуры данных»',
                'description' => 'Прохождение углублённого курса и защита итоговых задач.',
                'results' => ['С отличием', 'Успешное завершение', null],
            ],
            [
                'title' => 'Сертификат летней школы по программированию',
                'description' => 'Участие в профильной смене и командном соревновании.',
                'results' => ['Сертификат с отличием', 'Участник', null],
            ],
            [
                'title' => 'Сертификат интенсива по олимпиадной физике',
                'description' => 'Практикум по решению экспериментальных и олимпиадных задач.',
                'results' => ['Успешное завершение', null],
            ],
            [
                'title' => 'Сертификат курса по анализу данных и Python',
                'description' => 'Освоение прикладного анализа данных и визуализации.',
                'results' => ['С отличием', 'Успешное завершение', null],
            ],
            [
                'title' => 'Сертификат участника математической школы',
                'description' => 'Серия лекций и семинаров по дискретной математике и комбинаторике.',
                'results' => ['Успешное завершение', null],
            ],
        ],
        AchievementKind::Project->value => [
            [
                'title' => 'Веб-сервис для подготовки к олимпиадам',
                'description' => 'Платформа с подборками задач и автоматической проверкой решений.',
                'results' => ['Автор и разработчик', 'Победитель конкурса проектов'],
            ],
            [
                'title' => 'Численное моделирование физических процессов',
                'description' => 'Интерактивная симуляция колебаний и волновых явлений на Python.',
                'results' => ['Лауреат научной конференции', 'Автор проекта'],
            ],
            [
                'title' => 'Школьный бот расписания и замен',
                'description' => 'Telegram-бот для быстрого поиска замен и уведомлений учеников.',
                'results' => ['Автор и разработчик', 'Призёр школьной конференции'],
            ],
            [
                'title' => 'Система анализа результатов пробных экзаменов',
                'description' => 'Инструмент для отслеживания динамики баллов по предметам.',
                'results' => ['Тимлид команды', 'Автор и разработчик'],
            ],
            [
                'title' => 'Интерактивный тренажёр по стереометрии',
                'description' => '3D-визуализатор сечений многогранников для уроков геометрии.',
                'results' => ['Победитель хакатона', 'Призёр конкурса'],
            ],
            [
                'title' => 'Исследовательский проект по астрофизике',
                'description' => 'Обработка данных фотометрии переменных звёзд.',
                'results' => ['Лауреат конференции', 'Диплом I степени'],
            ],
            [
                'title' => 'Чат-бот для адаптации первокурсников и школьников',
                'description' => 'Справочный бот с базой знаний и картой кампуса.',
                'results' => ['Тимлид команды', 'Финалист хакатона'],
            ],
        ],
    ];

    /**
     * @var list<string>
     */
    private const array REJECTION_REASONS = [
        'Приложите ссылку на протокол или скан диплома.',
        'Уточните этап олимпиады и полученный результат.',
        'Недостаточно подтверждающих данных в описании.',
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::query()->where('email', 'admin@fms.local')->first();

        if (! $admin instanceof User) {
            return;
        }

        $this->seedDemoAchievements($admin);
        $this->seedMemberAchievements($admin);
    }

    private function seedDemoAchievements(User $admin): void
    {
        $pupil = User::query()->where('email', 'pupil@fms.local')->first();
        $alumnusWorking = User::query()->where('email', 'dmitry@fms.local')->first();

        if ($pupil instanceof User) {
            $olympiad = Achievement::query()->firstOrCreate(
                [
                    'user_id' => $pupil->id,
                    'kind' => AchievementKind::Olympiad,
                    'title' => 'Всероссийская олимпиада школьников по информатике (региональный этап)',
                ],
                [
                    'description' => 'Выступление на региональном этапе среди 10 классов.',
                    'year' => 2026,
                    'moderation_status' => AchievementModerationStatus::Approved,
                    'verified_at' => now(),
                    'verified_by_admin_id' => $admin->id,
                ],
            );

            $this->ensureDetailAndEvidence($olympiad, 'Призёр', 'https://olymp.example.org/results/2026');

            $project = Achievement::query()->firstOrCreate(
                [
                    'user_id' => $pupil->id,
                    'kind' => AchievementKind::Project,
                    'title' => 'Школьный бот расписания уроков',
                ],
                [
                    'description' => 'Telegram-бот для быстрого поиска замен и расписания классов.',
                    'year' => 2026,
                    'moderation_status' => AchievementModerationStatus::Pending,
                    'verified_at' => null,
                    'verified_by_admin_id' => null,
                ],
            );

            $this->ensureDetailAndEvidence($project, 'Автор и разработчик');
        }

        if ($alumnusWorking instanceof User) {
            $certificate = Achievement::query()->firstOrCreate(
                [
                    'user_id' => $alumnusWorking->id,
                    'kind' => AchievementKind::Certificate,
                    'title' => 'Сертификат ментора летней школы',
                ],
                [
                    'description' => 'Проведение проектной смены для школьников 9-11 классов.',
                    'year' => 2025,
                    'moderation_status' => AchievementModerationStatus::Approved,
                    'verified_at' => now(),
                    'verified_by_admin_id' => $admin->id,
                ],
            );

            $this->ensureDetailAndEvidence($certificate, null);
        }
    }

    private function seedMemberAchievements(User $admin): void
    {
        $members = User::query()
            ->where('role', UserRole::Member)
            ->withCount('achievements')
            ->get();

        $pool = $this->buildTemplatePool();

        foreach ($members as $member) {
            if ($member->achievements_count > 0) {
                continue;
            }

            $count = random_int(self::MIN_ACHIEVEMENTS_PER_USER, self::MAX_ACHIEVEMENTS_PER_USER);
            $selected = $this->pickDistinctTemplates($pool, $count);

            foreach ($selected as $item) {
                $this->createAchievementForMember($member, $admin, $item['kind'], $item['template']);
            }
        }
    }

    /**
     * @return list<array{kind: AchievementKind, template: array{title: string, description: string, results: list<?string>}}>
     */
    private function buildTemplatePool(): array
    {
        $pool = [];

        foreach (AchievementKind::cases() as $kind) {
            foreach (self::TEMPLATES[$kind->value] as $template) {
                $pool[] = [
                    'kind' => $kind,
                    'template' => $template,
                ];
            }
        }

        return $pool;
    }

    /**
     * @param  list<array{kind: AchievementKind, template: array{title: string, description: string, results: list<?string>}}>  $pool
     * @return list<array{kind: AchievementKind, template: array{title: string, description: string, results: list<?string>}}>
     */
    private function pickDistinctTemplates(array $pool, int $count): array
    {
        $shuffled = $pool;
        shuffle($shuffled);

        return array_slice($shuffled, 0, $count);
    }

    /**
     * @param  array{title: string, description: string, results: list<?string>}  $template
     */
    private function createAchievementForMember(
        User $member,
        User $admin,
        AchievementKind $kind,
        array $template,
    ): void {
        $year = $this->resolveYear($member);

        $factory = Achievement::factory()
            ->for($member)
            ->state([
                'kind' => $kind,
                'title' => $template['title'],
                'description' => $template['description'],
                'year' => $year,
            ]);

        $factory = $this->applyModerationState($factory, $member, $admin);
        $achievement = $factory->create();

        $result = $template['results'][array_rand($template['results'])];
        $evidenceUrl = $kind === AchievementKind::Olympiad || random_int(1, 100) <= 60
            ? sprintf('https://olymp.example.org/results/%d/%d', $year, $achievement->id)
            : null;

        $this->ensureDetailAndEvidence($achievement, $result, $evidenceUrl);
    }

    private function resolveYear(User $member): int
    {
        if ($member->isPupil()) {
            return random_int(2024, 2026);
        }

        $graduationYear = $member->school_graduation_year ?? 2020;
        $minYear = max(2015, $graduationYear - 2);
        $maxYear = min(2026, max($minYear, $graduationYear + 4));

        return random_int($minYear, $maxYear);
    }

    private function applyModerationState(
        AchievementFactory $factory,
        User $member,
        User $admin,
    ): AchievementFactory {
        if ($member->isAlumnus()) {
            return $factory->verified($admin);
        }

        $roll = random_int(1, 100);

        if ($roll <= 60) {
            return $factory->verified($admin);
        }

        if ($roll <= 85) {
            return $factory;
        }

        $reason = self::REJECTION_REASONS[array_rand(self::REJECTION_REASONS)];

        return $factory->rejected($admin, $reason);
    }

    private function ensureDetailAndEvidence(
        Achievement $achievement,
        ?string $result,
        ?string $evidenceUrl = null,
    ): void {
        AchievementDetail::query()->firstOrCreate(
            ['achievement_id' => $achievement->id],
            [
                'achievement_kind' => $achievement->kind,
                'result' => $result,
            ],
        );

        if ($evidenceUrl !== null) {
            AchievementEvidence::query()->firstOrCreate([
                'achievement_id' => $achievement->id,
                'url' => $evidenceUrl,
            ]);
        }
    }
}
