<?php

declare(strict_types=1);

namespace App\Modules\AiCopilot;

use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use App\Modules\AiCopilot\Livewire\AiCopilotWidget;

class AiCopilotServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            base_path('config/ai-copilot.php'),
            'ai-copilot',
        );
    }

    public function boot(): void
    {
        if (! config('ai-copilot.enabled', true)) {
            return;
        }

        // Register the Livewire component
        Livewire::component('ai-copilot.widget', AiCopilotWidget::class);
    }
}
