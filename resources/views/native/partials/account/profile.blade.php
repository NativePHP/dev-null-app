@use('App\Icons\Lucide')

<native:column ref="profile-information" class="w-full">
    @include('native.partials.settings-heading', [
        'title' => 'Profile information',
        'description' => 'Mirrored from GitHub when you sign in. To change any of it, change it on GitHub, then sync it here.',
    ])

    <native:row ref="profile-identity" class="w-full px-4 pt-5 gap-4 items-center">
        @include('native.partials.rail-avatar', ['user' => $user, 'lane' => $savedLane, 'size' => 56])
        <native:column class="flex-1 gap-[2]">
            <native:text font="semibold" class="text-base text-theme-ink" :max-lines="1">{{ $user->name }}</native:text>
            <native:text font="mono" class="text-sm text-theme-ink-muted" :max-lines="1">{{ $user->handle() }}</native:text>
        </native:column>
    </native:row>

    {{-- The web's hairline table: mono labels, and null in muted mono for what GitHub doesn't have. --}}
    <native:column ref="profile-fields" class="mx-4 mt-5 rounded-lg border border-theme-hairline bg-theme-surface">
        @foreach ($fields as $field)
            @if (! $loop->first)
                <native:column class="w-full h-[1] border-b border-theme-hairline" />
            @endif
            <native:row ref="field-{{ $field['label'] }}" class="w-full px-3 py-3 gap-3">
                <native:text font="mono" class="w-[88] text-[13px] text-theme-ink-muted">{{ $field['label'] }}</native:text>
                @if ($field['value'] === null)
                    <native:text font="mono" class="flex-1 text-[13px] text-theme-ink-muted">null</native:text>
                @else
                    <native:text class="flex-1 text-sm text-theme-ink">{{ $field['value'] }}</native:text>
                @endif
            </native:row>
        @endforeach
    </native:column>

    <native:column class="w-full px-4 pt-5 gap-2">
        <native:button ref="edit-on-github" :variant="$myColour" size="lg" :ios-icon-trailing="Lucide::ArrowUpRight->ios()" :android-icon-trailing="Lucide::ArrowUpRight->android()" @press="editOnGitHub" class="w-full">Edit on GitHub</native:button>
        {{-- The label stays put while it spins, so the button keeps its size. --}}
        <native:button ref="sync-github" variant="secondary" size="lg" :ios-icon="Lucide::RefreshCw->ios()" :android-icon="Lucide::RefreshCw->android()" :loading="$syncing" :disabled="$syncing" @press="syncProfile" class="w-full">Sync from GitHub</native:button>
        <native:text ref="synced-at" class="text-xs leading-relaxed text-theme-ink-muted">{{ $syncedAt }}</native:text>
        @if ($syncError)
            <native:text ref="sync-error" class="text-sm text-theme-destructive">{{ $syncError }}</native:text>
        @endif
    </native:column>
</native:column>
