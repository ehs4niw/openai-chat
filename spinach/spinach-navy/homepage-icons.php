<?php
defined('ABSPATH') || exit;

function sn_home_icon($name) {
    $icons = array(
        'graduate' => '<path d="M2 8l10-5 10 5-10 5L2 8zm4 2v6q6 5 12 0v-6m4-2v8"/>',
        'gift' => '<path d="M3 12h18V7H3zm2 0v9h14v-9m-7-5v14m0-14C2 8 6-3 12 7c6-10 10 1 0 0z"/>',
        'check-circle' => '<circle cx="12" cy="12" r="10"/><path d="m7 12 3 3 7-7"/>',
        'folder' => '<path d="M3 5h7l2 2h9v13H3z"/>',
        'lock' => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 4v3"/>',
        'bag' => '<path d="M4 7h16l2 14H2L4 7zM8 9V5a4 4 0 0 1 8 0v4"/>',
        'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 11v6m0-10h.01"/>',
        'target' => '<circle cx="11" cy="13" r="9"/><circle cx="11" cy="13" r="5"/><path d="m11 13 10-10m-5 0h5v5"/>',
        'chart' => '<path d="M3 3v18h18M7 17v-5m5 5V7m5 10V3"/>',
        'film' => '<rect x="2" y="3" width="20" height="18" rx="2"/><path d="M7 3v18M17 3v18M2 9h5m-5 6h5m10-6h5m-5 6h5"/>',
        'bookmark' => '<path d="M6 3h12v19l-6-4-6 4z"/>',
        'maximize' => '<path d="M3 9V3h6m6 0h6v6m0 6v6h-6m-6 0H3v-6"/>',
        'person' => '<circle cx="12" cy="7" r="4" fill="currentColor" stroke="none"/><path d="M4 23v-3a8 8 0 0 1 16 0v3" fill="currentColor" stroke="none"/>',
        'truck' => '<rect x="2" y="4" width="13" height="12" rx="1"/><path d="M15 8h4l3 4v4h-7"/><circle cx="6" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>',
        'visibility' => '<path d="M2 12s4-6 10-6 10 6 10 6-4 6-10 6-10-6-10-6z"/><circle cx="12" cy="12" r="2.5"/>',
        'bolt' => '<path d="m13 2-9 12h7l-1 8 10-12h-7z"/>',
        'cart' => '<path d="M2 3h3l3 13h11l3-9H6"/><circle cx="9" cy="21" r="1"/><circle cx="18" cy="21" r="1"/>',
        'bell' => '<path d="M18 8a6 6 0 0 0-12 0c0 8-3 8-3 10h18c0-2-3-2-3-10m-8 12a2 2 0 0 0 4 0"/>',
        'home' => '<path d="m2 11 10-9 10 9M5 10v11h5v-6h4v6h5V10"/>',
        'laptop' => '<rect x="4" y="4" width="16" height="12" rx="1.5"/><path d="M2 20h20l-2-4H4z"/>',
        'video-alt3' => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="m10 9 5 3-5 3z"/>',
        'book-alt' => '<path d="M12 6c-3-3-7-3-10-2v15c3-1 7-1 10 2 3-3 7-3 10-2V4c-3-1-7-1-10 2zm0 0v15"/>',
        'book' => '<path d="M12 6c-3-3-7-3-10-2v15c3-1 7-1 10 2 3-3 7-3 10-2V4c-3-1-7-1-10 2zm0 0v15"/>',
        'format-audio' => '<path d="M3 14v-3a9 9 0 0 1 18 0v4m0 3c0 2-2 3-5 3h-4"/><rect x="2" y="12" width="5" height="7" rx="2"/><rect x="17" y="12" width="5" height="7" rx="2"/>',
        'groups' => '<circle cx="12" cy="6" r="3"/><path d="M5 21v-2a7 7 0 0 1 14 0v2M4 11a3 3 0 1 1 1-6m15 6a3 3 0 1 0-1-6M2 19v-2a4 4 0 0 1 3-4m17 6v-2a4 4 0 0 0-3-4"/>',
        'clipboard' => '<rect x="4" y="4" width="16" height="18" rx="2"/><rect x="8" y="2" width="8" height="5" rx="1"/><path d="m8 14 2 2 5-5"/>',
        'clock' => '<circle cx="12" cy="12" r="9.5"/><path d="M12 6v6l4 2"/>',
        'calendar-alt' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 2v6m10-6v6M3 10h18m-14 4h1m4 0h1m4 0h1M7 17h1m4 0h1"/>',
        'media-document' => '<path d="M5 2h9l5 5v15H5zM14 2v6h5M8 12h8m-8 4h8"/>',
        'archive' => '<path d="m12 2 10 5-10 5L2 7zm10 10-10 5-10-5m20 5-10 5-10-5"/>',
        'edit' => '<path d="m4 15-1 6 6-1L21 8l-5-5zM13 6l5 5M4 15l5 5"/>',
        'play' => '<circle cx="12" cy="12" r="10"/><path d="m10 8 6 4-6 4z"/>',
        'list' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 8h1m3 0h6M7 12h1m3 0h6M7 16h1m3 0h6"/>',
        'live' => '<circle cx="12" cy="12" r="1"/><path d="M8 8a6 6 0 0 0 0 8m8-8a6 6 0 0 1 0 8M5 5a10 10 0 0 0 0 14M19 5a10 10 0 0 1 0 14"/>',
        'trophy' => '<path d="M7 3h10v6a5 5 0 0 1-10 0zm0 2H3v2a4 4 0 0 0 4 4m10-6h4v2a4 4 0 0 1-4 4m-5 3v6m-5 1h10"/>',
        'comment' => '<path d="M21 11a9 8 0 1 0-5 7l5 3-1-6a9 8 0 0 0 1-4Z"/>',
        'filter' => '<path d="M3 4h18l-7 8v7l-4 2v-9z"/>',
        'update' => '<path d="M3 10a9 9 0 1 1 3 9M3 4v6h6"/>',
        'yes' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
        'search' => '<circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/>',
        'star-filled' => '<path d="m12 2 3 6 7 1-5 5 1 7-6-3-6 3 1-7-5-5 7-1z" fill="currentColor"/>',
        'awards' => '<path d="M7 3h10v6a5 5 0 0 1-10 0zm0 2H3v2a4 4 0 0 0 4 4m10-6h4v2a4 4 0 0 1-4 4m-5 3v6m-5 1h10"/>',
        'prev' => '<path d="m14 6-6 6 6 6"/>',
        'next' => '<path d="m10 6 6 6-6 6"/>',
    );
    if (isset($icons[$name])) {
        echo '<svg class="sn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $icons[$name] . '</svg>';
    }
}
