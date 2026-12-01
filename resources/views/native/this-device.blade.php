{{--
    Laid out like the web's profile settings: a section each, with its heading, on the surface. The full-width buttons
    are large, as Sign in on dev-null.sh is, and the main ones wear your colour.
--}}
<native:column class="w-full h-full bg-theme-surface">
    @include('native.partials.colour-sheet')

    @include('native.partials.account.scroll')

    {{-- After the page, so the rows it adds and takes away never change the ids of the page's own nodes, which would
         scroll it back to the top. --}}
    @include('native.partials.timezone-sheet')
</native:column>
