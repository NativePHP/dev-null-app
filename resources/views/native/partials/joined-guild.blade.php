{{--
    In the Following log, the web says why a commit by someone you don't follow is there: "because you joined
    #guild". It's either posted in a guild you joined or tags one with its hashtag. The line takes the place of
    "posted in" (see guild-badge), as on the web.

    Tapping the pill opens the guild's own screen (see OpensGuilds).
--}}
<native:row ref="joined-guild-{{ $commit->id }}" class="w-full gap-1 items-center">
    <native:text class="text-xs text-theme-ink-muted">because you joined</native:text>
    @include('native.partials.guild-pill', ['guild' => $commit->joinedGuild, 'ref' => 'joined-guild-pill-'.$commit->id, 'markRef' => 'joined-guild-mark-'.$commit->id])
</native:row>
