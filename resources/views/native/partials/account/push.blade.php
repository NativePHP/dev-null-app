@use('App\Icons\Lucide')

<native:column ref="push-notifications" class="w-full {{ ($inPane ?? false) ? 'pt-2' : 'pt-10' }}">
    @include('native.partials.settings-heading', [
        'title' => 'Push notifications',
        'description' => 'What devnull tells you about when the app is closed, on every device you sign in on.',
    ])

    {{-- Always here, even once the tabs' prompt is dismissed. The phone only asks once: after a no, they come back on in its own Settings, so the button goes there. --}}
    <native:column class="w-full px-4 pt-4 gap-2">
        @if ($pushPermission === 'denied')
            <native:button ref="open-push-settings" variant="secondary" size="lg" :ios-icon="Lucide::BellOff->ios()" :android-icon="Lucide::BellOff->android()" @press="openPushSettings" class="w-full">Turn on in Settings</native:button>
            <native:text class="text-xs leading-relaxed text-theme-ink-muted">Notifications are off for devnull on this device.</native:text>
        @else
            <native:button ref="enroll-push" variant="secondary" size="lg" :ios-icon="($pushOn ? Lucide::Check : Lucide::Bell)->ios()" :android-icon="($pushOn ? Lucide::Check : Lucide::Bell)->android()" :disabled="$pushOn" @press="enrollPush" class="w-full">{{ $pushOn ? 'Notifications are on' : 'Turn on notifications' }}</native:button>
        @endif
    </native:column>

    {{-- Which kinds devnull sends, for you on every phone. Only once this phone gets them, and devnull has said. --}}
    @if ($pushOn && $pushPreferences !== [])
        <native:column class="w-full pt-2">
            @foreach (\App\NativeComponents\ThisDevice::PushKinds as $kind => $label)
                <native:row ref="push-{{ $kind }}" class="w-full px-4 pt-4 gap-6 items-center">
                    <native:text font="medium" class="flex-1 text-[15px] text-theme-ink">{{ $label }}</native:text>
                    <native:toggle ref="push-{{ $kind }}-switch" :value="$pushPreferences[$kind]" @change="setPushPreference('{{ $kind }}')" :a11y-label="$label.' notifications'" />
                </native:row>
            @endforeach
            @if ($pushPreferencesError)
                <native:text ref="push-preferences-error" class="w-full px-4 pt-2 text-sm text-theme-destructive">{{ $pushPreferencesError }}</native:text>
            @endif
        </native:column>
    @endif
</native:column>
