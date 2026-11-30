@php
    use Brewless\Filament\Widgets\EdgeStatusWidget;
@endphp

<x-filament-widgets::widget class="brewless-edge-status-widget">
    <div wire:poll.{{ $this->getPollingInterval() }}>
        <x-filament::section :heading="__('brewless-filament::edge.widget.heading')">
            @if (! $configured)
                <p>{{ __('brewless-filament::edge.widget.not_configured') }}</p>
            @elseif ($error !== null)
                <p>{{ __('brewless-filament::edge.widget.error') }}</p>
                <p style="opacity: 0.7; font-size: 0.875rem">{{ $error }}</p>
            @elseif ($status !== null)
                <dl
                    style="
                        display: grid;
                        grid-template-columns: repeat(auto-fit, minmax(10rem, 1fr));
                        gap: 1rem;
                        margin-bottom: 1rem;
                    "
                >
                    <div>
                        <dt style="opacity: 0.7; font-size: 0.875rem">
                            {{ __('brewless-filament::edge.widget.publishing') }}
                        </dt>
                        <dd>
                            <x-filament::badge :color="$status->publish ? 'success' : 'gray'">
                                {{ __('brewless-filament::edge.widget.'.($status->publish ? 'on' : 'off')) }}
                            </x-filament::badge>
                        </dd>
                    </div>
                    <div>
                        <dt style="opacity: 0.7; font-size: 0.875rem">
                            {{ __('brewless-filament::edge.widget.last') }}
                        </dt>
                        <dd>
                            @if ($status->last === null)
                                {{ __('brewless-filament::edge.widget.never') }}
                            @else
                                <span title="{{ $status->last->at?->toIso8601String() }}">
                                    {{ $status->last->at?->diffForHumans() ?? '' }}
                                </span>
                                ·
                                {{ __('brewless-filament::edge.widget.counts', ['published' => $status->last->published, 'removed' => $status->last->removed, 'not_kept' => $status->last->notKept, 'failed' => $status->last->failed]) }}
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt style="opacity: 0.7; font-size: 0.875rem">
                            {{ __('brewless-filament::edge.widget.redirects') }}
                        </dt>
                        <dd>{{ $status->redirects }}</dd>
                    </div>
                    <div>
                        <dt style="opacity: 0.7; font-size: 0.875rem">
                            {{ __('brewless-filament::edge.widget.waiting') }}
                        </dt>
                        <dd>{{ $status->waiting }}</dd>
                    </div>
                </dl>

                @if ($recent === [])
                    <p style="opacity: 0.7">{{ __('brewless-filament::edge.widget.nothing_recent') }}</p>
                @else
                    <ul style="display: grid; gap: 0.5rem">
                        @foreach ($recent as $publication)
                            <li style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; min-width: 0">
                                <x-filament::badge :color="EdgeStatusWidget::color($publication->outcome)">
                                    {{ __('brewless-filament::edge.outcomes.'.($publication->outcome ?? 'waiting')) }}
                                </x-filament::badge>
                                <span
                                    style="
                                        overflow-wrap: anywhere;
                                        font-family: ui-monospace, monospace;
                                        font-size: 0.875rem;
                                    "
                                >
                                    {{ $publication->path }}
                                </span>
                                @if ($publication->at !== null)
                                    <span
                                        style="opacity: 0.6; font-size: 0.75rem"
                                        title="{{ $publication->at->toIso8601String() }}"
                                    >
                                        {{ $publication->at->diffForHumans() }}
                                    </span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            @endif
        </x-filament::section>
    </div>
</x-filament-widgets::widget>
