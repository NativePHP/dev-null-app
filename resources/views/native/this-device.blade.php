{{--
    Laid out like the web's profile settings: a section each, with its heading, on the surface. The full-width buttons
    are large, as Sign in on dev-null.sh is, and the main ones wear your colour.

    On iOS the two-column host draws it. On one column it shows the long scroll alone, under the screen's own bar.
    Wide, the sidebar sits on the left and the row picked on the right: its sections, each with its own title when
    there are several, or for Safety the muted and blocked lists themselves. Only the layout the host reports is
    drawn, so no ref is ever on screen twice.
--}}
<native:column class="w-full h-full bg-theme-surface">
    @include('native.partials.colour-sheet')

    @if ($usesHost)
        <native:adaptive-feed native:key="account" split-rule="pad-or-landscape" :primary-width="320" :depth="$wide && $selected !== null ? 1 : 0" :intent-revision="$navigationRevision" @change="hostChanged" class="w-full h-full">
            {{-- The host always needs a primary page. On one column it never shows it, so it's left empty. --}}
            <native:column native:key="account-sidebar" class="w-full h-full">
                @if ($wide)
                    @include('native.partials.account.sidebar')
                @endif
                <native:adaptive-bar title="Account" :back="true" />
            </native:column>
            <native:adaptive-placeholder native:key="account-placeholder" class="w-full h-full">
                <native:column class="w-full h-full bg-theme-surface" />
            </native:adaptive-placeholder>
            @if ($wide)
                @if ($selected !== null)
                    <native:adaptive-detail native:key="account-section-{{ $selected->value }}" :identity="'section-'.$selected->value" class="w-full h-full">
                        @if ($selected === \App\Devnull\AccountSection::Safety)
                            <native:safety key="account-safety" />
                        @else
                            @php($paneSections = $selected->sections($offersApple))
                            <native:scroll-view class="w-full h-full bg-theme-surface">
                                <native:column class="w-full pt-4 pb-10">
                                    @foreach ($paneSections as $paneSection)
                                        @include('native.partials.account.'.$paneSection, ['inPane' => count($paneSections) === 1])
                                    @endforeach
                                </native:column>
                            </native:scroll-view>
                        @endif
                        <native:adaptive-bar :title="$selected->title()" />
                    </native:adaptive-detail>
                @endif
            @else
                <native:adaptive-collapsed native:key="account-scroll" class="w-full h-full">
                    <native:column class="w-full h-full">
                        @include('native.partials.account.scroll')
                    </native:column>
                </native:adaptive-collapsed>
            @endif
        </native:adaptive-feed>
    @else
        @include('native.partials.account.scroll')
    @endif

    {{-- After the page, so the rows it adds and takes away never change the ids of the page's own nodes, which would
         scroll it back to the top. --}}
    @include('native.partials.timezone-sheet')
</native:column>
