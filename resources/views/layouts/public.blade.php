<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', __('common.app_name'))</title>
    <style>
        :root {
            color-scheme: light;
            --bg: #f7f1e8;
            --paper: #fffdf9;
            --line: #ddd1c3;
            --text: #201912;
            --muted: #6f6255;
            --accent: #bb3e03;
            --accent-dark: #8d2d00;
            --accent-soft: #fde7dd;
            --success: #1f6f50;
            --success-soft: #e5f4ec;
            --warning: #8b5e00;
            --warning-soft: #fff1cb;
            --danger: #9d3105;
            --danger-soft: #fff1ec;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            color: var(--text);
            font-family: Georgia, "Times New Roman", serif;
            background:
                radial-gradient(circle at top left, #fff4d9 0, transparent 30%),
                radial-gradient(circle at top right, #ffe7d6 0, transparent 26%),
                linear-gradient(180deg, #f4ebde 0%, var(--bg) 42%, #fcfaf6 100%);
        }
        a { color: inherit; text-decoration: none; }
        .shell { max-width: 1120px; margin: 0 auto; padding: 28px 20px 48px; }
        .locale-bar {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin-bottom: 16px;
        }
        .locale-chip {
            display: inline-flex;
            align-items: center;
            padding: 8px 12px;
            border-radius: 999px;
            border: 1px solid var(--line);
            background: rgba(255, 253, 249, 0.9);
            color: var(--muted);
            font-size: 13px;
        }
        .locale-chip.active {
            background: var(--accent);
            border-color: var(--accent);
            color: white;
        }
        .hero {
            padding: 28px;
            border: 1px solid var(--line);
            border-radius: 28px;
            background: rgba(255, 253, 249, 0.9);
            box-shadow: 0 24px 60px rgba(32, 25, 18, 0.06);
            margin-bottom: 24px;
        }
        .eyebrow {
            text-transform: uppercase;
            letter-spacing: .12em;
            color: var(--accent);
            font-size: 12px;
        }
        h1, h2, h3, p { margin-top: 0; }
        h1 { font-size: clamp(34px, 6vw, 64px); line-height: 1; margin-bottom: 12px; }
        .lead { max-width: 760px; font-size: 20px; color: var(--muted); }
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 18px;
        }
        .grid.two-column {
            grid-template-columns: minmax(0, 1.2fr) minmax(280px, 0.8fr);
            align-items: start;
        }
        .grid.equal-columns {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            align-items: start;
        }
        .grid.qr-columns {
            grid-template-columns: minmax(0, 320px) minmax(0, 1fr);
            align-items: start;
        }
        .card, .panel {
            border: 1px solid var(--line);
            border-radius: 24px;
            background: var(--paper);
            padding: 22px;
            box-shadow: 0 16px 40px rgba(32, 25, 18, 0.05);
            min-width: 0;
        }
        .price {
            font-size: 28px;
            color: var(--accent);
            margin-bottom: 12px;
        }
        .meta {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 14px;
        }
        .pill {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 999px;
            background: var(--accent-soft);
            color: var(--accent-dark);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .08em;
        }
        .button {
            display: inline-block;
            padding: 12px 16px;
            border-radius: 999px;
            border: 1px solid var(--accent);
            background: var(--accent);
            color: white;
            cursor: pointer;
            font: inherit;
        }
        .button.secondary {
            background: white;
            color: var(--text);
            border-color: var(--line);
        }
        .button + .button {
            margin-left: 10px;
        }
        .field { margin-bottom: 16px; }
        label { display: block; font-weight: 700; margin-bottom: 6px; }
        input, textarea, select {
            width: 100%;
            padding: 12px 14px;
            border-radius: 16px;
            border: 1px solid var(--line);
            background: white;
            font: inherit;
        }
        textarea {
            max-width: 100%;
        }
        .slot-list {
            display: grid;
            gap: 12px;
            margin-bottom: 20px;
        }
        .slot-option {
            display: none;
            border: 1px solid var(--line);
            border-radius: 18px;
            padding: 14px 16px;
            background: #fff;
        }
        .slot-option.visible {
            display: block;
        }
        .slot-option input { width: auto; margin-right: 10px; }
        .row {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }
        .flash, .error-box {
            margin-bottom: 18px;
            padding: 14px 16px;
            border-radius: 16px;
        }
        .flash {
            background: #eaf8f0;
            color: var(--success);
            border: 1px solid #b8e0c9;
        }
        .error-box {
            background: var(--danger-soft);
            color: var(--danger);
            border: 1px solid #f0c7b5;
        }
        .summary {
            display: grid;
            gap: 10px;
            color: var(--muted);
            overflow-wrap: anywhere;
        }
        .muted {
            color: var(--muted);
        }
        .hint {
            margin-top: 8px;
            color: var(--muted);
            font-size: 14px;
        }
        .calendar-legend {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin: 12px 0 18px;
        }
        .legend-item {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--muted);
            font-size: 14px;
        }
        .legend-dot {
            width: 12px;
            height: 12px;
            border-radius: 999px;
            border: 1px solid rgba(32, 25, 18, 0.12);
        }
        .legend-dot.available { background: var(--success-soft); }
        .legend-dot.limited { background: var(--warning-soft); }
        .legend-dot.unavailable { background: var(--danger-soft); }
        .calendar {
            margin-bottom: 20px;
        }
        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, minmax(0, 1fr));
            gap: 10px;
        }
        .calendar-head {
            text-align: center;
            color: var(--muted);
            font-size: 12px;
            letter-spacing: .08em;
            text-transform: uppercase;
            padding-bottom: 4px;
        }
        .calendar-day {
            min-height: 112px;
            border-radius: 20px;
            border: 1px solid var(--line);
            padding: 12px;
            text-align: left;
            font: inherit;
            background: white;
            color: var(--text);
            transition: transform .14s ease, border-color .14s ease, box-shadow .14s ease;
        }
        .calendar-day strong,
        .calendar-day span {
            display: block;
        }
        .calendar-day .day-number {
            font-size: 24px;
            margin-bottom: 6px;
        }
        .calendar-day .day-label {
            font-size: 13px;
            color: var(--muted);
            margin-bottom: 10px;
        }
        .calendar-day .day-meta {
            font-size: 13px;
            color: var(--muted);
        }
        .calendar-day.available {
            background: linear-gradient(180deg, #f9fffb 0%, var(--success-soft) 100%);
            border-color: #abd4bf;
            cursor: pointer;
        }
        .calendar-day.limited {
            background: linear-gradient(180deg, #fffef6 0%, var(--warning-soft) 100%);
            border-color: #e4cf92;
            cursor: pointer;
        }
        .calendar-day.unavailable {
            background: linear-gradient(180deg, #fff9f7 0%, var(--danger-soft) 100%);
            border-color: #efc4b4;
            color: var(--danger);
            cursor: not-allowed;
        }
        .calendar-day.selected {
            border-color: var(--accent);
            box-shadow: 0 0 0 2px rgba(187, 62, 3, 0.14);
            transform: translateY(-2px);
        }
        .calendar-day.available:hover,
        .calendar-day.limited:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(32, 25, 18, 0.08);
        }
        .calendar-day:disabled {
            opacity: 1;
        }
        .slot-list-empty {
            display: none;
            margin-bottom: 20px;
        }
        .slot-list-empty.visible {
            display: block;
        }
        @media (max-width: 1024px) {
            .grid.two-column,
            .grid.equal-columns,
            .grid.qr-columns {
                grid-template-columns: 1fr;
            }
        }
        @media (max-width: 900px) {
            .shell {
                padding: 20px 16px 36px;
            }
            .hero,
            .card,
            .panel {
                padding: 18px;
                border-radius: 22px;
            }
            .lead {
                font-size: 18px;
            }
            .locale-bar {
                justify-content: flex-start;
                flex-wrap: wrap;
            }
            .calendar-toolbar {
                align-items: flex-start;
                flex-direction: column;
            }
            .calendar-nav {
                width: 100%;
                justify-content: space-between;
            }
            .calendar-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }
        @media (max-width: 720px) {
            .shell {
                padding: 16px 12px 28px;
            }
            .hero,
            .card,
            .panel {
                padding: 16px;
                border-radius: 18px;
            }
            .meta {
                gap: 8px;
            }
            .button,
            .button.secondary {
                width: 100%;
                text-align: center;
            }
            .button + .button {
                margin-left: 0;
                margin-top: 10px;
            }
            .row {
                grid-template-columns: 1fr;
            }
            .calendar-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 8px;
            }
            .calendar-day {
                min-height: 88px;
                padding: 10px;
            }
            .calendar-day .day-number {
                font-size: 20px;
            }
            .calendar-day .day-label,
            .calendar-day .day-meta,
            .calendar-head,
            .legend-item,
            .hint {
                font-size: 12px;
            }
            .calendar-status-note {
                font-size: 13px;
            }
        }
        @media (max-width: 480px) {
            .calendar-grid {
                grid-template-columns: 1fr 1fr;
            }
            .calendar-day {
                min-height: 82px;
            }
            h1 {
                line-height: 1.05;
            }
        }
    </style>
</head>
<body>
    <div class="shell">
        <div class="locale-bar">
            <span class="locale-chip">{{ __('common.language') }}</span>
            @foreach(config('app.available_locales', []) as $locale => $label)
                <a class="locale-chip {{ app()->getLocale() === $locale ? 'active' : '' }}" href="{{ route('locale.switch', $locale) }}">{{ $label }}</a>
            @endforeach
        </div>
        @yield('content')
    </div>
</body>
</html>
