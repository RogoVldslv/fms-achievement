<?php

declare(strict_types=1);

namespace Tests\Feature\Contacts;

use App\Enums\ContactRequestStatus;
use App\Enums\ContactVisibility;
use App\Enums\ProfileVisibility;
use App\Livewire\ProfilePage;
use App\Models\ContactRequest;
use App\Models\ContactType;
use App\Models\User;
use App\Models\UserContact;
use App\Services\ContactExchangeService;
use Database\Seeders\ContactTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ContactExchangeFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(ContactTypeSeeder::class);
    }

    public function test_guest_cannot_send_contact_request_and_sees_login_prompt(): void
    {
        $target = User::factory()
            ->alumnus()
            ->withProfileVisibility(ProfileVisibility::Public)
            ->withContactVisibility(ContactVisibility::OnRequest)
            ->create();

        $this->get(route('profiles.show', $target))
            ->assertOk()
            ->assertSee('Войти, чтобы увидеть контакты или отправить запрос')
            ->assertDontSee('Отправить запрос на контакты');

        Livewire::test(ProfilePage::class, ['user' => $target])
            ->call('sendContactRequest')
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('contact_requests', 0);
    }

    public function test_mutual_contact_exchange_shows_disclosure_banner_and_opens_private_contacts_both_ways(): void
    {
        $telegram = ContactType::query()->where('code', 'telegram')->firstOrFail();

        $sender = User::factory()
            ->pupil()
            ->withProfileVisibility(ProfileVisibility::Public)
            ->withContactVisibility(ContactVisibility::Private)
            ->create();
        UserContact::factory()->create([
            'user_id' => $sender->id,
            'contact_type_id' => $telegram->id,
            'value' => 'sender_private_tg',
        ]);

        $recipient = User::factory()
            ->alumnus()
            ->withProfileVisibility(ProfileVisibility::Public)
            ->withContactVisibility(ContactVisibility::Private)
            ->create();
        UserContact::factory()->create([
            'user_id' => $recipient->id,
            'contact_type_id' => $telegram->id,
            'value' => 'recipient_private_tg',
        ]);

        // Before request: neither sees the other's private contacts, and disclosure banner is visible
        $this->actingAs($sender);

        Livewire::test(ProfilePage::class, ['user' => $recipient])
            ->assertOk()
            ->assertDontSee('@recipient_private_tg')
            ->assertSee('взаимно открывают свои контакты')
            ->assertSee('Отправить запрос на контакты')
            ->call('sendContactRequest')
            ->assertHasNoErrors()
            ->assertSee('Запрос на обмен контактами отправлен.')
            ->assertSee('Запрос на обмен контактами отправлен и ожидает ответа');

        $requestRecord = ContactRequest::query()
            ->where('from_user_id', $sender->id)
            ->where('to_user_id', $recipient->id)
            ->firstOrFail();

        $this->assertSame(ContactRequestStatus::Pending, $requestRecord->status);

        // Duplicate send is blocked
        Livewire::test(ProfilePage::class, ['user' => $recipient])
            ->call('sendContactRequest')
            ->assertHasErrors('contact_request');

        // Recipient sees incoming pending notice
        $this->actingAs($recipient);

        Livewire::test(ProfilePage::class, ['user' => $sender])
            ->assertOk()
            ->assertSee('уже отправил вам входящий запрос')
            ->assertDontSee('@sender_private_tg');

        // Accept request -> BOTH sides now see each other's Private contacts!
        app(ContactExchangeService::class)->accept($recipient, $requestRecord);

        $this->actingAs($sender)
            ->get(route('profiles.show', $recipient))
            ->assertOk()
            ->assertSee('Взаимный обмен контактами открыт')
            ->assertSee('@recipient_private_tg');

        $this->actingAs($recipient)
            ->get(route('profiles.show', $sender))
            ->assertOk()
            ->assertSee('Взаимный обмен контактами открыт')
            ->assertSee('@sender_private_tg');

        // Revoke access -> Private contacts are hidden again in both directions
        app(ContactExchangeService::class)->revoke($sender, $requestRecord->refresh());

        $this->actingAs($sender)
            ->get(route('profiles.show', $recipient))
            ->assertOk()
            ->assertDontSee('@recipient_private_tg');

        $this->actingAs($recipient)
            ->get(route('profiles.show', $sender))
            ->assertOk()
            ->assertDontSee('@sender_private_tg');
    }

    public function test_user_cannot_send_contact_request_to_self_or_hidden_profile(): void
    {
        $member = User::factory()->pupil()->create();
        $adminsOnly = User::factory()->admin()->withProfileVisibility(ProfileVisibility::Admins)->create();
        $privateUser = User::factory()->alumnus()->withProfileVisibility(ProfileVisibility::Private)->create();

        $this->actingAs($member);

        Livewire::test(ProfilePage::class, ['user' => $member])
            ->call('sendContactRequest')
            ->assertForbidden();

        Livewire::test(ProfilePage::class, ['user' => $adminsOnly])
            ->assertForbidden();

        Livewire::test(ProfilePage::class, ['user' => $privateUser])
            ->assertForbidden();

        $this->assertDatabaseCount('contact_requests', 0);
    }

    public function test_user_can_resend_contact_request_after_decline_or_revoke(): void
    {
        $sender = User::factory()->pupil()->withProfileVisibility(ProfileVisibility::Public)->create();
        $recipient = User::factory()->alumnus()->withProfileVisibility(ProfileVisibility::Public)->create();

        $service = app(ContactExchangeService::class);
        $first = $service->send($sender, $recipient);
        $service->decline($recipient, $first);

        $this->actingAs($sender);

        Livewire::test(ProfilePage::class, ['user' => $recipient])
            ->call('sendContactRequest')
            ->assertHasNoErrors()
            ->assertSee('Запрос на обмен контактами отправлен.');

        $this->assertSame(
            2,
            ContactRequest::query()
                ->where('from_user_id', $sender->id)
                ->where('to_user_id', $recipient->id)
                ->count()
        );
    }
}
