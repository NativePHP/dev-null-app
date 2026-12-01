@use('App\Icons\Lucide')

<native:column ref="this-phone" class="w-full {{ ($inPane ?? false) ? 'pt-2' : 'pt-10' }}">
    @include('native.partials.settings-heading', [
        'title' => 'This device',
        'description' => 'Signed in with a key that stays on this device. dev-null.sh lists it by this fingerprint.',
    ])

    {{-- dev-null.sh lists each phone by name and fingerprint, so this is how you tell which one is this phone. --}}
    <native:column class="mx-4 mt-4 rounded-lg border border-theme-hairline bg-theme-surface">
        <native:row ref="fingerprint" class="w-full px-3 py-3 gap-3 select-text">
            <native:text font="mono" class="w-[88] text-[13px] text-theme-ink-muted">fingerprint</native:text>
            <native:text font="mono" class="flex-1 text-[13px] text-theme-ink">{{ $fingerprint ?: 'null' }}</native:text>
        </native:row>
        @if ($remote !== null)
            <native:column class="w-full h-[1] border-b border-theme-hairline" />
            <native:row ref="remote" class="w-full px-3 py-3 gap-3">
                <native:text font="mono" class="w-[88] text-[13px] text-theme-ink-muted">remote</native:text>
                <native:text font="mono" class="flex-1 text-[13px] text-theme-ink">{{ $remote }}</native:text>
            </native:row>
        @endif
    </native:column>

    <native:column class="w-full px-4 pt-4">
        <native:button ref="devices" variant="secondary" size="lg" :ios-icon="Lucide::TabletSmartphone->ios()" :android-icon="Lucide::TabletSmartphone->android()" @press="openDevices" class="w-full">Your devices on dev-null.sh</native:button>
    </native:column>
</native:column>
