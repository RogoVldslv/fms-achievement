<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Enums\ContactVisibility;
use App\Enums\ProfileVisibility;
use App\Models\User;
use App\Repositories\ContactRequestRepository;
use App\Repositories\UserRepository;
use App\Services\ContactExchangeService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Livewire\Component;

class ProfilePage extends Component
{
    public User $profile;

    public ?string $statusMessage = null;

    public function mount(User $user): void
    {
        Gate::authorize('view', $user);

        $this->profile = $user;
    }

    public function sendContactRequest(ContactExchangeService $contactExchangeService): void
    {
        $actor = Auth::user();
        if (! $actor instanceof User) {
            $this->redirectRoute('login');

            return;
        }

        Gate::authorize('requestContacts', $this->profile);

        try {
            $contactExchangeService->send($actor, $this->profile);
        } catch (InvalidArgumentException $exception) {
            $this->addError('contact_request', $exception->getMessage());

            return;
        }

        $this->resetErrorBag('contact_request');
        $this->statusMessage = 'Запрос на обмен контактами отправлен.';
    }

    public function render(
        UserRepository $userRepository,
        ContactRequestRepository $contactRequestRepository,
    ): View {
        $viewer = Auth::user();
        $canViewContacts = Gate::allows('viewContacts', $this->profile);
        $profile = $userRepository->loadProfileForView($this->profile, includeContacts: $canViewContacts);

        $activeContactRequest = $viewer instanceof User && $viewer->id !== $profile->id
            ? $contactRequestRepository->findActiveBetween($viewer, $profile)
            : null;

        return view('livewire.profile-page', [
            'profile' => $profile,
            'viewer' => $viewer,
            'canViewContacts' => $canViewContacts,
            'canRequestContacts' => $viewer instanceof User && Gate::allows('requestContacts', $profile),
            'viewerHasPrivateProfile' => $viewer instanceof User
                && ($viewer->profile_visibility ?? ProfileVisibility::Public) === ProfileVisibility::Private,
            'viewerHasPrivateContacts' => $viewer instanceof User
                && ($viewer->contact_visibility ?? ContactVisibility::Private) === ContactVisibility::Private,
            'recipientAcceptsContactRequests' => ($profile->contact_visibility ?? ContactVisibility::Private) === ContactVisibility::OnRequest,
            'activeContactRequest' => $activeContactRequest,
        ])->layout('components.layouts.app', [
            'title' => $profile->fullName(),
        ]);
    }
}
