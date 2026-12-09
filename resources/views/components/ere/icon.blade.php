@props([
    'name' => 'circle-dot',
    'filled' => false,
])

@php
    $raw = trim((string) $name);
    $emojiMap = [
        '✓' => 'check',
        '✅' => 'check-circle',
        '✕' => 'x',
        '✗' => 'x',
        '❌' => 'x-circle',
        '🛡️' => 'shield-check',
        '🛡' => 'shield-check',
        '⚠️' => 'alert-triangle',
        '⚠' => 'alert-triangle',
        '🚨' => 'siren',
        '🔒' => 'lock',
        '🔐' => 'lock-keyhole',
        '🔏' => 'lock-keyhole',
        '🔓' => 'unlock',
        '🛑' => 'ban',
        '🚫' => 'ban',
        '🚭' => 'ban',
        '🤫' => 'volume-x',
        '🏠' => 'home',
        '🏡' => 'home',
        '🏘️' => 'building',
        '🏘' => 'building',
        '🏢' => 'building-2',
        '🏙️' => 'building-2',
        '🏙' => 'building-2',
        '🏛️' => 'landmark',
        '🏛' => 'landmark',
        '🏗️' => 'hard-hat',
        '🏗' => 'hard-hat',
        '🏭' => 'factory',
        '🏨' => 'hotel',
        '🛏️' => 'bed',
        '🛏' => 'bed',
        '🛋️' => 'sofa',
        '🛋' => 'sofa',
        '🚪' => 'door-open',
        '🚿' => 'bath',
        '🚰' => 'droplet',
        '📐' => 'ruler',
        '⛆' => 'maximize-2',
        '⛶' => 'maximize-2',
        '🌳' => 'trees',
        '🌿' => 'leaf',
        '🏖️' => 'umbrella',
        '🏖' => 'umbrella',
        '🚗' => 'car',
        '🔑' => 'key',
        '⚡' => 'zap',
        '🔌' => 'plug',
        '🔧' => 'wrench',
        '🧹' => 'sparkles',
        '📷' => 'camera',
        '📸' => 'camera',
        '📊' => 'bar-chart-2',
        '💳' => 'credit-card',
        '🏦' => 'landmark',
        '💸' => 'banknote',
        '🏷️' => 'tag',
        '🏷' => 'tag',
        '🧾' => 'receipt',
        '📜' => 'scroll-text',
        '📋' => 'clipboard-list',
        '📄' => 'file-text',
        '📝' => 'file-edit',
        '⚖️' => 'scale',
        '⚖' => 'scale',
        '💼' => 'briefcase',
        '📦' => 'package',
        '🛍️' => 'shopping-bag',
        '🛍' => 'shopping-bag',
        '💬' => 'message-square',
        '🗣️' => 'message-square',
        '📢' => 'megaphone',
        '✉️' => 'mail',
        '✉' => 'mail',
        '📫' => 'inbox',
        '📭' => 'inbox',
        '📥' => 'download',
        '📤' => 'upload',
        '📱' => 'smartphone',
        '📲' => 'smartphone',
        '📞' => 'phone',
        '🔔' => 'bell',
        '🔍' => 'search',
        '🌐' => 'globe',
        '🌍' => 'globe',
        '🧭' => 'compass',
        '🗺️' => 'map',
        '🗺' => 'map',
        '📍' => 'map-pin',
        '🚩' => 'flag',
        '📌' => 'pin',
        '⌖' => 'crosshair',
        '📅' => 'calendar',
        '🕒' => 'clock',
        '⏳' => 'hourglass',
        '⌛' => 'hourglass',
        '⏱️' => 'timer',
        '⏱' => 'timer',
        '👁️' => 'eye',
        '👁' => 'eye',
        '🙈' => 'eye-off',
        '❤️' => 'heart',
        '❤' => 'heart',
        '🧡' => 'heart',
        '🤍' => 'heart',
        '♡' => 'heart',
        '♥' => 'heart',
        '⭐' => 'star',
        '★' => 'star',
        '🌟' => 'sparkles',
        '✨' => 'sparkles',
        '✦' => 'sparkles',
        '👆' => 'mouse-pointer-click',
        '➕' => 'plus',
        '✏️' => 'pencil',
        '✏' => 'pencil',
        '🗑️' => 'trash-2',
        '🗑' => 'trash-2',
        '⚙️' => 'settings',
        '⚙' => 'settings',
        '🔄' => 'refresh-cw',
        '⏪' => 'rotate-ccw',
        '💾' => 'save',
        '🖨️' => 'printer',
        '🖨' => 'printer',
        '🔗' => 'link',
        '📎' => 'paperclip',
        '🖥️' => 'monitor',
        '🖥' => 'monitor',
        '🎬' => 'film',
        '🖼️' => 'image',
        '🖼' => 'image',
        '🎫' => 'ticket',
        '🚀' => 'send',
        '🤖' => 'cpu',
        '💡' => 'lightbulb',
        '🧪' => 'flask-conical',
        '🔬' => 'flask-conical',
        '☰' => 'list',
        '❮' => 'chevron-left',
        '❯' => 'chevron-right',
        '➔' => 'arrow-right',
        '⏸️' => 'pause',
        '⏸' => 'pause',
        '🃏' => 'layout-grid',
        '🔘' => 'circle-dot',
        '🔲' => 'square',
        '🌑' => 'moon',
        '👤' => 'user',
        '👥' => 'users',
        '👨‍💼' => 'user',
        '👨‍👩‍👧' => 'users',
        '👑' => 'crown',
        '🕵️' => 'user-check',
        '🤝' => 'handshake',
        '☕' => 'coffee',
        '🍲' => 'utensils',
        '✈️' => 'plane',
        '✈' => 'plane',
        '🏥' => 'heart-pulse',
        '🌄' => 'sunrise',
        '🌅' => 'sunrise',
        '🌇' => 'sunrise',
        '🏖' => 'umbrella',
        '🥾' => 'footprints',
        '🎭' => 'award',
        '🎉' => 'award',
        '🐘' => 'database',
        '📁' => 'folder',
        '📂' => 'folder-open',
        '🪪' => 'id-card',
        '💳' => 'credit-card',
        '🇪🇹' => 'globe',
        '🇬🇧' => 'globe',
        '🇸🇦' => 'globe',
        '🇫🇷' => 'globe',
        '🇸🇴' => 'globe',
        '🇰🇪' => 'globe',
        '🇪🇸' => 'globe',
        '🇹🇷' => 'globe',
        '🇨🇳' => 'globe',
    ];
    $icon = $emojiMap[$raw] ?? $raw;
    if (preg_match('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $icon)) {
        $icon = 'sparkles';
    }
    $svgAttrs = $attributes->merge([
        'class' => 'ere-icon inline-block w-4 h-4 shrink-0',
        'viewBox' => '0 0 24 24',
        'fill' => $filled ? 'currentColor' : 'none',
        'stroke' => 'currentColor',
        'stroke-width' => '1.75',
        'stroke-linecap' => 'round',
        'stroke-linejoin' => 'round',
        'aria-hidden' => 'true',
    ]);
@endphp

<svg {{ $svgAttrs }}>
@switch($icon)
    @case('check')
        <path d="M20 6 9 17l-5-5" />
        @break
    @case('check-circle')
        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
        <path d="m9 11 3 3L22 4" />
        @break
    @case('x')
        <path d="M18 6 6 18" />
        <path d="m6 6 12 12" />
        @break
    @case('x-circle')
        <circle cx="12" cy="12" r="10" />
        <path d="m15 9-6 6" />
        <path d="m9 9 6 6" />
        @break
    @case('plus')
        <path d="M5 12h14" />
        <path d="M12 5v14" />
        @break
    @case('pencil')
    @case('file-edit')
        <path d="M12 20h9" />
        <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z" />
        @break
    @case('trash-2')
        <path d="M3 6h18" />
        <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" />
        <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" />
        <line x1="10" x2="10" y1="11" y2="17" />
        <line x1="14" x2="14" y1="11" y2="17" />
        @break
    @case('shield')
        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
        @break
    @case('shield-check')
        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
        <path d="m9 12 2 2 4-4" />
        @break
    @case('shield-alert')
        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
        <path d="M12 8v4" />
        <path d="M12 16h.01" />
        @break
    @case('alert-triangle')
        <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z" />
        <path d="M12 9v4" />
        <path d="M12 17h.01" />
        @break
    @case('siren')
        <path d="M7 18v-6a5 5 0 1 1 10 0v6" />
        <path d="M5 21a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-1a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2z" />
        <path d="M21 12h1" />
        <path d="M18.5 4.5 18 5" />
        <path d="M2 12h1" />
        <path d="M12 2v1" />
        @break
    @case('lock')
    @case('lock-keyhole')
        <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
        <path d="M7 11V7a5 5 0 0 1 10 0v4" />
        @break
    @case('unlock')
        <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
        <path d="M7 11V7a5 5 0 0 1 9.9-1" />
        @break
    @case('ban')
        <circle cx="12" cy="12" r="10" />
        <path d="m4.9 4.9 14.2 14.2" />
        @break
    @case('volume-x')
        <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5" />
        <line x1="22" x2="16" y1="9" y2="15" />
        <line x1="16" x2="22" y1="9" y2="15" />
        @break
    @case('home')
        <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
        <polyline points="9 22 9 12 15 12 15 22" />
        @break
    @case('building')
        <rect width="16" height="20" x="4" y="2" rx="2" ry="2" />
        <path d="M9 22v-4h6v4" />
        <path d="M8 6h.01" /><path d="M16 6h.01" />
        <path d="M12 6h.01" /><path d="M12 10h.01" />
        <path d="M12 14h.01" /><path d="M16 10h.01" />
        <path d="M16 14h.01" /><path d="M8 10h.01" /><path d="M8 14h.01" />
        @break
    @case('building-2')
        <path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z" />
        <path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2" />
        <path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2" />
        <path d="M10 6h4" /><path d="M10 10h4" />
        <path d="M10 14h4" /><path d="M10 18h4" />
        @break
    @case('landmark')
        <line x1="3" x2="21" y1="22" y2="22" />
        <line x1="6" x2="6" y1="18" y2="11" />
        <line x1="10" x2="10" y1="18" y2="11" />
        <line x1="14" x2="14" y1="18" y2="11" />
        <line x1="18" x2="18" y1="18" y2="11" />
        <polygon points="12 2 20 7 4 7" />
        @break
    @case('hard-hat')
        <path d="M2 18a1 1 0 0 0 1 1h18a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1H3a1 1 0 0 0-1 1v2z" />
        <path d="M10 10V5a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v5" />
        <path d="M4 15v-3a6 6 0 0 1 6-6h0" />
        <path d="M14 6h0a6 6 0 0 1 6 6v3" />
        @break
    @case('factory')
        <path d="M2 20a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8l-7 5V8l-7 5V4a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z" />
        <path d="M17 18h1" /><path d="M12 18h1" /><path d="M7 18h1" />
        @break
    @case('hotel')
    @case('bed')
        <path d="M2 4v16" />
        <path d="M2 8h18a2 2 0 0 1 2 2v10" />
        <path d="M2 17h20" />
        <path d="M6 8v9" />
        @break
    @case('sofa')
        <path d="M20 9V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v3" />
        <path d="M2 11v5a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-5a2 2 0 0 0-4 0v2H6v-2a2 2 0 0 0-4 0Z" />
        <path d="M4 18v2" /><path d="M20 18v2" />
        @break
    @case('door-open')
        <path d="M13 4h3a2 2 0 0 1 2 2v14" />
        <path d="M2 20h3" /><path d="M13 20h9" />
        <path d="M10 12v.01" />
        <path d="M13 4.562v16.157a1 1 0 0 1-1.242.97L5 20V5.562a2 2 0 0 1 1.515-1.94l4-1A2 2 0 0 1 13 4.561Z" />
        @break
    @case('bath')
        <path d="M9 6 6.5 3.5a1.5 1.5 0 0 0-1-.5C4.683 3 4 3.683 4 4.5V17a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-5" />
        <line x1="10" x2="8" y1="5" y2="7" />
        <line x1="2" x2="22" y1="12" y2="12" />
        <line x1="7" x2="7" y1="19" y2="21" />
        <line x1="17" x2="17" y1="19" y2="21" />
        @break
    @case('droplet')
        <path d="M12 22a7 7 0 0 0 7-7c0-2-1-3.9-3-5.5s-3.5-4-4-6.5c-.5 2.5-2 4.9-4 6.5C6 11.1 5 13 5 15a7 7 0 0 0 7 7z" />
        @break
    @case('ruler')
        <path d="M21.3 15.3a2.4 2.4 0 0 1 0 3.4l-2.6 2.6a2.4 2.4 0 0 1-3.4 0L2.7 8.7a2.41 2.41 0 0 1 0-3.4l2.6-2.6a2.41 2.41 0 0 1 3.4 0Z" />
        <path d="m14.5 12.5 2-2" /><path d="m11.5 9.5 2-2" />
        <path d="m8.5 6.5 2-2" /><path d="m17.5 15.5 2-2" />
        @break
    @case('maximize-2')
        <polyline points="15 3 21 3 21 9" />
        <polyline points="9 21 3 21 3 15" />
        <line x1="21" x2="14" y1="3" y2="10" />
        <line x1="3" x2="10" y1="21" y2="14" />
        @break
    @case('trees')
        <path d="M10 10v.2A3 3 0 0 1 8.9 16H5a3 3 0 0 1-1-5.8V10a3 3 0 0 1 6 0Z" />
        <path d="M7 16v6" /><path d="M13 19v3" />
        <path d="M12 19h8.3a1 1 0 0 0 .7-1.7L18 14h.3a1 1 0 0 0 .7-1.7L16 9h.2a1 1 0 0 0 .8-1.7L13 3l-1.4 1.5" />
        @break
    @case('leaf')
        <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z" />
        <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12" />
        @break
    @case('umbrella')
        <path d="M22 12a10.06 10.06 0 0 0-20 0Z" />
        <path d="M12 12v8a2 2 0 0 0 4 0" />
        <path d="M12 2v1" />
        @break
    @case('car')
        <path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2" />
        <circle cx="7" cy="17" r="2" />
        <path d="M9 17h6" />
        <circle cx="17" cy="17" r="2" />
        @break
    @case('key')
        <circle cx="7.5" cy="15.5" r="5.5" />
        <path d="m21 2-9.6 9.6" />
        <path d="m15.5 7.5 3 3L22 7l-3-3" />
        @break
    @case('zap')
        <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2" />
        @break
    @case('plug')
        <path d="M12 22v-5" />
        <path d="M9 8V2" /><path d="M15 8V2" />
        <path d="M18 8v5a4 4 0 0 1-4 4h-4a4 4 0 0 1-4-4V8Z" />
        @break
    @case('wrench')
        <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z" />
        @break
    @case('sparkles')
        <path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z" />
        <path d="M5 3v4" /><path d="M19 17v4" /><path d="M3 5h4" /><path d="M17 19h4" />
        @break
    @case('camera')
        <path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z" />
        <circle cx="12" cy="13" r="3" />
        @break
    @case('bar-chart-2')
        <line x1="18" x2="18" y1="20" y2="10" />
        <line x1="12" x2="12" y1="20" y2="4" />
        <line x1="6" x2="6" y1="20" y2="14" />
        @break
    @case('credit-card')
        <rect width="20" height="14" x="2" y="5" rx="2" />
        <line x1="2" x2="22" y1="10" y2="10" />
        @break
    @case('banknote')
        <rect width="20" height="12" x="2" y="6" rx="2" />
        <circle cx="12" cy="12" r="2" />
        <path d="M6 12h.01M18 12h.01" />
        @break
    @case('tag')
        <path d="M12 2H2v10l9.29 9.29c.94.94 2.48.94 3.42 0l6.58-6.58c.94-.94.94-2.48 0-3.42L12 2Z" />
        <path d="M7 7h.01" />
        @break
    @case('receipt')
        <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z" />
        <path d="M8 7h8" /><path d="M8 11h8" /><path d="M8 15h4" />
        @break
    @case('scroll-text')
        <path d="M8 21h12a2 2 0 0 0 2-2v-2H10v2a2 2 0 1 1-4 0V5a2 2 0 1 0-4 0v3h4" />
        <path d="M19 17V5a2 2 0 0 0-2-2H4" />
        <path d="M15 8h-5" /><path d="M15 12h-5" />
        @break
    @case('clipboard-list')
        <rect width="8" height="4" x="8" y="2" rx="1" ry="1" />
        <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" />
        <path d="M12 11h4" /><path d="M12 16h4" />
        <path d="M8 11h.01" /><path d="M8 16h.01" />
        @break
    @case('file-text')
        <path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z" />
        <polyline points="14 2 14 8 20 8" />
        <line x1="16" x2="8" y1="13" y2="13" />
        <line x1="16" x2="8" y1="17" y2="17" />
        <line x1="10" x2="8" y1="9" y2="9" />
        @break
    @case('scale')
        <path d="m16 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z" />
        <path d="m2 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z" />
        <path d="M7 21h10" /><path d="M12 3v18" />
        <path d="M3 7h2c2 0 5-1 7-2 2 1 5 2 7 2h2" />
        @break
    @case('briefcase')
        <rect width="20" height="14" x="2" y="7" rx="2" ry="2" />
        <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16" />
        @break
    @case('package')
        <path d="m7.5 4.27 9 5.15" />
        <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" />
        <path d="m3.3 7 8.7 5 8.7-5" />
        <path d="M12 22V12" />
        @break
    @case('shopping-bag')
        <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z" />
        <path d="M3 6h18" />
        <path d="M16 10a4 4 0 0 1-8 0" />
        @break
    @case('message-square')
        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
        @break
    @case('megaphone')
        <path d="m3 11 18-5v12L3 14v-3z" />
        <path d="M11.6 16.8a3 3 0 1 1-5.8-1.6" />
        @break
    @case('mail')
        <rect width="20" height="16" x="2" y="4" rx="2" />
        <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
        @break
    @case('inbox')
        <polyline points="22 12 16 12 14 15 10 15 8 12 2 12" />
        <path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z" />
        @break
    @case('download')
        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
        <polyline points="7 10 12 15 17 10" />
        <line x1="12" x2="12" y1="15" y2="3" />
        @break
    @case('upload')
        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
        <polyline points="17 8 12 3 7 8" />
        <line x1="12" x2="12" y1="3" y2="15" />
        @break
    @case('smartphone')
        <rect width="14" height="20" x="5" y="2" rx="2" ry="2" />
        <path d="M12 18h.01" />
        @break
    @case('phone')
        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" />
        @break
    @case('bell')
        <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9" />
        <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" />
        @break
    @case('search')
        <circle cx="11" cy="11" r="8" />
        <path d="m21 21-4.3-4.3" />
        @break
    @case('globe')
    @case('languages')
        <circle cx="12" cy="12" r="10" />
        <path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20" />
        <path d="M2 12h20" />
        @break
    @case('compass')
        <circle cx="12" cy="12" r="10" />
        <polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76" />
        @break
    @case('map')
        <polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21" />
        <line x1="9" x2="9" y1="3" y2="18" />
        <line x1="15" x2="15" y1="6" y2="21" />
        @break
    @case('map-pin')
        <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" />
        <circle cx="12" cy="10" r="3" />
        @break
    @case('flag')
        <path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z" />
        <line x1="4" x2="4" y1="22" y2="15" />
        @break
    @case('pin')
        <line x1="12" x2="12" y1="17" y2="22" />
        <path d="M5 17h14v-1.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V6h1a2 2 0 0 0 0-4H8a2 2 0 0 0 0 4h1v4.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24Z" />
        @break
    @case('crosshair')
        <circle cx="12" cy="12" r="10" />
        <line x1="22" x2="18" y1="12" y2="12" />
        <line x1="6" x2="2" y1="12" y2="12" />
        <line x1="12" x2="12" y1="6" y2="2" />
        <line x1="12" x2="12" y1="22" y2="18" />
        @break
    @case('calendar')
        <rect width="18" height="18" x="3" y="4" rx="2" ry="2" />
        <line x1="16" x2="16" y1="2" y2="6" />
        <line x1="8" x2="8" y1="2" y2="6" />
        <line x1="3" x2="21" y1="10" y2="10" />
        @break
    @case('clock')
        <circle cx="12" cy="12" r="10" />
        <polyline points="12 6 12 12 16 14" />
        @break
    @case('hourglass')
        <path d="M5 22h14" /><path d="M5 2h14" />
        <path d="M17 22v-4.172a2 2 0 0 0-.586-1.414L12 12l-4.414 4.414A2 2 0 0 0 7 17.828V22" />
        <path d="M7 2v4.172a2 2 0 0 0 .586 1.414L12 12l4.414-4.414A2 2 0 0 0 17 6.172V2" />
        @break
    @case('timer')
        <line x1="10" x2="14" y1="2" y2="2" />
        <line x1="12" x2="15" y1="14" y2="11" />
        <circle cx="12" cy="14" r="8" />
        @break
    @case('eye')
        <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" />
        <circle cx="12" cy="12" r="3" />
        @break
    @case('eye-off')
        <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24" />
        <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68" />
        <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61" />
        <line x1="2" x2="22" y1="2" y2="22" />
        @break
    @case('heart')
        <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z" />
        @break
    @case('star')
        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" />
        @break
    @case('mouse-pointer-click')
        <path d="m9 9 5 12 1.8-5.2L21 14Z" />
        <path d="M7.2 2.2 8 5.1" /><path d="m5.1 8-2.9-.8" />
        <path d="M14 4.1 12 6" /><path d="m6 12-1.9 2" />
        @break
    @case('settings')
        <path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z" />
        <circle cx="12" cy="12" r="3" />
        @break
    @case('refresh-cw')
        <path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8" />
        <path d="M21 3v5h-5" />
        <path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16" />
        <path d="M8 16H3v5" />
        @break
    @case('rotate-ccw')
        <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8" />
        <path d="M3 3v5h5" />
        @break
    @case('save')
        <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z" />
        <polyline points="17 21 17 13 7 13 7 21" />
        <polyline points="7 3 7 8 15 8" />
        @break
    @case('printer')
        <polyline points="6 9 6 2 18 2 18 9" />
        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
        <rect width="12" height="8" x="6" y="14" />
        @break
    @case('link')
        <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71" />
        <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71" />
        @break
    @case('paperclip')
        <path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48" />
        @break
    @case('monitor')
        <rect width="20" height="14" x="2" y="3" rx="2" />
        <line x1="8" x2="16" y1="21" y2="21" />
        <line x1="12" x2="12" y1="17" y2="21" />
        @break
    @case('film')
        <rect width="18" height="18" x="3" y="3" rx="2" />
        <path d="M7 3v18" /><path d="M3 7.5h4" /><path d="M3 12h18" />
        <path d="M3 16.5h4" /><path d="M17 3v18" /><path d="M17 7.5h4" /><path d="M17 16.5h4" />
        @break
    @case('image')
        <rect width="18" height="18" x="3" y="3" rx="2" ry="2" />
        <circle cx="9" cy="9" r="2" />
        <path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21" />
        @break
    @case('ticket')
        <path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z" />
        <path d="M13 5v2" /><path d="M13 17v2" /><path d="M13 11v2" />
        @break
    @case('send')
        <path d="m22 2-7 20-4-9-9-4Z" />
        <path d="M22 2 11 13" />
        @break
    @case('cpu')
        <rect width="16" height="16" x="4" y="4" rx="2" />
        <rect width="6" height="6" x="9" y="9" rx="1" />
        <path d="M15 2v2" /><path d="M15 20v2" />
        <path d="M2 15h2" /><path d="M2 9h2" />
        <path d="M20 15h2" /><path d="M20 9h2" />
        <path d="M9 2v2" /><path d="M9 20v2" />
        @break
    @case('lightbulb')
        <path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5" />
        <path d="M9 18h6" /><path d="M10 22h4" />
        @break
    @case('flask-conical')
        <path d="M10 2v7.527a2 2 0 0 1-.211.896L4.72 20.55a1 1 0 0 0 .9 1.45h12.76a1 1 0 0 0 .9-1.45l-5.069-10.127A2 2 0 0 1 14 9.527V2" />
        <path d="M8.5 2h7" /><path d="M7 16h10" />
        @break
    @case('list')
        <line x1="8" x2="21" y1="6" y2="6" />
        <line x1="8" x2="21" y1="12" y2="12" />
        <line x1="8" x2="21" y1="18" y2="18" />
        <line x1="3" x2="3.01" y1="6" y2="6" />
        <line x1="3" x2="3.01" y1="12" y2="12" />
        <line x1="3" x2="3.01" y1="18" y2="18" />
        @break
    @case('menu')
        <line x1="4" x2="20" y1="12" y2="12" />
        <line x1="4" x2="20" y1="6" y2="6" />
        <line x1="4" x2="20" y1="18" y2="18" />
        @break
    @case('chevron-left')
        <path d="m15 18-6-6 6-6" />
        @break
    @case('chevron-right')
        <path d="m9 18 6-6-6-6" />
        @break
    @case('chevron-down')
        <path d="m6 9 6 6 6-6" />
        @break
    @case('arrow-right')
        <path d="M5 12h14" />
        <path d="m12 5 7 7-7 7" />
        @break
    @case('arrow-left')
        <path d="m12 19-7-7 7-7" />
        <path d="M19 12H5" />
        @break
    @case('play')
        <polygon points="5 3 19 12 5 21 5 3" />
        @break
    @case('pause')
        <rect width="4" height="16" x="6" y="4" />
        <rect width="4" height="16" x="14" y="4" />
        @break
    @case('layout-grid')
        <rect width="7" height="7" x="3" y="3" rx="1" />
        <rect width="7" height="7" x="14" y="3" rx="1" />
        <rect width="7" height="7" x="14" y="14" rx="1" />
        <rect width="7" height="7" x="3" y="14" rx="1" />
        @break
    @case('circle-dot')
        <circle cx="12" cy="12" r="10" />
        <circle cx="12" cy="12" r="1" />
        @break
    @case('square')
        <rect width="18" height="18" x="3" y="3" rx="2" />
        @break
    @case('moon')
        <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />
        @break
    @case('sun')
        <circle cx="12" cy="12" r="4" />
        <path d="M12 2v2" /><path d="M12 20v2" />
        <path d="m4.93 4.93 1.41 1.41" /><path d="m17.66 17.66 1.41 1.41" />
        <path d="M2 12h2" /><path d="M20 12h2" />
        <path d="m6.34 17.66-1.41 1.41" /><path d="m19.07 4.93-1.41 1.41" />
        @break
    @case('user')
        <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
        <circle cx="12" cy="7" r="4" />
        @break
    @case('users')
        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
        <circle cx="9" cy="7" r="4" />
        <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
        <path d="M16 3.13a4 4 0 0 1 0 7.75" />
        @break
    @case('user-check')
        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
        <circle cx="9" cy="7" r="4" />
        <polyline points="16 11 18 13 22 9" />
        @break
    @case('crown')
        <path d="m2 4 3 12h14l3-12-6 7-4-7-4 7-6-7zm3 16h14" />
        @break
    @case('handshake')
        <path d="m11 17 2 2a1 1 0 1 0 3-3" />
        <path d="m14 14 2.5 2.5a1 1 0 1 0 3-3l-3.88-3.88a3 3 0 0 0-4.24 0l-.88.88a1 1 0 1 1-3-3l2.81-2.81a5.79 5.79 0 0 1 7.06-.87l.47.28a2 2 0 0 0 1.42.25L21 4" />
        <path d="m21 3 1 11h-2" />
        <path d="M3 3 2 14l6.5 6.5a1 1 0 1 0 3-3" />
        <path d="M3 4h8" />
        @break
    @case('coffee')
        <path d="M17 8h1a4 4 0 1 1 0 8h-1" />
        <path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z" />
        <line x1="6" x2="6" y1="2" y2="4" />
        <line x1="10" x2="10" y1="2" y2="4" />
        <line x1="14" x2="14" y1="2" y2="4" />
        @break
    @case('utensils')
        <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2" />
        <path d="M7 2v20" />
        <path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7" />
        @break
    @case('plane')
        <path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z" />
        @break
    @case('heart-pulse')
        <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z" />
        <path d="M3.22 12H9.5l.5-1 2 4.5 2-7 1.5 3.5h5.27" />
        @break
    @case('sunrise')
        <path d="M12 2v8" /><path d="m4.93 10.93 1.41 1.41" />
        <path d="M2 18h2" /><path d="M20 18h2" />
        <path d="m19.07 10.93-1.41 1.41" /><path d="M22 22H2" />
        <path d="m8 6 4-4 4 4" /><path d="M16 18a4 4 0 0 0-8 0" />
        @break
    @case('footprints')
        <path d="M4 16v-2.38C4 11.5 2.97 10.5 3 8c.03-2.72 1.49-6 4.5-6C9.37 2 10 3.8 10 5.5c0 3.11-2 5.66-2 8.68V16a2 2 0 1 1-4 0Z" />
        <path d="M20 20v-2.38c0-2.12 1.03-3.12 1-5.62-.03-2.72-1.49-6-4.5-6C14.63 6 14 7.8 14 9.5c0 3.11 2 5.66 2 8.68V20a2 2 0 1 0 4 0Z" />
        @break
    @case('award')
        <circle cx="12" cy="8" r="6" />
        <path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11" />
        @break
    @case('database')
        <ellipse cx="12" cy="5" rx="9" ry="3" />
        <path d="M3 5v14a9 3 0 0 0 18 0V5" />
        <path d="M3 12a9 3 0 0 0 18 0" />
        @break
    @case('folder')
        <path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z" />
        @break
    @case('folder-open')
        <path d="m6 14 1.5-2.9A2 2 0 0 1 9.24 10H20a2 2 0 0 1 1.94 2.5l-1.54 6a2 2 0 0 1-1.95 1.5H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h3.9a2 2 0 0 1 1.69.9l.81 1.2a2 2 0 0 0 1.67.9H18a2 2 0 0 1 2 2v2" />
        @break
    @case('id-card')
        <rect width="20" height="14" x="2" y="5" rx="2" />
        <path d="M8 15h.01" /><path d="M16 10h2" /><path d="M16 14h2" />
        <circle cx="8" cy="11" r="2" />
        @break
    @case('copy')
        <rect width="14" height="14" x="8" y="8" rx="2" ry="2" />
        <path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2" />
        @break
    @case('info')
        <circle cx="12" cy="12" r="10" />
        <path d="M12 16v-4" />
        <path d="M12 8h.01" />
        @break
    @case('palette')
        <path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z" />
        <circle cx="7.5" cy="11.5" r="1" />
        <circle cx="10.5" cy="7.5" r="1" />
        <circle cx="14.5" cy="7.5" r="1" />
        <circle cx="16.5" cy="11.5" r="1" />
        @break
    @case('log-out')
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
        <polyline points="16 17 21 12 16 7" />
        <line x1="21" x2="9" y1="12" y2="12" />
        @break
    @case('external-link')
        <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6" />
        <polyline points="15 3 21 3 21 9" />
        <line x1="10" x2="21" y1="14" y2="3" />
        @break
    @case('filter')
        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3" />
        @break
    @case('sliders-horizontal')
        <line x1="21" x2="14" y1="4" y2="4" /><line x1="10" x2="3" y1="4" y2="4" />
        <line x1="21" x2="12" y1="12" y2="12" /><line x1="8" x2="3" y1="12" y2="12" />
        <line x1="21" x2="16" y1="20" y2="20" /><line x1="12" x2="3" y1="20" y2="20" />
        <line x1="14" x2="14" y1="2" y2="6" /><line x1="8" x2="8" y1="10" y2="14" /><line x1="16" x2="16" y1="18" y2="22" />
        @break
    @default
        <circle cx="12" cy="12" r="9" />
        <circle cx="12" cy="12" r="2" />
@endswitch
</svg>
