{{-- Account's long scroll: every section, one after another, as one column shows it. --}}
<native:scroll-view class="w-full flex-1 bg-theme-surface">
    <native:column class="w-full pt-6 pb-10">
        @include('native.partials.error')
        @include('native.partials.refresh-failed')

        @if ($user !== null)
            @include('native.partials.account.profile')

            @include('native.partials.account.color')

            @include('native.partials.account.timezone')

            @include('native.partials.account.pasteis')
        @endif

        @if ($user)
            @include('native.partials.account.remotes')
        @endif

        @if ($user)
            @include('native.partials.account.who-to-follow')
        @endif

        @include('native.partials.account.safety')

        @if ($offersApple)
            @include('native.partials.account.apple')
        @endif

        @include('native.partials.account.push')

        @include('native.partials.account.this-phone')

        @include('native.partials.account.sign-out')

        @include('native.partials.account.terms')

        @include('native.partials.account.delete')
    </native:column>
</native:scroll-view>
