<?php

namespace App\Livewire;

use App\Services\AiAssistantService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Session;
use Livewire\Component;

class AiAssistant extends Component
{
    public string $prompt = '';

    #[Session(key: 'ai_assistant_messages')]
    public array $messages = [];

    public function send(string $quickPrompt = ''): void
    {
        Gate::authorize('ai_assistant:use');

        $text = trim($quickPrompt !== '' ? $quickPrompt : $this->prompt);
        if ($text === '') {
            return;
        }

        $this->prompt = '';
        $this->messages[] = ['role' => 'user', 'text' => $text];

        $service = new AiAssistantService();
        $reply = $service->ask($text, array_slice($this->messages, 0, -1));

        $this->messages[] = ['role' => 'assistant', 'text' => $reply];
        $this->dispatch('ai-replied');
    }

    public function clearChat(): void
    {
        Gate::authorize('ai_assistant:use');

        $this->messages = [];
    }

    public function render()
    {
        return view('components.ai-assistant');
    }
}
