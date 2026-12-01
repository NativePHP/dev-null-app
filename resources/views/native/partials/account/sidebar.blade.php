{{--
    Account's sidebar on a wide window: a row for each section it can show, in the long scroll's order, and Terms and
    privacy, Delete account and Sign out apart at the bottom. The open section takes the wash, as the Log marks its
    open commit. Sign out opens nothing beside it: it asks you to confirm.
--}}
<native:scroll-view class="w-full h-full bg-theme-surface">
    <native:column class="w-full pt-2 pb-10">
        {{-- Their own refs, as the Safety pane beside them has its own banners. --}}
        @include('native.partials.error', ['bannerRef' => 'account-error'])
        @include('native.partials.refresh-failed', ['bannerRef' => 'account-refresh-failed'])

        @foreach ($sections as $section)
            @if ($section->setApart() && ! ($sections[$loop->index - 1] ?? $section)->setApart())
                <native:column class="w-full h-[1] mt-4 mb-4 mx-4 border-b border-theme-hairline" />
            @endif
            @php($open = $selected === $section)
            <native:pressable ref="section-{{ $section->value }}" @press="selectSection('{{ $section->value }}')" a11y-label="{{ $section->title() }}{{ $open ? ', selected' : '' }}">
                <native:row class="mx-2 px-3 py-3 gap-3 items-center rounded-lg {{ $open ? 'bg-theme-wash' : 'bg-theme-surface' }}">
                    <native:icon :ios="$section->icon()->ios()" :android="$section->icon()->android()" :size="18" class="{{ $section === \App\Devnull\AccountSection::Delete ? 'text-theme-destructive' : 'text-theme-ink-muted' }}" />
                    <native:text class="flex-1 text-[15px] {{ $section === \App\Devnull\AccountSection::Delete ? 'text-theme-destructive' : 'text-theme-ink' }}">{{ $section->title() }}</native:text>
                </native:row>
            </native:pressable>
        @endforeach
    </native:column>
</native:scroll-view>
