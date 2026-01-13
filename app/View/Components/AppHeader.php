<?php

namespace App\View\Components;

use App\Support\HeaderContext;
use Illuminate\View\Component;
use Illuminate\View\View;

class AppHeader extends Component
{
    public array $breadcrumbs;
    public ?string $title;

    public function __construct()
    {
        $context = app(HeaderContext::class)->fromRequest(request());

        $this->title = $context['title'];
        $this->breadcrumbs = $context['breadcrumbs'];
    }

    public function render(): View
    {
        return view('components.app-header');
    }
}
