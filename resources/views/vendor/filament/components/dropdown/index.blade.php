@props([
    'availableHeight' => null,
    'availableWidth' => null,
    'flip' => true,
    'maxHeight' => null,
    'offset' => 8,
    'placement' => null,
    'shift' => false,
    'size' => false,
    'sizePadding' => 16,
    'teleport' => false,
    'trigger' => null,
    'width' => null,
])

@php
    use Filament\Support\Enums\MaxWidth;
@endphp

<div
    x-data="{
        isOpen: false,
        panelStyle: 'display: none;',

        toggle: function (event) {
            if (this.isOpen) {
                this.close();
                return;
            }

            var trigger = this.$refs.trigger;
            var rect = trigger ? trigger.getBoundingClientRect() : { bottom: 100, top: 100, right: window.innerWidth - 20 };
            var spaceBelow = window.innerHeight - rect.bottom;
            var right = Math.max(8, window.innerWidth - rect.right);

            if (spaceBelow < 220 && rect.top > 220) {
                var bottom = window.innerHeight - rect.top + 6;
                this.panelStyle = 'display: block; position: fixed; z-index: 99999; right: ' + right + 'px; left: auto; bottom: ' + bottom + 'px; top: auto;';
            } else {
                var top = rect.bottom + 6;
                this.panelStyle = 'display: block; position: fixed; z-index: 99999; right: ' + right + 'px; left: auto; top: ' + top + 'px; bottom: auto;';
            }

            this.isOpen = true;
        },

        open: function (event) {
            if (! this.isOpen) {
                this.toggle(event);
            }
        },

        close: function () {
            this.isOpen = false;
            this.panelStyle = 'display: none;';
        },
    }"
    x-on:click.outside="close()"
    x-on:keydown.escape.window="close()"
    {{ $attributes->class(['fi-dropdown relative']) }}
>
    <div
        x-ref="trigger"
        x-on:click.stop="toggle($event)"
        {{ $trigger->attributes->class(['fi-dropdown-trigger flex cursor-pointer']) }}
    >
        {{ $trigger }}
    </div>

    @if (! \Filament\Support\is_slot_empty($slot))
        <div
            x-ref="panel"
            x-bind:style="panelStyle"
            style="display: none;"
            @if ($attributes->has('wire:key'))
                wire:ignore.self
                wire:key="{{ $attributes->get('wire:key') }}.panel"
            @endif
            @class([
                'fi-dropdown-panel fixed z-50 w-screen divide-y divide-gray-100 rounded-lg bg-white shadow-lg ring-1 ring-gray-950/5 dark:divide-white/5 dark:bg-gray-900 dark:ring-white/10',
                match ($width) {
                    MaxWidth::ExtraSmall, 'xs' => '!max-w-xs',
                    MaxWidth::Small, 'sm' => '!max-w-sm',
                    MaxWidth::Medium, 'md' => '!max-w-md',
                    MaxWidth::Large, 'lg' => '!max-w-lg',
                    MaxWidth::ExtraLarge, 'xl' => '!max-w-xl',
                    MaxWidth::TwoExtraLarge, '2xl' => '!max-w-2xl',
                    MaxWidth::ThreeExtraLarge, '3xl' => '!max-w-3xl',
                    MaxWidth::FourExtraLarge, '4xl' => '!max-w-4xl',
                    MaxWidth::FiveExtraLarge, '5xl' => '!max-w-5xl',
                    MaxWidth::SixExtraLarge, '6xl' => '!max-w-6xl',
                    MaxWidth::SevenExtraLarge, '7xl' => '!max-w-7xl',
                    null => '!max-w-[14rem]',
                    default => $width,
                },
                'overflow-y-auto' => $maxHeight || $size,
            ])
        >
            {{ $slot }}
        </div>
    @endif
</div>
