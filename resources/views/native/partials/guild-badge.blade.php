{{--
    The web shows a message under commits that are posted straight to a guild's board,
    which looks like this: "posted in #guild · not shown in general logs". It says this
    because these posts stay out of profiles and feeds.

    Tapping the pill opens the guild's own screen (see OpensGuilds). A guild's own board
    leaves the badge off its commits, since they're all posted there (see Guild).
--}}
<native:row ref="guild-badge-{{ $commit->id }}" class="w-full gap-1 items-center">
    <native:text class="text-xs text-theme-ink-muted">posted in</native:text>
    @include('native.partials.guild-pill', ['guild' => $commit->guild, 'ref' => 'guild-pill-'.$commit->id, 'markRef' => 'guild-pill-mark-'.$commit->id])
    <native:text class="text-xs text-theme-ink-muted">· not shown in general logs</native:text>
</native:row>
