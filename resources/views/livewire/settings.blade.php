<div>
    {{-- Back --}}
    <div class="mb-6">
        <a href="{{ route('dashboard') }}" class="text-sm text-text-muted hover:text-brand-gold" wire:navigate>
            &larr; Back to Dashboard
        </a>
    </div>

    <h1 class="mb-6 font-display text-2xl font-bold text-text-primary">Settings</h1>

    {{-- LLM Providers Section --}}
    <div class="mb-8">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-text-muted">LLM Providers</h2>
            @if (!$showProviderForm)
                <button
                    wire:click="showAddForm"
                    class="rounded-lg bg-brand-gold px-3 py-1.5 text-xs font-semibold text-surface-base transition-colors hover:bg-brand-gold-dark"
                >
                    + Add Provider
                </button>
            @endif
        </div>

        {{-- Provider Form --}}
        @if ($showProviderForm)
            <div class="mb-4 rounded-xl border border-brand-gold/30 bg-surface-alt p-4">
                <h3 class="mb-4 text-sm font-semibold text-text-primary">
                    {{ $editingProviderId ? 'Edit Provider' : 'Add Provider' }}
                </h3>

                <div class="space-y-3">
                    <div>
                        <label class="mb-1 block text-xs text-text-muted">Name</label>
                        <input type="text" wire:model="providerName" placeholder="My OpenAI Provider"
                               class="w-full rounded-lg border border-surface-border bg-surface-base px-3 py-2 text-sm text-text-primary focus:border-brand-gold focus:outline-none" />
                        @error('providerName') <p class="mt-1 text-xs text-swipe-dislike">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-xs text-text-muted">Type</label>
                        <select wire:model="providerType"
                                class="w-full rounded-lg border border-surface-border bg-surface-base px-3 py-2 text-sm text-text-primary focus:border-brand-gold focus:outline-none">
                            @foreach ($providerTypes as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs text-text-muted">Endpoint URL</label>
                        <input type="url" wire:model="providerEndpoint" placeholder="https://api.openai.com/v1/chat/completions"
                               class="w-full rounded-lg border border-surface-border bg-surface-base px-3 py-2 text-sm text-text-primary focus:border-brand-gold focus:outline-none" />
                        @error('providerEndpoint') <p class="mt-1 text-xs text-swipe-dislike">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-xs text-text-muted">
                            API Key {{ $editingProviderId ? '(leave blank to keep existing)' : '' }}
                        </label>
                        <input type="password" wire:model="providerApiKey" placeholder="sk-..."
                               class="w-full rounded-lg border border-surface-border bg-surface-base px-3 py-2 text-sm text-text-primary focus:border-brand-gold focus:outline-none" />
                        @error('providerApiKey') <p class="mt-1 text-xs text-swipe-dislike">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-xs text-text-muted">Model</label>
                        <input type="text" wire:model="providerModel" placeholder="gpt-4o"
                               class="w-full rounded-lg border border-surface-border bg-surface-base px-3 py-2 text-sm text-text-primary focus:border-brand-gold focus:outline-none" />
                        @error('providerModel') <p class="mt-1 text-xs text-swipe-dislike">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center gap-2">
                        <input type="checkbox" wire:model="providerIsDefault" id="isDefault"
                               class="rounded border-surface-border text-brand-gold focus:ring-brand-gold" />
                        <label for="isDefault" class="text-sm text-text-muted">Set as default provider</label>
                    </div>
                </div>

                <div class="mt-4 flex gap-2">
                    <button wire:click="saveProvider"
                            class="flex-1 rounded-lg bg-brand-gold px-4 py-2 text-sm font-semibold text-surface-base transition-colors hover:bg-brand-gold-dark">
                        {{ $editingProviderId ? 'Update' : 'Add' }}
                    </button>
                    <button wire:click="cancelForm"
                            class="flex-1 rounded-lg border border-surface-border-light px-4 py-2 text-sm text-text-muted transition-colors hover:text-text-primary">
                        Cancel
                    </button>
                </div>
            </div>
        @endif

        {{-- Provider List --}}
        <div class="space-y-2">
            @forelse ($providers as $provider)
                <div class="rounded-xl border border-surface-border bg-surface-card p-4">
                    <div class="flex items-start justify-between">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-semibold text-text-primary">{{ $provider->name }}</span>
                                @if ($provider->is_default)
                                    <span class="rounded-full bg-brand-gold/20 px-2 py-0.5 text-xs font-medium text-brand-gold">Default</span>
                                @endif
                            </div>
                            <div class="mt-1 text-xs text-text-muted">
                                {{ $provider->type->value }} &middot; {{ $provider->model }} &middot; {{ $provider->endpoint_url }}
                            </div>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-2">
                        <button wire:click="editProvider('{{ $provider->id }}')"
                                class="rounded-lg border border-surface-border-light px-3 py-1 text-xs text-text-muted transition-colors hover:text-text-primary">
                            Edit
                        </button>
                        <button wire:click="testConnection('{{ $provider->id }}')"
                                class="rounded-lg border border-surface-border-light px-3 py-1 text-xs text-text-muted transition-colors hover:text-text-primary">
                            Test Connection
                        </button>
                        @if (!$provider->is_default)
                            <button wire:click="setDefault('{{ $provider->id }}')"
                                    class="rounded-lg border border-surface-border-light px-3 py-1 text-xs text-text-muted transition-colors hover:text-brand-gold">
                                Set Default
                            </button>
                        @endif
                        <button wire:click="confirmDelete('{{ $provider->id }}')"
                                class="rounded-lg border border-surface-border-light px-3 py-1 text-xs text-text-muted transition-colors hover:text-swipe-dislike">
                            Delete
                        </button>
                    </div>

                    {{-- Test Result --}}
                    @if ($testProviderId === $provider->id && $testResult)
                        <div class="mt-2">
                            @if ($testResult === 'success')
                                <p class="text-xs text-swipe-like">Connection successful</p>
                            @else
                                <p class="text-xs text-swipe-dislike">Connection failed</p>
                            @endif
                        </div>
                    @endif
                </div>
            @empty
                <div class="rounded-xl border border-surface-border bg-surface-card p-6 text-center text-sm text-text-muted">
                    No LLM providers configured. Add one above or configure via .env variables.
                </div>
            @endforelse
        </div>
    </div>

    {{-- Preference Profile Section --}}
    <div class="mb-8">
        <h2 class="mb-3 text-sm font-semibold uppercase tracking-wider text-text-muted">Preference Profile</h2>
        <p class="mb-4 text-xs text-text-muted">
            Your preference profile is built from swipe history and helps the AI tailor suggestions to your tastes.
        </p>

        {{-- Auto-generated profile (read-only) --}}
        @if ($autoProfile)
            <div class="mb-4">
                <label class="mb-1 block text-xs text-text-muted">Auto-generated profile</label>
                <div class="rounded-lg border border-surface-border bg-surface-base p-3 text-sm text-text-muted">
                    {{ $autoProfile }}
                </div>
            </div>
        @else
            <div class="mb-4 rounded-lg border border-surface-border bg-surface-base p-3 text-center text-xs text-text-dim">
                No auto-generated profile yet. Complete a session to start building one.
            </div>
        @endif

        {{-- Manual context (editable) --}}
        <div class="mb-4">
            <label class="mb-1 block text-xs text-text-muted">
                Your context (e.g. "My wife is called Jess, she loves photography")
            </label>
            <textarea
                wire:model="manualContext"
                rows="3"
                placeholder="Add personal context that helps the AI generate better suggestions..."
                class="w-full rounded-lg border border-surface-border bg-surface-base px-3 py-2 text-sm text-text-primary placeholder-text-dim focus:border-brand-gold focus:outline-none"
            ></textarea>
        </div>

        {{-- Include in prompts toggle --}}
        <div class="mb-4 flex items-center gap-2">
            <input type="checkbox" wire:model="includeInPrompts" id="includeInPrompts"
                   class="rounded border-surface-border text-brand-gold focus:ring-brand-gold" />
            <label for="includeInPrompts" class="text-sm text-text-muted">Include preferences in new session prompts</label>
        </div>

        <div class="flex gap-2">
            <button
                wire:click="savePreferences"
                class="rounded-lg bg-brand-gold px-4 py-2 text-sm font-semibold text-surface-base transition-colors hover:bg-brand-gold-dark"
            >
                Save Preferences
            </button>
            <button
                wire:click="confirmResetPreferences"
                class="rounded-lg border border-swipe-dislike/50 px-4 py-2 text-sm text-swipe-dislike transition-colors hover:bg-swipe-dislike/10"
            >
                Reset All
            </button>
        </div>
    </div>

    {{-- Reset Preferences Confirmation --}}
    @if ($showPreferenceReset)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 px-4" x-data x-on:keydown.escape.window="$wire.cancelResetPreferences()">
            <div class="w-full max-w-sm rounded-2xl bg-surface-alt p-6 shadow-xl">
                <h3 class="mb-2 font-display text-lg font-semibold text-text-primary">Reset Preferences?</h3>
                <p class="mb-6 text-sm text-text-muted">This will clear both the auto-generated profile and your manual context. This cannot be undone.</p>
                <div class="flex gap-3">
                    <button wire:click="cancelResetPreferences" class="flex-1 rounded-xl border border-surface-border-light px-4 py-2.5 text-sm font-medium text-text-primary">Cancel</button>
                    <button wire:click="resetPreferences" class="flex-1 rounded-xl bg-swipe-dislike px-4 py-2.5 text-sm font-semibold text-white">Reset</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Delete Confirmation Modal --}}
    @if ($deletingProviderId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 px-4" x-data x-on:keydown.escape.window="$wire.cancelDelete()">
            <div class="w-full max-w-sm rounded-2xl bg-surface-alt p-6 shadow-xl">
                <h3 class="mb-2 font-display text-lg font-semibold">Delete Provider?</h3>
                <p class="mb-6 text-sm text-text-muted">This will permanently remove this LLM provider configuration.</p>
                <div class="flex gap-3">
                    <button wire:click="cancelDelete" class="flex-1 rounded-xl border border-surface-border-light px-4 py-2.5 text-sm font-medium text-text-primary">Cancel</button>
                    <button wire:click="deleteProvider('{{ $deletingProviderId }}')" class="flex-1 rounded-xl bg-swipe-dislike px-4 py-2.5 text-sm font-semibold text-white">Delete</button>
                </div>
            </div>
        </div>
    @endif
</div>
