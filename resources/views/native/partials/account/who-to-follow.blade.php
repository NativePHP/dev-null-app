{{-- The web's Who to follow setting, in its words, as a switch like the others here. --}}
<native:column ref="who-to-follow-setting" class="w-full {{ ($inPane ?? false) ? 'pt-2' : 'pt-10' }}">
    <native:row class="w-full px-4 gap-6 items-start">
        <native:column class="flex-1 gap-2">
            @unless ($inPane ?? false)
                <native:text font="semibold" class="text-lg text-theme-ink">Who to follow</native:text>
            @endunless
            <native:text class="text-sm leading-relaxed text-theme-ink-muted">Three people you might want to follow, in your log.</native:text>
        </native:column>
        <native:toggle ref="who-to-follow-switch" :value="$showsWhoToFollow" @change="setShowsWhoToFollow" a11y-label="Who to follow" />
    </native:row>
</native:column>
