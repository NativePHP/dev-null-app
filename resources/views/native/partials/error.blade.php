{{-- A screen's error, in red. A second copy on the same screen, like Account's sidebar beside its Safety pane, passes
    its own ref as $bannerRef. --}}
@if ($error)
    <native:column ref="{{ $bannerRef ?? 'error' }}" class="w-full px-4 py-3 bg-theme-surface">
        <native:text class="text-sm text-theme-destructive">{{ $error }}</native:text>
    </native:column>
@endif
