<div>
    {{-- Back Link --}}
    <div class="mb-6">
        <a href="{{ route('dashboard') }}" class="text-sm text-text-muted hover:text-brand-gold" wire:navigate>
            &larr; Back to Dashboard
        </a>
    </div>

    {{-- Header --}}
    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold text-text-primary">New Session</h1>
        <p class="mt-1 text-sm text-text-muted">What would you like to brainstorm?</p>
    </div>

    {{-- Template Chips --}}
    <div class="mb-6">
        <div class="flex flex-wrap gap-2">
            @foreach ($templates as $template)
                <button
                    wire:click="useTemplate('{{ addslashes($template['prompt']) }}')"
                    class="rounded-full border border-surface-border-light bg-surface-card px-3 py-1.5 text-sm text-text-primary transition-colors hover:border-brand-gold hover:text-brand-gold"
                >
                    {{ $template['icon'] }} {{ $template['label'] }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- Prompt Textarea --}}
    <div class="mb-2">
        <textarea
            wire:model="prompt"
            rows="5"
            placeholder="Be specific — include context, preferences, and constraints"
            class="w-full resize-none rounded-xl border border-surface-border bg-surface-alt px-4 py-3 text-text-primary placeholder-text-dim focus:border-brand-gold focus:outline-none focus:ring-1 focus:ring-brand-gold"
        ></textarea>
        @error('prompt')
            <p class="mt-1 text-sm text-swipe-dislike">{{ $message }}</p>
        @enderror
    </div>

    <p class="mb-4 text-xs text-text-dim">
        Tip: Include who it's for, any constraints, your budget, and what you've already tried.
    </p>

    {{-- Enhancement Section --}}
    @if ($enableEnhancement)
        {{-- Enhancing State --}}
        @if ($enhancing)
            <div wire:poll.1s="checkEnhancement" class="mb-4 rounded-xl border border-brand-gold/30 bg-surface-alt p-4">
                <div class="flex items-center gap-3">
                    <svg class="h-5 w-5 animate-spin text-brand-gold" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span class="text-sm text-brand-gold">Enhancing your prompt...</span>
                </div>
            </div>

        {{-- Enhancement Failed --}}
        @elseif ($enhanceFailed)
            <div class="mb-4 rounded-xl border border-swipe-dislike/30 bg-surface-alt p-4">
                <p class="text-sm text-text-muted">Could not enhance the prompt. You can proceed with your original prompt.</p>
            </div>

        {{-- Enhancement Result --}}
        @elseif ($showEnhancement)
            <div class="mb-4 space-y-4 rounded-xl border border-brand-gold/30 bg-surface-alt p-4">
                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-brand-gold">Enhanced Prompt</label>
                    <textarea
                        wire:model="enhancedPrompt"
                        rows="4"
                        class="w-full resize-none rounded-lg border border-surface-border bg-surface-base px-3 py-2 text-sm text-text-primary focus:border-brand-gold focus:outline-none"
                    ></textarea>
                </div>

                {{-- Context Questions --}}
                @if (!empty($contextQuestions))
                    <div class="space-y-3">
                        @foreach ($contextQuestions as $qIndex => $question)
                            <div>
                                <p class="mb-1.5 text-sm font-medium text-text-primary">{{ $question['question'] }}</p>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($question['options'] as $option)
                                        <button
                                            wire:click="answerQuestion({{ $qIndex }}, '{{ addslashes($option) }}')"
                                            @class([
                                                'rounded-full border px-3 py-1 text-xs transition-colors',
                                                'border-brand-gold bg-brand-gold/20 text-brand-gold' => isset($contextAnswers[$question['question']]) && $contextAnswers[$question['question']] === $option,
                                                'border-surface-border-light bg-surface-card text-text-muted hover:border-brand-gold hover:text-brand-gold' => !isset($contextAnswers[$question['question']]) || $contextAnswers[$question['question']] !== $option,
                                            ])
                                        >
                                            {{ $option }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="flex gap-2">
                    <button
                        wire:click="useEnhanced"
                        class="flex-1 rounded-lg bg-brand-gold px-4 py-2 text-sm font-semibold text-surface-base transition-colors hover:bg-brand-gold-dark"
                    >
                        Use Enhanced
                    </button>
                    <button
                        wire:click="keepOriginal"
                        class="flex-1 rounded-lg border border-surface-border-light px-4 py-2 text-sm font-medium text-text-muted transition-colors hover:border-brand-gold hover:text-brand-gold"
                    >
                        Keep Original
                    </button>
                </div>
            </div>

        {{-- Enhance Button --}}
        @else
            <button
                wire:click="enhancePrompt"
                wire:loading.attr="disabled"
                class="mb-4 w-full rounded-xl border border-surface-border-light py-2.5 text-center text-sm font-medium text-text-muted transition-colors hover:border-brand-gold hover:text-brand-gold disabled:opacity-50"
            >
                Enhance Prompt
            </button>
        @endif
    @endif

    {{-- Generate Button --}}
    <button
        wire:click="startSession"
        wire:loading.attr="disabled"
        class="w-full rounded-xl bg-brand-gold py-3.5 text-center font-semibold text-surface-base transition-colors hover:bg-brand-gold-dark disabled:opacity-50"
    >
        <span wire:loading.remove wire:target="startSession">Generate Ideas</span>
        <span wire:loading wire:target="startSession" class="inline-flex items-center gap-2">
            <svg class="h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
            </svg>
            Creating session...
        </span>
    </button>
</div>
