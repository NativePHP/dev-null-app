@use('App\Icons\Ios')

<native:column ref="apple" class="w-full {{ ($inPane ?? false) ? 'pt-2' : 'pt-10' }}">
    @include('native.partials.settings-heading', ['title' => 'Apple ID'])

    <native:column class="mx-4 mt-4 rounded-lg border border-theme-hairline bg-theme-surface">
        <native:row class="w-full px-3 py-3 gap-3">
            <native:text font="mono" class="w-[88] text-[13px] text-theme-ink-muted">apple id</native:text>
            <native:text ref="apple-status" font="mono" class="flex-1 text-[13px] text-theme-ink">{{ $appleStatus }}</native:text>
        </native:row>
    </native:column>

    <native:column class="w-full px-4 pt-2">
        <native:text class="text-xs leading-relaxed text-theme-ink-muted">A quicker way back in on a new device. The account is still your GitHub one.</native:text>
    </native:column>

    @if ($appleLinked === false)
        {{-- Apple's black button (white in dark mode, the theme's accent) with its logo, as Apple's guidelines ask. --}}
        <native:column class="w-full px-4 pt-4">
            <native:button ref="link-apple" variant="accent" size="lg" :ios-icon="Ios::AppleLogo" @press="linkApple" class="w-full">Sign in with Apple</native:button>
        </native:column>
    @elseif ($appleLinked === true)
        <native:column class="w-full px-4 pt-4">
            <native:button ref="unlink-apple" variant="secondary" size="lg" @press="confirmUnlinkApple" class="w-full">Unlink Apple ID</native:button>
        </native:column>
    @endif
</native:column>
