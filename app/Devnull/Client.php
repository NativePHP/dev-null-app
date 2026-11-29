<?php

namespace App\Devnull;

use App\Devnull\Data\Commit;
use App\Devnull\Data\CommitThread;
use App\Devnull\Data\Connection;
use App\Devnull\Data\CurrentUser;
use App\Devnull\Data\DraftImage;
use App\Devnull\Data\Guild;
use App\Devnull\Data\GuildBoard;
use App\Devnull\Data\GuildMembers;
use App\Devnull\Data\GuildSaved;
use App\Devnull\Data\IncomingCall;
use App\Devnull\Data\MessageVoice;
use App\Devnull\Data\Notification;
use App\Devnull\Data\Page;
use App\Devnull\Data\Profile;
use App\Devnull\Data\ScheduledCommit;
use App\Devnull\Data\User;
use App\Devnull\Exceptions\ApiException;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Psr\Http\Message\RequestInterface;
use SensitiveParameter;

/**
 * The devnull API, signed with this device's SSH key.
 *
 * First pages it fetches are kept in the response cache, and the writes it
 * makes patch the kept copies they change, so every screen can show the
 * latest it knows straight away.
 */
final readonly class Client
{
    /**
     * Where the app talks to unless DEVNULL_URL says otherwise.
     */
    public const string ProductionUrl = 'https://dev-null.sh';

    /**
     * The one place the sign-in's redeem endpoint lives.
     */
    public const string SignInPath = 'devices';

    /**
     * Where the signed-in account's Apple ID is linked and unlinked.
     */
    public const string ApplePath = 'me/apple';

    /**
     * Where the signed-in account's profile is synced from GitHub again, as
     * Sync from GitHub does on the web.
     */
    public const string GitHubPath = 'me/github';

    /**
     * Where the signed-in account's colour, its lane on the graph, is saved.
     */
    public const string LanePath = 'me/lane';

    /**
     * The people the signed-in account mutes, and blocks, as the web's
     * Settings → Safety lists them.
     */
    public const string MutedPath = 'me/muted';

    public const string BlockedPath = 'me/blocked';

    /**
     * Who to follow: three people to show and three spares, the next page of the day's picks for each ?round=.
     */
    public const string SuggestedUsersPath = 'me/suggested-users';

    /**
     * Where pastéis mode is switched on and off for the signed-in account.
     */
    public const string PasteisModePath = 'me/pasteis-mode';

    /**
     * Where a draft is shown as the commit it would become, as the web's composer previews it.
     */
    public const string PreviewPath = 'commits/preview';

    /**
     * Your Remotes inbox, and where Remotes are switched on and off and their settings saved, as on the web.
     */
    public const string RemotesPath = 'remotes';

    public const string RemotesSwitchPath = 'me/remotes';

    public const string RemotePreferencesPath = 'me/remote-preferences';

    /** Who you could start a remote or an org with, as the web's pickers ask. */
    public const string RemoteCandidatesPath = 'remotes/candidates';

    public const string OrgsPath = 'remotes/orgs';

    /** Whom the commit composers suggest for an @mention, as the web's composers ask. */
    public const string MentionSuggestionsPath = 'search/mentions';

    /**
     * The people and the organizations with a page matching a name or handle, as the web's search finds them, with
     * whether you follow each person.
     */
    public const string ProfileSearchPath = 'search/profiles';

    /** The commits nearest in meaning to a term, closest first, as the web's search finds them. */
    public const string CommitSearchPath = 'search/commits';

    /**
     * Where a `/feature` or `/bug` draft goes, to be opened as an issue upstream.
     */
    public const string IssuesPath = 'issues';

    /**
     * How many replies the app asks for at a time, in a feed's thread and on
     * a commit's page. devnull sends 50 a page unless it's asked for fewer.
     */
    public const int RepliesPerPage = 10;

    /**
     * Where the signed-in account's timezone is saved, or unset, with whether their profile shows their local time.
     * devnull sends both with the rest of what only the user sees in the web's settings.
     */
    public const string TimezonePath = 'me/timezone';

    public const string SettingsPath = 'me/settings';

    /**
     * This phone's push token, which devnull keeps on the device the request is signed with, and which push
     * notifications you get.
     */
    public const string PushTokenPath = 'me/push-token';

    public const string PushPreferencesPath = 'me/push-preferences';

    /**
     * Where the signed-in account accepts the terms and privacy policy in force.
     */
    public const string TermsPath = 'me/terms';

    /**
     * The commits the signed-in account scheduled, as the web's Scheduled
     * commits page lists them.
     */
    public const string ScheduledCommitsPath = 'scheduled-commits';

    /**
     * Where the call ringing for you is, as the web checks for one every few seconds.
     */
    public const string IncomingCallPath = 'remotes/call';

    /**
     * How long a request may take, in seconds, before it gives up as one that couldn't connect.
     */
    public const int Timeout = 20;

    public function __construct(private DeviceKey $deviceKey, private string $baseUrl, private ResponseCache $cache) {}

    /**
     * Where a vote on a commit's poll goes. devnull answers with the commit, whose poll then shows its results.
     */
    public static function pollVotesPath(string $id): string
    {
        return 'commits/'.rawurlencode($id).'/poll/votes';
    }

    /**
     * Where a Remotes thread lives: with a person, by their username, or an org, by its id. Its messages are pushed
     * to the same path, and its read, typing and stash live beside it.
     */
    public static function threadPath(string $username = '', ?string $orgId = null): string
    {
        return $orgId === null ? 'remotes/@'.rawurlencode($username) : 'remotes/orgs/'.rawurlencode($orgId);
    }

    /**
     * Where a call with someone rings, is answered and ends, beside your thread with them.
     */
    public static function callPath(string $username): string
    {
        return self::threadPath($username).'/call';
    }

    /**
     * Where a message's reactions are left and taken back.
     */
    public static function reactionsPath(int $messageId): string
    {
        return 'remotes/messages/'.$messageId.'/reactions';
    }

    /**
     * Where an org's maintainer pins a message for everyone in it, and unpins it.
     */
    public static function pinPath(int $messageId): string
    {
        return 'remotes/messages/'.$messageId.'/pin';
    }

    /**
     * Where a pastel is given to a commit, one per request.
     */
    public static function pastelPath(string $id): string
    {
        return 'commits/'.rawurlencode($id).'/pasteis';
    }

    /**
     * Trades the code dev-null.sh sent back, with the PKCE verifier only this
     * phone knows, for the user it approved this phone for. It's signed like
     * every request, so the code only works for the key it was made for.
     *
     * No sign-in starts until the terms are accepted, so this says they were.
     * devnull works out which version that means from when it hears.
     */
    public function redeemSignIn(string $code, #[SensitiveParameter] string $verifier): User
    {
        return User::fromArray($this->data($this->send('POST', self::SignInPath, payload: [
            'code' => $code,
            'code_verifier' => $verifier,
            'terms_accepted' => true,
        ])));
    }

    /**
     * Signs in on a phone devnull doesn't know yet with an Apple ID linked to
     * an account, which approves this phone's key. Apple's identity token
     * carries sha256 of the nonce, and devnull checks it against the raw one.
     * It says the terms were accepted, as redeemSignIn() does.
     */
    public function signInWithApple(#[SensitiveParameter] string $identityToken, #[SensitiveParameter] string $nonce, string $deviceName): User
    {
        return User::fromArray($this->data($this->send('POST', self::SignInPath, payload: [
            'apple_identity_token' => $identityToken,
            'nonce' => $nonce,
            'device_name' => $deviceName,
            'terms_accepted' => true,
        ])));
    }

    /**
     * Links an Apple ID to the account this phone is signed in as. Returns
     * whether devnull now has one linked.
     */
    public function linkApple(#[SensitiveParameter] string $identityToken, #[SensitiveParameter] string $nonce): bool
    {
        $linked = $this->appleLinked($this->send('PUT', self::ApplePath, payload: ['identity_token' => $identityToken, 'nonce' => $nonce]));
        $this->cache->appleLinkChanged($linked);

        return $linked;
    }

    /**
     * Unlinks the account's Apple ID. Returns whether one is still linked.
     */
    public function unlinkApple(): bool
    {
        $linked = $this->appleLinked($this->send('DELETE', self::ApplePath));
        $this->cache->appleLinkChanged($linked);

        return $linked;
    }

    public function me(): CurrentUser
    {
        return CurrentUser::fromArray($this->get('me'));
    }

    /**
     * Accepts the terms and privacy policy, naming the version devnull said is in force. When they changed again
     * since, devnull refuses with a 422 rather than take a yes to a version nobody showed you. It answers as
     * `GET /me` does, and every kept copy of you takes it.
     */
    public function acceptTerms(string $version): CurrentUser
    {
        $json = $this->json($this->send('PUT', self::TermsPath, payload: ['version' => $version]));
        $this->cache->meChanged($json);

        return CurrentUser::fromArray($json);
    }

    /**
     * Deletes the account this phone is signed in as, the way the web's Delete
     * account does. devnull deletes its devices with it, so this phone's key
     * stops working.
     */
    public function deleteAccount(): void
    {
        $this->send('DELETE', 'me');
    }

    /**
     * @return Page<Commit>
     */
    public function log(string $log, ?string $cursor = null): Page
    {
        return Page::fromArray($this->get('log/'.rawurlencode($log), ['cursor' => $cursor]), Commit::fromArray(...));
    }

    public function commit(string $id): CommitThread
    {
        return CommitThread::fromArray($this->get('commits/'.rawurlencode($id)));
    }

    /**
     * @return Page<Commit>
     */
    public function replies(string $id, ?string $cursor = null): Page
    {
        return Page::fromArray($this->get('commits/'.rawurlencode($id).'/replies', ['cursor' => $cursor]), Commit::fromArray(...));
    }

    /**
     * Commits, as a reply to $parentId or quoting $quotedCommitId, as the web's
     * composer, reply box and Quote do. devnull takes one or the other, not both.
     * A new commit or a quote may start a poll (see PollDraft::payload()). With
     * $author, the handle of an organization you're a member of, it goes out as
     * that organization, as the web's Post as picks (see PostAs). A new commit
     * can go straight to a guild's board ($guildHandle).
     *
     * @param  array{options: list<string>, duration: int}|null  $poll
     */
    public function createCommit(string $body, ?string $parentId = null, ?string $quotedCommitId = null, ?array $poll = null, ?string $author = null, ?string $guildHandle = null): Commit
    {
        $commit = $this->data($this->send('POST', 'commits', payload: self::commitPayload($body, $parentId, $quotedCommitId, $poll, $author, $guildHandle)));
        $this->cache->commitAdded($commit);

        return Commit::fromArray($commit);
    }

    /**
     * Signs a commit without sending it, for the outbox to send from the
     * background, as createCommit() would send it (see Outbox).
     *
     * @param  array{options: list<string>, duration: int}|null  $poll
     */
    public function signedCommit(string $body, ?string $parentId = null, ?string $quotedCommitId = null, ?array $poll = null, ?string $author = null, ?string $guildHandle = null): SignedRequest
    {
        return $this->signedWrite('POST', 'commits', self::commitPayload($body, $parentId, $quotedCommitId, $poll, $author, $guildHandle));
    }

    /**
     * Signs a commit with images without sending it, for the background to
     * send while the sheet says it's under way, since photos take a while to
     * upload (see signedWithImages()).
     *
     * @param  list<DraftImage>  $images
     */
    public function signedCommitWithImages(string $body, array $images, ?string $parentId = null, ?string $quotedCommitId = null, ?string $author = null, ?string $guildHandle = null): SignedRequest
    {
        return $this->signedWithImages('commits', self::commitPayload($body, $parentId, $quotedCommitId, author: $author, guildHandle: $guildHandle), $images);
    }

    /**
     * Signs a message for a Remotes thread without sending it, for the outbox
     * to send from the background. devnull stores it once per client id, so
     * it can go again. One with photos goes as a commit's do (see
     * signedWithImages()), and may have no text. A voice note goes the same
     * way, alone, with its waveform and no text (see signedWithVoice()).
     *
     * @param  list<DraftImage>  $images
     */
    public function signedMessage(string $threadPath, string $body, string $clientId, ?int $replyToId = null, array $images = [], ?MessageVoice $voice = null): SignedRequest
    {
        $payload = array_filter(['body' => $body, 'client_id' => $clientId, 'reply_to_id' => $replyToId], fn (mixed $value): bool => $value !== null);

        return match (true) {
            $voice !== null => $this->signedWithVoice($threadPath.'/messages', $clientId, $replyToId, $voice),
            $images !== [] => $this->signedWithImages($threadPath.'/messages', $payload, $images),
            default => $this->signedWrite('POST', $threadPath.'/messages', $payload),
        };
    }

    /**
     * Signs a commit to be submitted at $at, as the web's Schedule commit
     * does, for the background to send. Only you see it until then. With
     * photos it goes as multipart, as a commit with photos does, and a poll
     * goes in its JSON. With $author it goes out as that organization when it's
     * due, as long as you're still in it then. One for a guild's board says
     * which ($guildHandle).
     *
     * @param  list<DraftImage>  $images
     * @param  array<string, mixed>|null  $poll
     */
    public function signedScheduledCommit(string $body, CarbonInterface $at, array $images = [], ?array $poll = null, ?string $author = null, ?string $guildHandle = null): SignedRequest
    {
        $payload = array_filter(['body' => $body, 'scheduled_at' => self::scheduleTime($at), 'poll' => $poll, 'author' => $author, 'guild_handle' => $guildHandle], fn (mixed $value): bool => $value !== null);

        return $images === []
            ? $this->signedWrite('POST', self::ScheduledCommitsPath, $payload)
            : $this->signedWithImages(self::ScheduledCommitsPath, $payload, $images);
    }

    /**
     * Your scheduled commits, the ones waiting first, 20 a page. They're
     * paged by number, which a Page carries as its cursor.
     *
     * @return Page<ScheduledCommit>
     */
    public function scheduledCommits(?string $page = null): Page
    {
        return Page::fromArray($this->get(self::ScheduledCommitsPath, ['page' => $page]), ScheduledCommit::fromArray(...));
    }

    /**
     * The web's Commit now: one still waiting goes for review now instead of
     * at its time. devnull answers with it as the list now shows it.
     */
    public function submitScheduledCommit(string $id): ScheduledCommit
    {
        $scheduled = $this->data($this->send('POST', self::ScheduledCommitsPath.'/'.rawurlencode($id).'/submission'));
        $this->cache->forget(self::ScheduledCommitsPath);

        return ScheduledCommit::fromArray($scheduled);
    }

    /**
     * Cancels a scheduled commit that's still waiting, as the web's Cancel does.
     */
    public function cancelScheduledCommit(string $id): void
    {
        $this->send('DELETE', self::ScheduledCommitsPath.'/'.rawurlencode($id));
        $this->cache->forget(self::ScheduledCommitsPath);
    }

    /**
     * A time as devnull takes one to schedule for: ISO 8601 with its offset, in UTC.
     */
    public static function scheduleTime(CarbonInterface $at): string
    {
        return CarbonImmutable::instance($at)->utc()->format('Y-m-d\TH:i:sP');
    }

    public function deleteCommit(string $id): void
    {
        $this->send('DELETE', 'commits/'.rawurlencode($id));
        $this->cache->commitDeleted($id);
    }

    public function star(string $id): Commit
    {
        return $this->react('POST', 'commits/'.rawurlencode($id).'/star');
    }

    public function unstar(string $id): Commit
    {
        return $this->react('DELETE', 'commits/'.rawurlencode($id).'/star');
    }

    /**
     * Pins your commit to the top of your profile, as the web's Pin does,
     * taking the place of any commit pinned before.
     */
    public function pin(string $id): Commit
    {
        return $this->react('PUT', 'commits/'.rawurlencode($id).'/pin', starring: false);
    }

    public function unpin(string $id): Commit
    {
        return $this->react('DELETE', 'commits/'.rawurlencode($id).'/pin', starring: false);
    }

    /**
     * The commits you starred, newest first, as the web's Starred page lists them.
     *
     * @return Page<Commit>
     */
    public function starred(?string $cursor = null): Page
    {
        return Page::fromArray($this->get('starred', ['cursor' => $cursor]), Commit::fromArray(...));
    }

    /**
     * This is a list of Guilds from the web. It might be:
     * - Biggest first, 24 per page.
     * - Guilds matching $term in a name, #handle or description
     *
     * They're paged by number, which a Page carries as a cursor.
     *
     * @return Page<Guild>
     */
    public function guilds(string $term = '', ?string $page = null): Page
    {
        $guilds = Page::fromArray($this->get('guilds', ['q' => $term === '' ? null : $term, 'page' => $page]), Guild::fromArray(...));

        return new Page(array_values(array_filter($guilds->items)), $guilds->nextCursor);
    }

    /**
     * A guild's bulletin board: its latest commits and the one pinned to the top. Null when the answer carries
     * no guild. A handle devnull has no guild by is a 404, which throws, as does guilds being switched off for
     * you. Page 1 is asked for with no page number, so it's kept.
     */
    public function guild(string $handle, ?string $page = null): ?GuildBoard
    {
        return GuildBoard::fromArray($this->get('guilds/'.rawurlencode($handle), ['page' => $page]));
    }

    /**
     * Who's in a guild, 50 a page, and who moderates it.
     */
    public function guildMembers(string $handle, ?string $page = null): GuildMembers
    {
        return GuildMembers::fromArray($this->get('guilds/'.rawurlencode($handle).'/members', ['page' => $page]));
    }

    /**
     * Joins a guild, as the web's Join does. Joining one you muted unmutes it.
     */
    public function joinGuild(string $handle): void
    {
        $this->send('POST', 'guilds/'.rawurlencode($handle).'/membership');
        $this->cache->guildMembershipChanged(rawurlencode($handle), true);
    }

    public function leaveGuild(string $handle): void
    {
        $this->send('DELETE', 'guilds/'.rawurlencode($handle).'/membership');
        $this->cache->guildMembershipChanged(rawurlencode($handle), false);
    }

    /**
     * Mutes a guild, as the web's Mute does: its commits leave your logs and search.
     */
    public function muteGuild(string $handle): void
    {
        $this->send('POST', 'guilds/'.rawurlencode($handle).'/mute');
        $this->cache->guildMuteChanged(rawurlencode($handle), true);
    }

    public function unmuteGuild(string $handle): void
    {
        $this->send('DELETE', 'guilds/'.rawurlencode($handle).'/mute');
        $this->cache->guildMuteChanged(rawurlencode($handle), false);
    }

    /**
     * Reports a guild to devnull's admins, as the web's Report guild does. Reporting it again keeps the first report.
     */
    public function reportGuild(string $handle, string $details): void
    {
        $this->send('POST', 'guilds/'.rawurlencode($handle).'/reports', payload: ['details' => $details]);
    }

    /**
     * Creates a guild, as the web's Create a guild does: devnull makes its
     * hashtag from the name, and you become its moderator and first member.
     * An uploaded icon goes as multipart, in place of the emoji.
     */
    public function createGuild(string $name, string $description, string $emoji, ?DraftImage $icon = null): GuildSaved
    {
        $payload = ['name' => $name, 'description' => $description, 'emoji' => $emoji];

        $response = $icon === null
            ? $this->send('POST', 'guilds', payload: $payload)
            : $this->sendSignedOrFail($this->signedWithIcon('guilds', $payload, $icon));

        $this->cache->forget('guilds');

        return $this->guildSaved($response);
    }

    /**
     * Edits a guild you moderate, as the web's Edit guild does. Its hashtag
     * stays. $removeIcon takes the uploaded icon off, back to the emoji. A new
     * icon goes as multipart, which PHP only reads from a POST, so it goes as
     * a POST that devnull takes as the PUT it was signed as.
     */
    public function updateGuild(string $handle, string $name, string $description, string $emoji, bool $removeIcon, ?DraftImage $icon = null): GuildSaved
    {
        $path = 'guilds/'.rawurlencode($handle);
        $payload = ['name' => $name, 'description' => $description, 'emoji' => $emoji, 'remove_icon' => $removeIcon];

        $response = $icon === null
            ? $this->send('PUT', $path, payload: $payload)
            : $this->sendSignedOrFail($this->signedWithIcon($path, $payload, $icon, 'PUT'));

        $this->cache->forget('guilds');
        $this->cache->forget($path);

        return $this->guildSaved($response);
    }

    /**
     * Pins a commit to the top of a guild's board, as its moderator does on
     * the web, in place of the one pinned before.
     */
    public function pinGuildCommit(string $handle, string $commitId): void
    {
        $this->send('PUT', self::guildPinPath($handle, $commitId));
    }

    public function unpinGuildCommit(string $handle, string $commitId): void
    {
        $this->send('DELETE', self::guildPinPath($handle, $commitId));
    }

    /**
     * A page of your Remotes inbox, newest first, for the web's Open, Fetched
     * or Stashed tab, continuing before a conversation.
     *
     * @return array<string, mixed>
     */
    public function remotes(?string $tab = null, ?string $before = null): array
    {
        return $this->get(self::RemotesPath, ['tab' => $tab, 'before' => $before]);
    }

    /**
     * People matching a term, each with the web's reason you can't message
     * them, or add them to a new org or the org $orgId, when there is one.
     * Never kept: who you can reach changes as people follow, block and turn
     * Remotes off.
     *
     * @return list<array{user: User, reason: string|null}>
     */
    public function remoteCandidates(string $term, string $for, ?string $orgId = null): array
    {
        $query = $orgId === null ? ['q' => $term, 'for' => $for] : ['q' => $term, 'org' => $orgId];
        $candidates = $this->json($this->send('GET', self::RemoteCandidatesPath, $query))['candidates'] ?? null;

        return array_values(array_map(
            fn (array $candidate): array => [
                'user' => User::fromArray($candidate['user']),
                'reason' => is_string($candidate['reason'] ?? null) ? $candidate['reason'] : null,
            ],
            array_filter(is_array($candidates) ? $candidates : [], fn (mixed $candidate): bool => is_array($candidate) && is_array($candidate['user'] ?? null)),
        ));
    }

    /**
     * The people to suggest for an @mention of what's typed after the "@",
     * best first, then the organizations, as the web's commit composer
     * lists them: in a reply, the people in its thread lead, and in a quote,
     * the quoted commit's author. A bare "@" in a new commit lists the
     * people you follow. Never kept: it changes with every letter.
     *
     * @return array{people: list<User>, organizations: list<User>}
     */
    public function mentionSuggestions(string $query, ?string $reply = null, ?string $quote = null): array
    {
        $json = $this->json($this->send('GET', self::MentionSuggestionsPath, array_filter(['q' => $query, 'reply' => $reply, 'quote' => $quote], fn (?string $value): bool => $value !== null)));
        $people = fn (mixed $list): array => array_values(array_map(
            fn (array $person): User => User::fromArray($person),
            array_filter(is_array($list) ? $list : [], fn (mixed $person): bool => is_array($person) && is_string($person['handle'] ?? null)),
        ));

        return ['people' => $people($json['data'] ?? null), 'organizations' => $people($json['organizations'] ?? null)];
    }

    /**
     * Starts an org, as the web's New org does: you maintain it, and the
     * people named contribute. Answers its id.
     *
     * @param  list<string>  $members
     */
    public function createOrg(?string $name, array $members): string
    {
        $org = $this->json($this->send('POST', self::OrgsPath, payload: ['name' => $name, 'members' => $members]))['org'] ?? null;

        return is_array($org) && is_string($org['id'] ?? null) ? $org['id'] : '';
    }

    /**
     * Where an org's members are added, and where one of them is given a role or taken out, which is how you leave
     * it too, by your own username.
     */
    public static function orgMembersPath(string $orgId, ?string $username = null): string
    {
        return self::threadPath(orgId: $orgId).'/members'.($username === null ? '' : '/'.rawurlencode($username));
    }

    /**
     * The messages of a Remotes thread before one, as the web loads them when
     * you scroll back.
     *
     * @return array<string, mixed>
     */
    public function olderMessages(string $threadPath, int $before): array
    {
        return $this->get($threadPath.'/messages', ['before' => (string) $before]);
    }

    /**
     * Reports a commit to devnull's moderators, privately, as the web's Report
     * button does. Nothing on the commit changes, so nothing kept changes
     * either. Reporting one again keeps the first report.
     */
    public function reportCommit(string $id, ReportReason $reason, string $details = ''): void
    {
        $payload = $details === '' ? ['reason' => $reason->value] : ['reason' => $reason->value, 'details' => $details];

        $this->send('POST', 'commits/'.rawurlencode($id).'/reports', payload: $payload);
    }

    public function profile(string $username): Profile
    {
        return Profile::fromArray($this->profileJson($username));
    }

    /**
     * Someone's profile as devnull sent it, for keeping as it is (see Account::rememberProfile()).
     *
     * @return array<string, mixed>
     */
    public function profileJson(string $username): array
    {
        return $this->get('users/'.rawurlencode($username));
    }

    /**
     * A tab of someone's profile: their commits, or with ?replies=1 their replies.
     * The server ignores anything else, so a wrong parameter would quietly show commits.
     *
     * @return Page<Commit>
     */
    public function userCommits(string $username, string $tab = 'commits', ?string $cursor = null): Page
    {
        $query = ['replies' => $tab === 'replies' ? '1' : null, 'cursor' => $cursor];

        return Page::fromArray($this->get('users/'.rawurlencode($username).'/commits', $query), Commit::fromArray(...));
    }

    /**
     * The people following someone, or with 'following' the people they
     * follow, newest follow first as the web lists them, 30 a page.
     *
     * @return Page<Connection>
     */
    public function connections(string $username, string $type, ?string $cursor = null): Page
    {
        return Page::fromArray($this->get(self::connectionsPath($username, $type), ['cursor' => $cursor]), Connection::fromArray(...));
    }

    /**
     * Where someone's followers are, or with 'following' the people they follow.
     */
    public static function connectionsPath(string $username, string $type): string
    {
        return 'users/'.rawurlencode($username).'/'.($type === 'following' ? 'following' : 'followers');
    }

    /**
     * A tab of an organization's page: the commits it posted, or with 'mentions' the commits that mention it.
     *
     * @return Page<Commit>
     */
    public function organizationCommits(string $handle, string $tab = 'commits', ?string $cursor = null): Page
    {
        return Page::fromArray($this->get(self::organizationCommitsPath($handle, $tab), ['cursor' => $cursor]), Commit::fromArray(...));
    }

    /**
     * Where an organization's commits are, or with 'mentions' the commits that mention it.
     */
    public static function organizationCommitsPath(string $handle, string $tab): string
    {
        return 'organizations/'.rawurlencode($handle).'/'.($tab === 'mentions' ? 'mentions' : 'commits');
    }

    public function followOrganization(string $handle): void
    {
        $this->send('POST', 'organizations/'.rawurlencode($handle).'/follow');
        $this->cache->organizationFollowChanged(rawurlencode($handle), true);
    }

    public function unfollowOrganization(string $handle): void
    {
        $this->send('DELETE', 'organizations/'.rawurlencode($handle).'/follow');
        $this->cache->organizationFollowChanged(rawurlencode($handle), false);
    }

    public function follow(string $username): void
    {
        $this->send('POST', 'users/'.rawurlencode($username).'/follow');
        $this->cache->followChanged(rawurlencode($username), true);
    }

    public function unfollow(string $username): void
    {
        $this->send('DELETE', 'users/'.rawurlencode($username).'/follow');
        $this->cache->followChanged(rawurlencode($username), false);
    }

    /**
     * Not interested, as the web's who to follow says it: devnull never suggests them again.
     */
    public function dismissSuggestion(string $username): void
    {
        $this->send('POST', 'users/'.rawurlencode($username).'/dismiss');
    }

    /**
     * Mutes someone, as the web's Mute does. It's silent: they aren't told,
     * and the follows between you stay. Their commits leave your logs.
     */
    public function mute(string $username): void
    {
        $this->cache->muteChanged($this->json($this->send('POST', 'users/'.rawurlencode($username).'/mute')));
    }

    public function unmute(string $username): void
    {
        $this->cache->muteChanged($this->json($this->send('DELETE', 'users/'.rawurlencode($username).'/mute')));
    }

    /**
     * Blocks someone, as the web's Block does, which ends the follows both
     * ways. Neither of you sees the other's profile or commits after it.
     */
    public function block(string $username): void
    {
        $this->cache->blockChanged($this->json($this->send('POST', 'users/'.rawurlencode($username).'/block')));
    }

    /**
     * Unblocking doesn't bring back the follows, as on the web.
     */
    public function unblock(string $username): void
    {
        $this->cache->blockChanged($this->json($this->send('DELETE', 'users/'.rawurlencode($username).'/block')));
    }

    /**
     * The call ringing for you, as the web checks for one every few seconds, or null.
     */
    public function incomingCall(): ?IncomingCall
    {
        return self::incomingCallIn($this->json($this->send('GET', self::IncomingCallPath)));
    }

    /**
     * The call ringing for you in devnull's answer to a call check, or null.
     *
     * @param  array<string, mixed>  $json
     */
    public static function incomingCallIn(array $json): ?IncomingCall
    {
        $call = $json['call'] ?? null;

        return is_array($call) ? IncomingCall::fromArray($call) : null;
    }

    /**
     * Fresh relay credentials for one call with them, which devnull only hands out for someone you can call.
     *
     * @return array{ice_servers: list<array{urls: list<string>, username: string, credential: string}>, is_relay_only: bool}
     */
    public function callIceServers(string $username): array
    {
        $json = $this->json($this->send('GET', self::callPath($username).'/ice-servers'));
        /** @var list<array{urls: list<string>, username: string, credential: string}> $servers */
        $servers = array_values(array_filter((array) ($json['ice_servers'] ?? []), is_array(...)));

        return ['ice_servers' => $servers, 'is_relay_only' => ($json['is_relay_only'] ?? true) !== false];
    }

    /**
     * Rings them with this phone's offer, for 45 seconds.
     */
    public function ring(string $username, string $offer): void
    {
        $this->send('POST', self::callPath($username), payload: ['sdp' => $offer]);
    }

    /**
     * Your call to them while it rings: null once it's gone, with their answer once they pick up.
     *
     * @return array{answer: string|null}|null
     */
    public function outgoingCall(string $username): ?array
    {
        $call = $this->json($this->send('GET', self::callPath($username)))['call'] ?? null;

        return is_array($call) ? ['answer' => is_string($call['answer'] ?? null) ? $call['answer'] : null] : null;
    }

    /**
     * Picks up their call with this phone's answer.
     */
    public function answerCall(string $username, string $answer): void
    {
        $this->send('PUT', self::callPath($username), payload: ['sdp' => $answer]);
    }

    /**
     * Ends the call between you, whoever rang. Not picking up one that rang logs it declined, or failed when this
     * phone tried to answer and couldn't.
     */
    public function endCall(string $username, bool $failed = false): void
    {
        $this->send('DELETE', self::callPath($username), payload: ['failed' => $failed]);
    }

    /**
     * The people you mute, last muted first.
     *
     * @return Page<User>
     */
    public function muted(?string $cursor = null): Page
    {
        return Page::fromArray($this->get(self::MutedPath, ['cursor' => $cursor]), User::fromArray(...));
    }

    /**
     * The people you block, last blocked first.
     *
     * @return Page<User>
     */
    public function blocked(?string $cursor = null): Page
    {
        return Page::fromArray($this->get(self::BlockedPath, ['cursor' => $cursor]), User::fromArray(...));
    }

    /**
     * Your notifications grouped as the web groups them, filtered by the web's
     * ?type= (all, replies, quotes, stars, mentions, follows or moderation).
     * Listing any of them marks them all read.
     *
     * @return Page<Notification>
     */
    public function notifications(string $type = 'all', ?string $cursor = null): Page
    {
        return Page::fromArray($this->get('notifications', self::notificationsQuery($type, $cursor)), Notification::fromArray(...));
    }

    /**
     * Every notification in the group led by $id, with the same filter, as the web expands a group.
     *
     * @return Page<Notification>
     */
    public function notificationGroup(string $id, string $type = 'all', ?string $cursor = null): Page
    {
        return Page::fromArray($this->get('notifications/'.rawurlencode($id).'/group', self::notificationsQuery($type, $cursor)), Notification::fromArray(...));
    }

    /**
     * All is the default, so it's left off, as the web's own links leave it off.
     *
     * @return array<string, string|null>
     */
    public static function notificationsQuery(string $type, ?string $cursor = null): array
    {
        return ['type' => $type === 'all' ? null : $type, 'cursor' => $cursor];
    }

    /**
     * Signs a GET without sending it, for a refresh to send from the background.
     *
     * @param  array<string, string|null>  $query
     */
    public function signedGet(string $path, array $query = []): SignedRequest
    {
        $target = $this->target($path, self::paged($path, $query));

        return new SignedRequest($this->origin().$target, $this->sign('GET', $target, ''));
    }

    /**
     * Signs a write without sending it, for the background to send while the
     * screen says it's under way. The body is the exact JSON that was signed.
     *
     * @param  array<string, mixed>|null  $payload
     */
    public function signedWrite(string $method, string $path, ?array $payload = null): SignedRequest
    {
        $target = $this->target($path, []);
        $body = self::body($payload);

        return new SignedRequest($this->origin().$target, $this->sign($method, $target, $body), $method, $body);
    }

    /**
     * Signs a write with images, as devnull takes them from the `devnull
     * commit` script: multipart, the JSON body in a payload part beside the
     * images, with the SHA-256 of each image signed on a line before it so the
     * signature covers them too. Descriptions go along when any photo has one.
     *
     * @param  array<string, mixed>  $payload
     * @param  list<DraftImage>  $images
     */
    private function signedWithImages(string $path, array $payload, array $images): SignedRequest
    {
        $target = $this->target($path, []);
        $descriptions = array_map(fn (DraftImage $image): ?string => $image->isDescribed() ? trim($image->description) : null, $images);
        $payload = self::body(array_filter($descriptions) === [] ? $payload : [...$payload, 'image_descriptions' => $descriptions]);
        $files = array_map(fn (DraftImage $image, int $index): array => [
            'images[]', 'image-'.($index + 1).'.'.substr($image->mimeType, 6), $image->mimeType, (string) file_get_contents($image->path),
        ], $images, array_keys($images));

        return $this->signedMultipart($target, $payload, $files);
    }

    /**
     * Signs a voice note, as devnull takes one: multipart like a write with
     * images, the recording alone in a voice part, its SHA-256 the line
     * signed before the body, and the waveform the phone drew from it in the
     * payload, since devnull never decodes it.
     */
    private function signedWithVoice(string $path, string $clientId, ?int $replyToId, MessageVoice $voice): SignedRequest
    {
        $payload = array_filter(['client_id' => $clientId, 'reply_to_id' => $replyToId, 'voice_waveform' => $voice->waveform], fn (mixed $value): bool => $value !== null);

        return $this->signedMultipart($this->target($path, []), self::body($payload), [
            ['voice', 'voice-note.wav', 'audio/wav', (string) file_get_contents($voice->url)],
        ]);
    }

    /**
     * Signs a guild write with its uploaded icon, as one image part beside the payload.
     *
     * @param  array<string, mixed>  $payload
     */
    private function signedWithIcon(string $path, array $payload, DraftImage $icon, string $signedMethod = 'POST'): SignedRequest
    {
        return $this->signedMultipart($this->target($path, []), self::body($payload), [
            ['images[]', 'image-1.'.substr($icon->mimeType, 6), $icon->mimeType, (string) file_get_contents($icon->path)],
        ], $signedMethod);
    }

    /**
     * Sends a request signed here, failing as send() does when devnull refuses it or can't be reached.
     */
    private function sendSignedOrFail(SignedRequest $request): Response
    {
        try {
            $response = self::sendSigned($request);
        } catch (ConnectionException) {
            throw ApiException::couldNotConnect($this->baseUrl);
        }

        if (! $response->successful()) {
            throw ApiException::fromResponse($response);
        }

        if (! self::answeredByDevnull($response, $request->method)) {
            throw ApiException::unexpectedAnswer($this->baseUrl, $response->status());
        }

        return $response;
    }

    /**
     * The guild devnull saved, or, answered 202, the message saying it waits for an admin.
     */
    private function guildSaved(Response $response): GuildSaved
    {
        $json = $this->json($response);

        if ($response->status() === 202) {
            return new GuildSaved(null, is_string($json['message'] ?? null) ? $json['message'] : '');
        }

        return new GuildSaved(Guild::fromArray(is_array($json['data'] ?? null) ? $json['data'] : $json));
    }

    private static function guildPinPath(string $handle, string $commitId): string
    {
        return 'guilds/'.rawurlencode($handle).'/commits/'.rawurlencode($commitId).'/pin';
    }

    /**
     * The payload part, then each file, with the files' SHA-256 signed on a
     * line before the body. Signed as anything but a POST, it still goes as a
     * POST, with devnull told the method it was signed as.
     *
     * @param  list<array{string, string, string, string}>  $files  each one's field, filename, type and bytes
     */
    private function signedMultipart(string $target, string $payload, array $files, string $signedMethod = 'POST'): SignedRequest
    {
        $boundary = 'devnull-'.bin2hex(random_bytes(16));

        $part = fn (string $name, string $filename, string $type, string $bytes): string => "--{$boundary}\r\n"
            ."Content-Disposition: form-data; name=\"{$name}\"; filename=\"{$filename}\"\r\n"
            ."Content-Type: {$type}\r\n\r\n{$bytes}\r\n";

        $body = $part('payload', 'payload.json', 'application/json', $payload);

        foreach ($files as [$name, $filename, $type, $bytes]) {
            $body .= $part($name, $filename, $type, $bytes);
        }

        $hashes = implode(',', array_map(fn (array $file): string => hash('sha256', $file[3]), $files));

        $headers = $this->sign($signedMethod, $target, $hashes."\n".$payload, RequestSigner::ImagesNamespace);

        return new SignedRequest(
            $this->origin().$target,
            $signedMethod === 'POST' ? $headers : [...$headers, 'X-HTTP-Method-Override' => $signedMethod],
            'POST',
            $body."--{$boundary}--\r\n",
            "multipart/form-data; boundary={$boundary}",
        );
    }

    /**
     * Sends a request signed elsewhere, exactly as signed: the body as the
     * bytes that were signed, or no body and no Content-Type when there was
     * none. Returns the response whatever its status. One that takes longer
     * than $timeout seconds gives up as one that couldn't connect.
     *
     * @throws ConnectionException
     */
    public static function sendSigned(SignedRequest $request, int $timeout = self::Timeout): Response
    {
        $pending = Http::acceptJson()->withHeaders($request->headers)->timeout($timeout);

        $pending = $request->body === ''
            ? $pending->withRequestMiddleware(fn (RequestInterface $request): RequestInterface => $request->withoutHeader('Content-Type'))
            : $pending->withBody($request->body, $request->contentType);

        return $pending->send($request->method, $request->url);
    }

    /**
     * A signed GET's JSON. A first page is kept for next time.
     *
     * @param  array<string, string|null>  $query
     * @return array<string, mixed>
     */
    private function get(string $path, array $query = []): array
    {
        $json = $this->json($this->send('GET', $path, self::paged($path, $query)));
        $this->cache->put($path, $query, $json);
        ImageCache::prefetch($json);
        VideoDetails::prefetch($json);

        return $json;
    }

    /**
     * Stars, unstars, pins or unpins, and gives every kept copy of the commit the new counts.
     * Starring or unstarring updates your kept starred commits too.
     */
    private function react(string $method, string $path, bool $starring = true): Commit
    {
        $commit = $this->data($this->send($method, $path));
        $this->cache->commitReacted($commit);

        if ($starring) {
            $this->cache->commitStarred($commit);
        }

        return Commit::fromArray($commit);
    }

    /**
     * Sends a signed request. The query string and the body are built here and
     * sent as the exact bytes that were signed, so nothing can re-encode them.
     *
     * @param  array<string, string|null>  $query
     * @param  array<string, mixed>|null  $payload
     */
    private function send(string $method, string $path, array $query = [], ?array $payload = null): Response
    {
        $target = $this->target($path, $query);
        $body = self::body($payload);
        $headers = $this->sign($method, $target, $body);

        $request = Http::acceptJson()->withHeaders($headers)->timeout(self::Timeout);

        $request = $payload === null
            ? $request->withRequestMiddleware(fn (RequestInterface $request): RequestInterface => $request->withoutHeader('Content-Type'))
            : $request->withBody($body, 'application/json');

        try {
            $response = $request->send($method, $this->origin().$target);
        } catch (ConnectionException) {
            throw ApiException::couldNotConnect($this->baseUrl);
        }

        if (! $response->successful()) {
            throw ApiException::fromResponse($response);
        }

        if (! self::answeredByDevnull($response, $method)) {
            throw ApiException::unexpectedAnswer($this->baseUrl, $response->status());
        }

        return $response;
    }

    /**
     * What a commit sends, leaving out what it doesn't have.
     *
     * @param  array{options: list<string>, duration: int}|null  $poll
     * @return array<string, mixed>
     */
    private static function commitPayload(string $body, ?string $parentId, ?string $quotedCommitId, ?array $poll = null, ?string $author = null, ?string $guildHandle = null): array
    {
        return array_filter([
            'body' => $body,
            'parent_id' => $parentId,
            'quoted_commit_id' => $quotedCommitId,
            'poll' => $poll,
            'author' => $author,
            'guild_handle' => $guildHandle,
        ], fn (mixed $value): bool => $value !== null);
    }

    /**
     * Whether a successful response is devnull's API answering, and not a page
     * served in its place, such as the HTML that dev-null.sh answers every URL
     * with, and a 200, while it's down for maintenance. devnull answers a GET
     * with a JSON object, never an empty one, and a write with one or with no
     * body at all. Anything else counts as a failed request, so it's never kept
     * over what the app had.
     */
    public static function answeredByDevnull(Response $response, string $method): bool
    {
        $json = $response->json();

        if (is_array($json) && ! array_is_list($json)) {
            return true;
        }

        return $method !== 'GET' && $response->body() === '';
    }

    /**
     * A request's JSON body, or nothing for a request without one.
     *
     * @param  array<string, mixed>|null  $payload
     */
    private static function body(?array $payload): string
    {
        return $payload === null ? '' : json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * @return array{X-Devnull-Timestamp: string, X-Devnull-Nonce: string, X-SSH-Signature: string}
     */
    private function sign(string $method, string $target, string $body, string $namespace = RequestSigner::Namespace): array
    {
        return (new RequestSigner($this->deviceKey->current()))
            ->headers($method, $target, $body, CarbonImmutable::now()->getTimestamp(), RequestSigner::nonce(), $namespace);
    }

    /**
     * A GET's query with the page size the app asks for: a page of replies
     * holds RepliesPerPage. The size isn't part of what the answer's kept
     * under, as every page of replies has it.
     *
     * @param  array<string, string|null>  $query
     * @return array<string, string|null>
     */
    private static function paged(string $path, array $query): array
    {
        return preg_match('#^commits/[^/]+/replies$#', $path) === 1 ? [...$query, 'limit' => (string) self::RepliesPerPage] : $query;
    }

    /**
     * The request target: the path as the server sees it, plus the query string.
     *
     * @param  array<string, string|null>  $query
     */
    private function target(string $path, array $query): string
    {
        $prefix = rtrim((string) parse_url($this->baseUrl, PHP_URL_PATH), '/');
        $query = array_filter($query, fn (?string $value): bool => $value !== null && $value !== '');

        return $prefix.'/api/v1/'.$path.($query === [] ? '' : '?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986));
    }

    private function origin(): string
    {
        $parts = parse_url($this->baseUrl);

        return ($parts['scheme'] ?? 'https').'://'.($parts['host'] ?? '').(isset($parts['port']) ? ':'.$parts['port'] : '');
    }

    /**
     * @return array<string, mixed>
     */
    private function json(Response $response): array
    {
        $json = $response->json();

        return is_array($json) ? $json : [];
    }

    private function appleLinked(Response $response): bool
    {
        return ($this->json($response)['apple_linked'] ?? false) === true;
    }

    /**
     * @return array<string, mixed>
     */
    private function data(Response $response): array
    {
        $data = $this->json($response)['data'] ?? null;

        return is_array($data) ? $data : [];
    }
}
