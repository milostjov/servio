<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', __('common.app_name'))</title>
    <style>
        :root {
            color-scheme: light;
            --bg: #f4f1ea;
            --panel: #fffdf8;
            --line: #d8ccb8;
            --text: #1f1a14;
            --muted: #726454;
            --accent: #0f766e;
            --accent-soft: #d9f3ee;
            --danger: #b42318;
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Georgia, "Times New Roman", serif;
            background: linear-gradient(180deg, #efe7d9 0%, var(--bg) 35%, #f8f5ef 100%);
            color: var(--text);
        }
        a { color: inherit; text-decoration: none; }
        .shell { max-width: 1200px; margin: 0 auto; padding: 24px; }
        .topbar {
            display: flex; align-items: flex-start; justify-content: space-between;
            gap: 20px; margin-bottom: 24px; padding: 18px 20px;
            border: 1px solid var(--line); border-radius: 18px; background: rgba(255,253,248,.92);
        }
        .brand { font-size: 24px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
        .brand-tools {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 8px;
        }
        .locale-chip {
            display: inline-flex;
            align-items: center;
            padding: 8px 12px;
            border-radius: 999px;
            border: 1px solid var(--line);
            background: white;
            color: var(--muted);
            font-size: 13px;
        }
        .locale-chip.active {
            background: var(--accent);
            border-color: var(--accent);
            color: white;
        }
        .nav {
            display: flex;
            align-items: flex-start;
            justify-content: flex-end;
            gap: 10px;
            flex-wrap: wrap;
        }
        .nav-link, .button, .nav-group-toggle {
            padding: 10px 14px; border-radius: 999px; border: 1px solid var(--line);
            background: white; color: var(--text); font: inherit;
        }
        .nav-link {
            display: inline-flex;
            align-items: center;
        }
        .nav-link.active {
            background: var(--accent); border-color: var(--accent); color: white;
        }
        .nav-group {
            position: relative;
            padding-bottom: 10px;
            margin-bottom: -10px;
        }
        .nav-group-toggle {
            cursor: default;
            user-select: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
        }
        .nav-group-toggle::after {
            content: '';
            width: 8px;
            height: 8px;
            border-right: 2px solid currentColor;
            border-bottom: 2px solid currentColor;
            transform: rotate(45deg) translateY(-1px);
            transform-origin: center;
            opacity: .72;
        }
        .nav-group.active .nav-group-toggle,
        .nav-group:hover .nav-group-toggle,
        .nav-group:focus-within .nav-group-toggle {
            background: var(--accent-soft);
            border-color: #9bcfc5;
        }
        .nav-group-panel {
            position: absolute;
            top: calc(100% - 1px);
            right: 0;
            min-width: 230px;
            display: none;
            padding: 10px;
            border-radius: 16px;
            border: 1px solid var(--line);
            background: rgba(255, 253, 248, 0.98);
            box-shadow: 0 16px 40px rgba(31, 26, 20, 0.08);
            z-index: 20;
        }
        .nav-group:hover .nav-group-panel,
        .nav-group:focus-within .nav-group-panel {
            display: block;
        }
        .nav-group-list {
            display: grid;
            gap: 6px;
        }
        .nav-group-list a {
            display: block;
            padding: 10px 12px;
            border-radius: 12px;
        }
        .nav-group-list a:hover {
            background: #f7f1e7;
        }
        .nav-group-list a.active {
            background: var(--accent);
            color: white;
        }
        .button { cursor: pointer; font: inherit; }
        .panel {
            border: 1px solid var(--line); border-radius: 20px; background: var(--panel);
            padding: 24px; box-shadow: 0 18px 48px rgba(31, 26, 20, 0.06);
        }
        .panel-header {
            display: flex; align-items: center; justify-content: space-between;
            gap: 16px; margin-bottom: 20px;
        }
        .stats {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 16px; margin-bottom: 24px;
        }
        .stat {
            padding: 18px; border-radius: 18px; border: 1px solid var(--line);
            background: linear-gradient(180deg, #fffdfa 0%, #f7f1e7 100%);
        }
        .stat small { color: var(--muted); display: block; margin-bottom: 8px; text-transform: uppercase; letter-spacing: .08em; }
        .stat strong { font-size: 30px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 14px 10px; border-bottom: 1px solid #e6ddcf; text-align: left; vertical-align: top; }
        th { font-size: 12px; color: var(--muted); text-transform: uppercase; letter-spacing: .08em; }
        .muted { color: var(--muted); }
        .badge {
            display: inline-block; padding: 4px 10px; border-radius: 999px;
            background: var(--accent-soft); color: var(--accent); font-size: 12px; text-transform: uppercase;
            letter-spacing: .06em;
        }
        .actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .stack { display: grid; gap: 16px; }
        .success {
            margin-bottom: 16px; padding: 12px 14px; border-radius: 14px;
            border: 1px solid #9ccbbd; background: #edf9f4; color: #14532d;
        }
        .auth {
            min-height: 100vh; display: grid; place-items: center; padding: 24px;
        }
        .auth-card {
            width: min(420px, 100%); padding: 28px; border: 1px solid var(--line);
            border-radius: 24px; background: rgba(255,253,248,.96);
            box-shadow: 0 20px 60px rgba(31, 26, 20, 0.08);
        }
        label { display: block; margin-bottom: 6px; font-weight: 700; }
        input {
            width: 100%; padding: 12px 14px; border-radius: 14px; border: 1px solid var(--line);
            background: white; font: inherit;
        }
        textarea, select {
            width: 100%; padding: 12px 14px; border-radius: 14px; border: 1px solid var(--line);
            background: white; font: inherit;
        }
        .field { margin-bottom: 16px; }
        .error { color: var(--danger); margin-bottom: 12px; }
        .hint { color: var(--muted); font-size: 14px; }
        .grid {
            display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px;
        }
        .inline-form { display: inline; }
        @media (max-width: 920px) {
            .topbar { flex-direction: column; }
            .nav { width: 100%; justify-content: flex-start; }
            .nav-group {
                width: 100%;
                padding-bottom: 0;
                margin-bottom: 0;
            }
            .nav-group-panel {
                position: static;
                margin-top: 8px;
                width: 100%;
                min-width: 0;
            }
            .nav-group:hover .nav-group-panel,
            .nav-group:focus-within .nav-group-panel {
                display: block;
            }
        }
        @media (max-width: 720px) {
            .grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
@yield('body')
</body>
</html>
