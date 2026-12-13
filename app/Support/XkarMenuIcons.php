<?php

namespace App\Support;

final class XkarMenuIcons
{
    public const PATHS = [
        'home' => 'M3 10l9-7 9 7v11h-6v-7H9v7H3z',
        'info' => 'M12 11v5m0-8h.01 M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'grid' => 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
        'briefcase' => 'M3 8h18v13H3z M8 8V4h8v4 M3 13h18 M10 13v3h4v-3',
        'newspaper' => 'M4 3h16v18H4z M8 8h8 M8 12h8 M8 16h4',
        'mail' => 'M3 5h18v14H3z M3 6l9 7 9-7',
        'user' => 'M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z M4 21v-2a5 5 0 0 1 5-5h6a5 5 0 0 1 5 5v2',
        'headphones' => 'M3 14v-2a9 9 0 0 1 18 0v2 M3 14h4v6H5a2 2 0 0 1-2-2z M21 14h-4v6h2a2 2 0 0 0 2-2z',
        'shopping-cart' => 'M2 3h3l3 12h11l3-8H6 M10 20h.01 M18 20h.01',
        'download' => 'M12 3v12m-5-5 5 5 5-5 M4 16v5h16v-5',
        'calendar' => 'M4 5h16v16H4z M8 3v4m8-4v4 M4 10h16',
        'book' => 'M3 4h5a4 4 0 0 1 4 4 4 4 0 0 1 4-4h5v15h-5a4 4 0 0 0-4 2 4 4 0 0 0-4-2H3z M12 8v13',
        'wallet' => 'M3 6h18v14H3z M3 6l14-3v3 M21 11h-6v5h6 M17 13.5h.01',
        'globe' => 'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z M3 12h18 M12 3c5 5 5 13 0 18-5-5-5-13 0-18Z',
        'server' => 'M3 4h18v6H3z M3 14h18v6H3z M7 7h.01 M7 17h.01',
        'search' => 'M16 10a6 6 0 1 1-12 0 6 6 0 0 1 12 0z M14.5 14.5 21 21',
        'settings' => 'M4 6h16 M4 12h16 M4 18h16 M8 3v6 M16 9v6 M10 15v6',
        'users' => 'M14 7a3 3 0 1 1-6 0 3 3 0 0 1 6 0z M4 20v-2a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v2 M16 4a3 3 0 0 1 0 6 M19 14a4 4 0 0 1 3 4v2',
        'file-text' => 'M5 3h9l5 5v13H5z M14 3v5h5 M8 12h8 M8 16h8',
        'folder' => 'M3 5h7l2 3h9v12H3z',
        'image' => 'M3 4h18v16H3z M3 17l5-5 4 4 4-6 5 7 M9 8h.01',
        'video' => 'M3 5h18v14H3z M10 9l5 3-5 3z',
        'music' => 'M9 18V5l11-2v13M9 10l11-2 M9 18c0 3-6 3-6 0s6-3 6 0 M20 16c0 3-6 3-6 0s6-3 6 0',
        'phone' => 'M5 3h4l2 5-3 2a14 14 0 0 0 6 6l2-3 5 2v4a2 2 0 0 1-2 2A17 17 0 0 1 3 5a2 2 0 0 1 2-2z',
        'message' => 'M3 4h18v13H9l-6 4z M7 9h10 M7 12h7',
        'map-pin' => 'M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 0 1 14 0z M14 10a2 2 0 1 1-4 0 2 2 0 0 1 4 0z',
        'clock' => 'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z M12 7v5l4 2',
        'bell' => 'M5 16h14l-2-3V9a5 5 0 0 0-10 0v4z M10 20h4',
        'star' => 'm12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-2.9-5.6 2.9 1.1-6.2L3 9.6l6.2-.9z',
        'bookmark' => 'M6 3h12v18l-6-4-6 4z',
        'heart' => 'M12 21 4.5 13.5a5 5 0 0 1 7-7l.5.5.5-.5a5 5 0 0 1 7 7z',
        'shield' => 'M12 3 4 6v6c0 4 3 7 8 9 5-2 8-5 8-9V6z M9 12l2 2 4-4',
        'lock' => 'M5 10h14v11H5z M8 10V7a4 4 0 0 1 8 0v3 M12 14v3',
        'cloud' => 'M6 19h12a4 4 0 0 0 0-8 6 6 0 0 0-11-3 6 6 0 0 0-1 11z',
        'database' => 'M20 6c0 4-16 4-16 0s16-4 16 0z M4 6v12c0 4 16 4 16 0V6 M4 12c0 4 16 4 16 0',
        'code' => 'm8 6-6 6 6 6 M16 6l6 6-6 6 M14 4l-4 16',
        'terminal' => 'M3 4h18v16H3z m4 5 3 3-3 3 M13 15h4',
        'chart' => 'M4 3v17h17 M8 16v-4 M13 16V8 M18 16V5',
        'credit-card' => 'M3 5h18v14H3z M3 10h18 M7 15h4',
        'package' => 'm12 3 8 4v10l-8 4-8-4V7z M4 7l8 4 8-4 M12 11v10 M8 5l8 4',
        'truck' => 'M2 5h12v12H2z M14 9h4l4 4v4h-8 M8 18a2 2 0 1 1-4 0 2 2 0 0 1 4 0z M20 18a2 2 0 1 1-4 0 2 2 0 0 1 4 0z',
        'external-link' => 'M13 4h7v7 M20 4l-9 9 M10 5H4v15h15v-6',
        'rss' => 'M4 4a16 16 0 0 1 16 16 M4 11a9 9 0 0 1 9 9 M5 19h.01',
        'link' => 'M10 13a4 4 0 0 0 6 0l3-3a4 4 0 0 0-6-6l-2 2 M14 11a4 4 0 0 0-6 0l-3 3a4 4 0 0 0 6 6l2-2',
    ];

    public const KEYWORDS = [
        'home' => 'home',
        'about' => 'info',
        'service' => 'grid', 'services' => 'grid', 'apps' => 'grid', 'tools' => 'grid',
        'portfolio' => 'briefcase', 'projects' => 'briefcase',
        'story' => 'newspaper', 'stories' => 'newspaper', 'news' => 'newspaper', 'blog' => 'newspaper',
        'contact' => 'mail', 'email' => 'mail',
        'account' => 'user', 'login' => 'user', 'profile' => 'user', 'dashboard' => 'user',
        'support' => 'headphones', 'help' => 'headphones',
        'shop' => 'shopping-cart', 'store' => 'shopping-cart', 'cart' => 'shopping-cart',
        'download' => 'download', 'downloads' => 'download',
        'events' => 'calendar', 'calendar' => 'calendar',
        'docs' => 'book', 'documentation' => 'book',
        'billing' => 'wallet', 'payments' => 'wallet',
        'search' => 'search', 'settings' => 'settings',
        'team' => 'users', 'members' => 'users',
        'files' => 'folder', 'documents' => 'file-text',
        'gallery' => 'image', 'photos' => 'image', 'videos' => 'video',
        'phone' => 'phone', 'chat' => 'message', 'location' => 'map-pin',
        'schedule' => 'clock', 'notifications' => 'bell', 'favorites' => 'star',
        'security' => 'shield', 'privacy' => 'lock', 'cloud' => 'cloud',
        'database' => 'database', 'code' => 'code', 'terminal' => 'terminal',
        'analytics' => 'chart', 'shipping' => 'truck', 'rss' => 'rss',
        'domains' => 'globe', 'hosting' => 'server',
    ];

    public static function resolve(string $icon, string $label, string $destination): string
    {
        if (isset(self::PATHS[$icon])) {
            return $icon;
        }

        if ($destination === '/') {
            return 'home';
        }

        $destination = preg_replace('~^https?://[^/?#]+~i', '', $destination);
        $tokens = preg_split('/[^a-z0-9]+/', strtolower($label.' '.$destination), -1, PREG_SPLIT_NO_EMPTY);
        foreach ($tokens as $token) {
            if (isset(self::KEYWORDS[$token])) {
                return self::KEYWORDS[$token];
            }
        }

        return 'link';
    }
}
