{{--
    A guild as a small pill: its mark (uploaded icon or emoji, see guild-mark) and its name in mono, on the wash.
    The lines under a commit's header use it, "posted in" (see guild-badge) and "because you joined" (see
    joined-guild). Tapping it opens the guild's own screen (see OpensGuilds).

    $ref names the pill and $markRef its mark.
--}}
<native:pressable ref="{{ $ref }}" @press="openGuild('{{ $guild->handle }}')" class="flex-row flex-shrink gap-1 items-center rounded-sm bg-theme-wash px-1 py-[2]" a11y-label="{{ $guild->name }}, {{ $guild->hashtag() }}">
    @include('native.partials.guild-mark', ['guild' => $guild, 'size' => 14, 'ref' => $markRef])
    <native:text font="mono" class="text-xs text-theme-ink flex-shrink" :max-lines="1">{{ $guild->name }}</native:text>
</native:pressable>
