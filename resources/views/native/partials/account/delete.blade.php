<native:column ref="delete-section" class="w-full {{ ($inPane ?? false) ? 'pt-2' : 'pt-12' }}">
    @include('native.partials.settings-heading', [
        'title' => 'Delete account',
        'description' => "Removes your /dev/null account, every commit and reply you've made, and everyone you follow. Replies others left under your commits go too. Replies under your replies stay, hanging off a [deleted] tombstone. Your GitHub account is not touched.",
    ])

    <native:column class="w-full px-4 pt-4">
        <native:button ref="delete-account" variant="destructive" size="lg" @press="confirmDeleteAccount" class="w-full">Delete account</native:button>
    </native:column>
</native:column>
