<?php

namespace App\Icons;

use Native\Mobile\Icon\Icon;

/**
 * The Lucide icons the web draws.
 *
 * Their SVGs, from lucide-react 1.57.0, are in resources/icons, and the
 * NativePHP build turns each one into a template image on iOS and a
 * VectorDrawable on Android, so both platforms draw the web's strokes, tinted
 * like any other icon. `$filled` is the on state of a star, a bookmark or a
 * pin, which the web draws as the same shape with `fill-current`.
 *
 * A new case needs its SVG in resources/icons and a line in custom().
 */
enum Lucide
{
    case GitCommitVertical;
    case Bell;
    case MessagesSquare;
    case UserRound;
    case Settings2;
    case MessageSquareReply;
    case Link;
    case Star;
    case Bookmark;
    case Trash2;
    case CornerDownRight;
    case ChevronRight;
    case ChevronLeft;
    case ChevronDown;
    case ChevronsUp;
    case Hourglass;
    case ArrowUpRight;
    case ArrowUp;
    case Pin;
    case ListOrdered;
    case ListTree;
    /** lucide-react 1.57 draws Building2 as building-complex, so that is the drawing in building-2.svg. */
    case Building2;
    case MapPin;
    case CalendarDays;
    case Clock3;
    /** Lucide has no brand marks, so this is GitHub's own, as the web draws it. */
    case Github;
    case Quote;
    case Check;
    case X;
    case UserPlus;
    case UserCheck;
    case AtSign;
    case Award;
    case Ellipsis;
    case Flag;
    case RefreshCw;
    case LockKeyhole;
    case VolumeX;
    case Volume2;
    case Ban;
    case Archive;
    case ArchiveRestore;
    case SquarePen;
    case UsersRound;
    case Search;
    case Reply;
    case SmilePlus;
    case Lightbulb;
    case Bug;
    case ImagePlus;
    case Image;
    case Download;
    case Camera;
    case ChartBar;
    case Eye;
    case EyeOff;
    case Plus;
    case Vibrate;

    // The achievement badges, named as devnull names their icons (see forBadge()).
    case Terminal;
    case FileCode;
    case Flame;
    case Zap;
    case Server;
    case Box;
    case Shield;
    case Sparkles;
    case GitMerge;
    case Maximize;
    case Key;
    case BotOff;
    case Bomb;
    /** Lucide has no dragon ball, so this is the web's own drawing, from its dragon-ball-icon.tsx. */
    case DragonBall;
    /** Lucide has no mushroom cloud either, so this is the web's mushroom-cloud-icon.tsx. */
    case MushroomCloud;
    case GitCommitHorizontal;
    case PinOff;
    case BellOff;
    case LogOut;
    case UserMinus;
    case Mic;
    case Play;
    case Pause;
    case RotateCw;
    case Square;
    case Copy;
    case Phone;
    case PhoneOff;
    case MicOff;
    case Share;
    case Share2;
    case BadgeCheck;
    case Gamepad;
    case TabletSmartphone;

    /**
     * The icon the web's inbox draws for a kind of notification.
     */
    public static function forNotification(string $type): self
    {
        return match ($type) {
            'followed' => self::UserPlus,
            'leveled_up' => self::ChevronsUp,
            'quoted' => self::Quote,
            'starred' => self::Star,
            'mentioned' => self::AtSign,
            'approved' => self::Check,
            'rejected' => self::X,
            'timed_out' => self::Hourglass,
            'first_commit' => self::GitCommitVertical,
            default => self::MessageSquareReply,
        };
    }

    /**
     * The icon devnull names for an achievement badge, as the web's shelf maps it, or the terminal for one it doesn't know.
     */
    public static function forBadge(string $icon): self
    {
        return match ($icon) {
            'file-code' => self::FileCode,
            'flame' => self::Flame,
            'zap' => self::Zap,
            'server' => self::Server,
            'box' => self::Box,
            'shield' => self::Shield,
            'star' => self::Star,
            'sparkles' => self::Sparkles,
            'git-merge' => self::GitMerge,
            'maximize' => self::Maximize,
            'key' => self::Key,
            'bot-off' => self::BotOff,
            'bomb' => self::Bomb,
            'dragon-ball' => self::DragonBall,
            'mushroom-cloud' => self::MushroomCloud,
            'git-commit-horizontal' => self::GitCommitHorizontal,
            default => self::Terminal,
        };
    }

    /**
     * The `custom:<name>` icon drawn from resources/icons/<name>.svg.
     */
    public function custom(bool $filled = false): string
    {
        return Icon::custom(match ($this) {
            self::GitCommitVertical => 'git-commit-vertical',
            self::Bell => 'bell',
            self::MessagesSquare => 'messages-square',
            self::UserRound => 'user-round',
            self::Settings2 => 'settings-2',
            self::MessageSquareReply => 'message-square-reply',
            self::Link => 'link',
            self::Star => $filled ? 'star-filled' : 'star',
            self::Bookmark => $filled ? 'bookmark-filled' : 'bookmark',
            self::Trash2 => 'trash-2',
            self::CornerDownRight => 'corner-down-right',
            self::ChevronRight => 'chevron-right',
            self::ChevronLeft => 'chevron-left',
            self::ChevronDown => 'chevron-down',
            self::ArrowUpRight => 'arrow-up-right',
            self::ArrowUp => 'arrow-up',
            self::ChevronsUp => 'chevrons-up',
            self::Hourglass => 'hourglass',
            self::ListOrdered => 'list-ordered',
            self::ListTree => 'list-tree',
            self::Building2 => 'building-2',
            self::MapPin => 'map-pin',
            self::CalendarDays => 'calendar-days',
            self::Github => 'github',
            self::Quote => 'quote',
            self::Check => 'check',
            self::X => 'x',
            self::UserPlus => 'user-plus',
            self::UserCheck => 'user-check',
            self::AtSign => 'at-sign',
            self::Award => 'award',
            self::Ellipsis => 'ellipsis',
            self::Flag => 'flag',
            self::RefreshCw => 'refresh-cw',
            self::LockKeyhole => 'lock-keyhole',
            self::Clock3 => 'clock-3',
            self::VolumeX => 'volume-x',
            self::Volume2 => 'volume-2',
            self::Ban => 'ban',
            self::Archive => 'archive',
            self::ArchiveRestore => 'archive-restore',
            self::SquarePen => 'square-pen',
            self::UsersRound => 'users-round',
            self::Search => 'search',
            self::Reply => 'reply',
            self::SmilePlus => 'smile-plus',
            self::Lightbulb => 'lightbulb',
            self::Bug => 'bug',
            self::ImagePlus => 'image-plus',
            self::Image => 'image',
            self::Download => 'download',
            self::Camera => 'camera',
            self::ChartBar => 'chart-bar',
            self::Eye => 'eye',
            self::EyeOff => 'eye-off',
            self::Plus => 'plus',
            self::Vibrate => 'vibrate',
            self::Terminal => 'terminal',
            self::FileCode => 'file-code',
            self::Flame => 'flame',
            self::Zap => 'zap',
            self::Server => 'server',
            self::Box => 'box',
            self::Shield => 'shield',
            self::Sparkles => 'sparkles',
            self::GitMerge => 'git-merge',
            self::Maximize => 'maximize',
            self::Key => 'key',
            self::BotOff => 'bot-off',
            self::Bomb => 'bomb',
            self::DragonBall => 'dragon-ball',
            self::MushroomCloud => 'mushroom-cloud',
            self::GitCommitHorizontal => 'git-commit-horizontal',
            self::Pin => $filled ? 'pin-filled' : 'pin',
            self::PinOff => 'pin-off',
            self::BellOff => 'bell-off',
            self::LogOut => 'log-out',
            self::UserMinus => 'user-minus',
            self::Mic => 'mic',
            self::Play => 'play-filled',
            self::Pause => 'pause-filled',
            self::RotateCw => 'rotate-cw',
            self::Square => 'square-filled',
            self::Copy => 'copy',
            self::Phone => 'phone',
            self::PhoneOff => 'phone-off',
            self::MicOff => 'mic-off',
            self::Share => 'share',
            self::Share2 => 'share-2',
            self::BadgeCheck => 'badge-check',
            self::Gamepad => 'gamepad',
            self::TabletSmartphone => 'tablet-smartphone',
        });
    }

    public function ios(bool $filled = false): string
    {
        return $this->custom($filled);
    }

    public function android(bool $filled = false): string
    {
        return $this->custom($filled);
    }
}
