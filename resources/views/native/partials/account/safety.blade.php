@use('App\Icons\Lucide')

<native:column ref="safety" class="w-full {{ ($inPane ?? false) ? 'pt-2' : 'pt-10' }}">
    @include('native.partials.settings-heading', [
        'title' => 'Safety',
        'description' => 'Everyone you mute or block, and a way to undo it.',
    ])

    <native:column class="w-full px-4 pt-4">
        <native:button ref="muted-and-blocked" variant="secondary" size="lg" :ios-icon-trailing="Lucide::ChevronRight->ios()" :android-icon-trailing="Lucide::ChevronRight->android()" @press="openSafety" class="w-full">Muted and blocked people</native:button>
    </native:column>
</native:column>
