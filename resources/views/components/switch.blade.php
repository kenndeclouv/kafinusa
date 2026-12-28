{{-- resources/views/components/switch.blade.php --}}
{{--
    Usage:
    <x-switch wire:model="myVar" />
    <x-switch wire:model="myVar" size="sm" />
    <x-switch wire:model="myVar" size="md" />   ← default
    <x-switch wire:model="myVar" size="lg" />
--}}

@props([
    'name' => null,
    'checked' => false,
    'disabled' => false,
    'id' => null,
    'size' => 'md',
    'label' => null,
    'description' => null,
])

@php
    $inputId = $id ?? 'switch-' . uniqid();
@endphp

@once
    <style>
        /* ═══════════════════════════════════════════════
               x-switch — Neo-brutalism + Liquid Glass
               Visual state driven by CSS :has() — no JS timing issues.
            ═══════════════════════════════════════════════ */

        /* ── Size tokens (default = md) ── */
        .x-switch-label {
            --sw-track-w: 3.375rem;
            /* 54px */
            --sw-track-h: 1.5rem;
            /* 24px */
            --sw-pad: 2px;
            --sw-knob-w: 2rem;
            /* 32px */
            --sw-knob-h: 1.25rem;
            /* 20px */
            --sw-tx: 1.125rem;
            /* 54 - 4 - 32 = 18px */
            --sw-icon-bar-w: 0.5rem;
            --sw-icon-bar-h: 0.65rem;
            --sw-icon-ring: 0.55rem;
            --sw-icon-inset: 0.4rem;

            position: relative;
            display: inline-flex;
            align-items: center;
            cursor: pointer;
            -webkit-tap-highlight-color: transparent;
            user-select: none;
        }

        .x-switch-label[data-size="sm"] {
            --sw-track-w: 2.75rem;
            /* 44px */
            --sw-track-h: 1.25rem;
            /* 20px */
            --sw-pad: 2px;
            --sw-knob-w: 1.5rem;
            /* 24px */
            --sw-knob-h: 1rem;
            /* 16px */
            --sw-tx: 1rem;
            /* 44 - 4 - 24 = 16px */
            --sw-icon-bar-w: 0.35rem;
            --sw-icon-bar-h: 0.5rem;
            --sw-icon-ring: 0.4rem;
            --sw-icon-inset: 0.3rem;
        }

        .x-switch-label[data-size="lg"] {
            --sw-track-w: 4.25rem;
            /* 68px */
            --sw-track-h: 1.875rem;
            /* 30px */
            --sw-pad: 3px;
            --sw-knob-w: 2.5rem;
            /* 40px */
            --sw-knob-h: 1.5rem;
            /* 24px */
            --sw-tx: 1.375rem;
            /* 68 - 6 - 40 = 22px */
            --sw-icon-bar-w: 0.6rem;
            --sw-icon-bar-h: 0.8rem;
            --sw-icon-ring: 0.65rem;
            --sw-icon-inset: 0.5rem;
        }

        .x-switch-label[data-disabled="true"] {
            opacity: 0.45;
            cursor: not-allowed;
            pointer-events: none;
        }

        /* ── Native checkbox: hidden ── */
        .x-switch-input {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
            pointer-events: none;
        }

        /* ── Track ── */
        .x-switch-track {
            position: relative;
            display: inline-flex;
            align-items: center;
            width: var(--sw-track-w);
            height: var(--sw-track-h);
            border-radius: 9999px;
            padding: var(--sw-pad);
            flex-shrink: 0;
            transition:
                background 0.3s cubic-bezier(0.4, 0, 0.2, 1),
                box-shadow 0.35s cubic-bezier(0.4, 0, 0.2, 1);

            /* OFF */
            background: rgba(161, 161, 170, 0.20);
            box-shadow: inset 0 1px 3px rgba(0, 0, 0, 0.12);
        }

        .dark .x-switch-track {
            background: rgba(255, 255, 255, 0.08);
        }

        /* ── ON state via :has() — always in sync, no JS timing issues ── */
        .x-switch-label:has(.x-switch-input:checked) .x-switch-track {
            background: var(--color-accent);
            box-shadow:
                inset 0 1px 3px rgba(0, 0, 0, 0.10),
                0 0 0 3px color-mix(in srgb, var(--color-accent) 25%, transparent);
        }

        /* Focus ring */
        .x-switch-label:focus-within .x-switch-track {
            outline: 2px solid var(--color-accent);
            outline-offset: 2px;
        }

        /* ── Power-I icon (left, shows ON) ── */
        .x-switch-icon-on {
            position: absolute;
            left: var(--sw-icon-inset);
            top: 50%;
            transform: translateY(-50%);
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
            opacity: 0;
            transition: opacity 0.2s;
            z-index: 1;
        }

        .x-switch-label:has(.x-switch-input:checked) .x-switch-icon-on {
            opacity: 1;
        }

        .x-switch-icon-on svg {
            width: var(--sw-icon-bar-w);
            height: var(--sw-icon-bar-h);
            stroke: rgba(255, 255, 255, 0.9);
        }

        /* ── Power-O icon (right, shows when OFF) ── */
        .x-switch-icon-off {
            position: absolute;
            right: var(--sw-icon-inset);
            top: 50%;
            transform: translateY(-50%);
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
            opacity: 1;
            transition: opacity 0.2s;
            z-index: 1;
        }

        .x-switch-label:has(.x-switch-input:checked) .x-switch-icon-off {
            opacity: 0;
        }

        .x-switch-icon-off svg {
            width: var(--sw-icon-ring);
            height: var(--sw-icon-ring);
            stroke: rgba(100, 100, 120, 0.55);
        }

        .dark .x-switch-icon-off svg {
            stroke: rgba(255, 255, 255, 0.30);
        }

        /* ── Knob — clear optical liquid glass (0 blur, pure reflection + refraction) ── */
        .x-switch-knob {
            position: relative;
            width: var(--sw-knob-w);
            height: var(--sw-knob-h);
            border-radius: 9999px;
            flex-shrink: 0;
            z-index: 2;
            transform-origin: center center;
            transition:
                transform 0.5s cubic-bezier(0.34, 1.5, 0.64, 1),
                background 0.25s ease,
                box-shadow 0.25s ease;
            background: rgba(255, 255, 255, 0.92);
            box-shadow:
                inset 0 1.5px 0 0 rgba(255, 255, 255, 0.98),
                inset 0 -1px 0 0 rgba(0, 0, 0, 0.06),
                0 3px 8px rgba(0, 0, 0, 0.2),
                0 1px 2px rgba(0, 0, 0, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.65);
            isolation: isolate;
        }

        /* ON — slide right */
        .x-switch-label:has(.x-switch-input:checked) .x-switch-knob {
            transform: translateX(var(--sw-tx));
        }

        /* Press — clear liquid glass lens swells over track (no blur, pure refraction + reflection) */
        .x-switch-label:active .x-switch-knob {
            background: rgba(255, 255, 255, 0);
            backdrop-filter: url(#lg-switch-filter) saturate(1.5) brightness(1.1);
            -webkit-backdrop-filter: saturate(1.8) brightness(1.15) contrast(1.05);
            box-shadow:
                inset 0 0 0 1px rgba(255, 255, 255, 0.2),
                inset 1.5px 1.5px 0 rgba(255, 255, 255, 0.55),
                inset 0 0 10px rgba(255, 255, 255, 0.22),
                0 8px 24px rgba(0, 0, 0, 0.24);
            border-color: rgba(255, 255, 255, 0.45);
        }

        /* Press squish OFF */
        .x-switch-label:active:has(.x-switch-input:not(:checked)) .x-switch-knob {
            transform: scale(1.26, 1.24);
            transition: transform 0.18s cubic-bezier(0.34, 1.45, 0.64, 1);
        }

        /* Press squish ON */
        .x-switch-label:active:has(.x-switch-input:checked) .x-switch-knob {
            transform: translateX(var(--sw-tx)) scale(1.26, 1.24);
            transition: transform 0.18s cubic-bezier(0.34, 1.45, 0.64, 1);
        }
    </style>

    {{-- Clear Optical Liquid Glass SVG Filter for x-switch knob --}}
    <svg width="0" height="0" style="position: absolute" aria-hidden="true">
        <filter id="lg-switch-filter" x="0" y="0" width="100%" height="100%" color-interpolation-filters="sRGB">
            <feImage x="0" y="0" width="36" height="22" href="data:image/svg+xml;utf8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%2236%22%20height%3D%2222%22%20viewBox%3D%220%200%2036%2022%22%3E%3Cdefs%3E%3ClinearGradient%20id%3D%22Y%22%20x1%3D%220%22%20x2%3D%220%22%20y1%3D%224%25%22%20y2%3D%2296%25%22%3E%3Cstop%20offset%3D%220%25%22%20stop-color%3D%22%230F0%22%2F%3E%3Cstop%20offset%3D%22100%25%22%20stop-color%3D%22%23000%22%2F%3E%3C%2FlinearGradient%3E%3ClinearGradient%20id%3D%22X%22%20x1%3D%223%25%22%20x2%3D%2297%25%22%20y1%3D%220%22%20y2%3D%220%22%3E%3Cstop%20offset%3D%220%25%22%20stop-color%3D%22%23F00%22%2F%3E%3Cstop%20offset%3D%22100%25%22%20stop-color%3D%22%23000%22%2F%3E%3C%2FlinearGradient%3E%3C%2Fdefs%3E%3Crect%20width%3D%2236%22%20height%3D%2222%22%20fill%3D%22%23808080%22%2F%3E%3Cg%20filter%3D%22blur(1px)%22%3E%3Crect%20width%3D%2236%22%20height%3D%2222%22%20fill%3D%22%23000080%22%2F%3E%3Crect%20width%3D%2236%22%20height%3D%2222%22%20fill%3D%22url(%23Y)%22%20style%3D%22mix-blend-mode%3Ascreen%22%2F%3E%3Crect%20width%3D%2236%22%20height%3D%2222%22%20fill%3D%22url(%23X)%22%20style%3D%22mix-blend-mode%3Ascreen%22%2F%3E%3Crect%20x%3D%223%22%20y%3D%223%22%20width%3D%2230%22%20height%3D%2216%22%20rx%3D%228%22%20ry%3D%228%22%20fill%3D%22%23808080%22%20filter%3D%22blur(2px)%22%2F%3E%3C%2Fg%3E%3C%2Fsvg%3E" result="displacementMap" />
            <feDisplacementMap in="SourceGraphic" in2="displacementMap" scale="14" xChannelSelector="R" yChannelSelector="G" />
            <feColorMatrix type="matrix" result="displacedR" values="1 0 0 0 0  0 0 0 0 0  0 0 0 0 0  0 0 0 1 0" />
            <feDisplacementMap in="SourceGraphic" in2="displacementMap" scale="13" xChannelSelector="R" yChannelSelector="G" />
            <feColorMatrix type="matrix" result="displacedG" values="0 0 0 0 0  0 1 0 0 0  0 0 0 0 0  0 0 0 1 0" />
            <feDisplacementMap in="SourceGraphic" in2="displacementMap" scale="12" xChannelSelector="R" yChannelSelector="G" />
            <feColorMatrix type="matrix" result="displacedB" values="0 0 0 0 0  0 0 0 0 0  0 0 1 0 0  0 0 0 1 0" />
            <feBlend in="displacedR" in2="displacedG" mode="screen" result="rg" />
            <feBlend in="rg" in2="displacedB" mode="screen" />
        </filter>
    </svg>
@endonce

<label class="x-switch-label" data-size="{{ $size }}" data-disabled="{{ $disabled ? 'true' : 'false' }}"
    for="{{ $inputId }}">
    {{-- Hidden native checkbox --}}
    <input type="checkbox" id="{{ $inputId }}" class="x-switch-input"
        @if ($name) name="{{ $name }}" @endif
        @if ($attributes->has('value')) value="{{ $attributes->get('value') }}" @endif
        @if ($checked) checked @endif @if ($disabled) disabled @endif
        {{ $attributes->whereStartsWith(['wire:', 'x-model', 'x-bind', 'x-', '@', ':']) }}>

    {{-- Visual Track —— visual state is driven purely by CSS :has(), no JS needed ── --> --}}
    <div class="x-switch-track" role="switch" aria-checked="{{ $checked ? 'true' : 'false' }}">

        {{-- Power ON icon: I (left) --}}
        <span class="x-switch-icon-on">
            <svg viewBox="0 0 6 10" fill="none" stroke-width="2.2" stroke-linecap="round">
                <line x1="3" y1="1" x2="3" y2="9" />
            </svg>
        </span>

        {{-- Power OFF icon: O (right) --}}
        <span class="x-switch-icon-off">
            <svg viewBox="0 0 10 10" fill="none" stroke-width="2" stroke-linecap="round">
                <circle cx="5" cy="5" r="3.5" />
            </svg>
        </span>

        {{-- Pill knob --}}
        <div class="x-switch-knob"></div>
    </div>

    {{-- Label & Description --}}
    @if ($label || $description)
        <div class="ml-3 flex flex-col justify-center">
            @if ($label)
                <span class="text-sm font-medium text-zinc-900 dark:text-white">{{ $label }}</span>
            @endif
            @if ($description)
                <span class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5 leading-tight">{{ $description }}</span>
            @endif
        </div>
    @endif
</label>

@once
    <script>
        (function() {
            'use strict';

            // Only sync aria-checked for accessibility (visual is handled by CSS :has())
            function syncAria(input) {
                var label = input.closest('.x-switch-label');
                var track = label ? label.querySelector('.x-switch-track') : null;
                if (!track) return;
                track.setAttribute('aria-checked', input.checked ? 'true' : 'false');
            }

            function initSwitches() {
                document.querySelectorAll('.x-switch-input').forEach(function(input) {
                    syncAria(input);
                    if (input._xSwitchBound) return;
                    input._xSwitchBound = true;
                    input.addEventListener('change', function() {
                        syncAria(input);
                    });
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initSwitches);
            } else {
                initSwitches();
            }

            document.addEventListener('livewire:commit', function() {
                requestAnimationFrame(initSwitches);
            });
            document.addEventListener('livewire:navigated', function() {
                requestAnimationFrame(initSwitches);
            });
        })
        ();
    </script>
@endonce
