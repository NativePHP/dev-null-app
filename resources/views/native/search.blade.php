{{--
    The web's search: one field for developers or commits. Before you type, the web's searches to try. Then the
    developers whose name or handle matches, then the organizations with a page: the square avatar, name, handle and bio
    the web's search shows, laid out like a developer's row, and a tap opens their page. Then the commits nearest in
    meaning, on a rail of their own as the web's results page draws them. A term with nothing near it answers in git's
    voice.
--}}
<native:column class="w-full h-full bg-theme-surface items-center">
    @include('native.partials.error')
    @include('native.partials.refresh-failed')
    @include('native.partials.commit-sheet')
    @include('native.partials.live-stream-sheet')

    <native:column class="w-full px-4 py-3 bg-theme-surface {{ \App\Devnull\Display::ReadableColumn }}">
        @include('native.partials.people-search', ['placeholder' => 'Search developers or commits', 'autofocus' => $autofocus, 'a11yLabel' => 'Search developers or commits'])
    </native:column>
    <native:column class="w-full h-[1] border-b border-theme-hairline {{ \App\Devnull\Display::ReadableColumn }}" />

    <native:list native:key="search" ref="search-results" class="w-full flex-1 bg-theme-surface {{ \App\Devnull\Display::ReadableColumn }}">
        @if ($term === '')
            <native:row ref="search-suggestions-heading" class="w-full px-4 pt-6 pb-3 gap-2 items-center bg-theme-surface">
                <native:icon :ios="\App\Icons\Lucide::Sparkles->ios()" :android="\App\Icons\Lucide::Sparkles->android()" :size="16" class="text-theme-primary" />
                <native:text font="semibold" class="text-base text-theme-ink">Try searching for…</native:text>
            </native:row>
            @foreach (\App\NativeComponents\Search::Suggestions as $suggestion)
                <native:column native:key="suggestion-{{ \Illuminate\Support\Str::slug($suggestion) }}" class="w-full px-4 pb-2 bg-theme-surface">
                    <native:pressable ref="suggestion-{{ \Illuminate\Support\Str::slug($suggestion) }}" @press="pick('{{ $suggestion }}')" class="w-full rounded-lg border border-theme-hairline bg-theme-background" a11y-label="Search for {{ $suggestion }}">
                        <native:row class="w-full px-4 py-[10] gap-3 items-center">
                            <native:text class="flex-1 text-sm text-theme-ink" :max-lines="1">{{ $suggestion }}</native:text>
                            <native:icon :ios="\App\Icons\Lucide::ChevronRight->ios()" :android="\App\Icons\Lucide::ChevronRight->android()" :size="16" class="text-theme-ink-muted" />
                        </native:row>
                    </native:pressable>
                </native:column>
            @endforeach
        @else
            @if ($people !== [])
                <native:row ref="developers-heading" class="w-full min-h-[44] px-4 py-3 border-b border-theme-hairline bg-theme-surface">
                    <native:text font="semibold" class="text-base text-theme-ink">Developers</native:text>
                </native:row>
                @foreach ($people as $person)
                    @include('native.partials.connection', ['person' => $person, 'isMe' => $person->user->username === $viewer?->username, 'showsFollowsYou' => true, 'myColour' => $myColour])
                @endforeach
            @endif

            @if ($organizations !== [])
                <native:row ref="organizations-heading" class="w-full min-h-[44] px-4 py-3 border-b border-theme-hairline bg-theme-surface">
                    <native:text font="semibold" class="text-base text-theme-ink">Organizations</native:text>
                </native:row>
                @foreach ($organizations as $organization)
                    <native:pressable native:key="organization-{{ $organization->id }}" ref="organization-{{ $organization->username }}" @press="openOrganization('{{ $organization->username }}')" class="w-full bg-theme-surface" a11y-label="{{ $organization->name }}, {{ $organization->handle() }}">
                        <native:row class="w-full px-4 py-3 gap-3 items-start">
                            <native:stack :width="48" :height="48" center class="flex-shrink-0">
                                @include('native.partials.avatar', ['user' => $organization, 'size' => 40])
                            </native:stack>
                            <native:column class="flex-1 gap-[2]">
                                <native:text font="semibold" class="w-full text-[15px] text-theme-ink" :max-lines="1">{{ $organization->name }}</native:text>
                                <native:text font="mono" class="w-full text-[13px] text-theme-ink-muted" :max-lines="1">{{ $organization->handle() }}</native:text>
                                @if ($organization->bio)
                                    <native:text class="w-full mt-1 text-sm text-theme-ink" :max-lines="2">{{ $organization->bio }}</native:text>
                                @endif
                            </native:column>
                        </native:row>
                        <native:column class="w-full h-[1] border-b border-theme-hairline" />
                    </native:pressable>
                @endforeach
            @endif

            @if ($searchesCommits)
                <native:row ref="commits-heading" class="w-full min-h-[44] px-4 py-3 gap-2 items-center border-b border-theme-hairline bg-theme-surface">
                    <native:text font="semibold" class="flex-1 text-base text-theme-ink">Most relevant commits</native:text>
                    @if ($commitsFoundFor !== null)
                        <native:text ref="commits-count" font="mono" class="text-xs text-theme-ink-muted">{{ count($commits) }} {{ count($commits) === 1 ? 'match' : 'matches' }}</native:text>
                    @endif
                </native:row>

                @if ($commitsFoundFor === null && $error === null)
                    @foreach (range(1, 3) as $skeleton)
                        @php
                            $rowCache->include('loading-'.$skeleton, [], 'native.partials.rail-loading', ['ref' => 'loading-'.$skeleton, 'label' => 'Searching commits'], []);
                        @endphp
                    @endforeach
                @elseif ($commitsFoundFor !== null && $commits === [])
                    @include('native.partials.empty', [
                        'command' => "fatal: nothing close to '{$commitsFoundFor}'",
                        'message' => 'Try describing the idea in other words.',
                    ])
                @else
                    @include('native.partials.feed', ['rows' => $rows, 'rowCache' => $rowCache])
                @endif
            @elseif ($peopleFoundFor === $term && $people === [] && $organizations === [])
                <native:column ref="people-none" class="w-full px-8 py-12 items-center bg-theme-surface">
                    <native:text font="mono" class="text-[13px] text-center text-theme-ink-muted" :max-lines="1">fatal: nothing matches '{{ $term }}'</native:text>
                </native:column>
            @endif
        @endif
    </native:list>
</native:column>
