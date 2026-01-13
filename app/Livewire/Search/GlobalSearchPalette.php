<?php

namespace App\Livewire\Search;

use App\Services\GlobalSearchService;
use Livewire\Attributes\Computed;
use Livewire\Component;

class GlobalSearchPalette extends Component
{
    public string $query = '';
    public int $highlightedIndex = 0;
    public int $limit = 5;

    public function open(): void
    {
        $this->reset(['query', 'highlightedIndex']);
        $this->dispatch('open-modal', 'global-search');
    }

    public function updatedQuery(): void
    {
        $this->highlightedIndex = 0;
    }

    public function moveDown(): void
    {
        $total = $this->totalResults;
        if ($total === 0) {
            return;
        }

        $this->highlightedIndex = ($this->highlightedIndex + 1) % $total;
    }

    public function moveUp(): void
    {
        $total = $this->totalResults;
        if ($total === 0) {
            return;
        }

        $this->highlightedIndex = ($this->highlightedIndex - 1 + $total) % $total;
    }

    public function selectHighlighted(): void
    {
        $results = $this->flattenResults($this->results);

        if (! isset($results[$this->highlightedIndex])) {
            return;
        }

        $this->redirect($results[$this->highlightedIndex]['url'], navigate: true);
    }

    public function selectResult(int $index): void
    {
        $results = $this->flattenResults($this->results);

        if (! isset($results[$index])) {
            return;
        }

        $this->redirect($results[$index]['url'], navigate: true);
    }

    #[Computed]
    public function results(): array
    {
        $user = auth()->user();

        if (! $user) {
            return [
                'clients' => [],
                'projects' => [],
                'tasks' => [],
            ];
        }

        return app(GlobalSearchService::class)->search(
            $this->query,
            $user,
            $this->limit
        );
    }

    #[Computed]
    public function totalResults(): int
    {
        return count($this->flattenResults($this->results));
    }

    protected function flattenResults(array $results): array
    {
        return array_merge(
            $results['clients'] ?? [],
            $results['projects'] ?? [],
            $results['tasks'] ?? []
        );
    }

    public function render()
    {
        return view('livewire.search.global-search-palette');
    }
}
