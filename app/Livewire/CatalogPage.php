<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\ExamSubject;
use App\Repositories\UserRepository;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class CatalogPage extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(as: 'graduation_year', except: '')]
    public string $graduationYear = '';

    #[Url(as: 'exam_subject_id', except: '')]
    public string $examSubjectId = '';

    public string $jumpToPage = '';

    public function updated(string $property): void
    {
        if (in_array($property, [
            'search',
            'graduationYear',
            'examSubjectId',
        ], true)) {
            $this->resetPage();
        }
    }

    public function goToInputPage(int $lastPage): void
    {
        if (! is_numeric($this->jumpToPage)) {
            return;
        }

        $target = max(1, min($lastPage, (int) $this->jumpToPage));
        $this->setPage($target);
        $this->jumpToPage = '';
    }

    public function resetFilters(): void
    {
        $this->reset([
            'search',
            'graduationYear',
            'examSubjectId',
            'jumpToPage',
        ]);

        $this->resetPage();
    }

    public function render(UserRepository $userRepository): View
    {
        $viewer = Auth::user();

        $filters = [
            'search' => $this->search,
            'graduation_year' => $this->graduationYear,
            'exam_subject_id' => $this->examSubjectId,
        ];

        $members = $userRepository->paginateCatalogForViewer($viewer, $filters);
        $graduationYears = $userRepository->availableGraduationYearsForViewer($viewer);
        $examSubjects = ExamSubject::query()->orderBy('name')->get();

        return view('livewire.catalog-page', [
            'members' => $members,
            'filters' => $filters,
            'graduationYears' => $graduationYears,
            'examSubjects' => $examSubjects,
        ])->layout('components.layouts.app', [
            'title' => 'Лента участников',
        ]);
    }
}
