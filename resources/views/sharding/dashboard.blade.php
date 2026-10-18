<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Database Sharding Playground — Laravel & Docker</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-body: #0b0f19;
            --bg-card: #111827;
            --bg-card-hover: #162032;
            --bg-card-subtle: #1a2436;
            --border-color: #1f293d;
            --border-focus: #3b82f6;
            --text-primary: #f8fafc;
            --text-secondary: #94a3b8;
            --text-muted: #64748b;
            --accent-blue: #3b82f6;
            --accent-blue-glow: rgba(59, 130, 246, 0.2);
            --accent-purple: #8b5cf6;
            --accent-emerald: #10b981;
            --accent-emerald-glow: rgba(16, 185, 129, 0.2);
            --accent-amber: #f59e0b;
            --accent-rose: #ef4444;
            --accent-rose-glow: rgba(239, 68, 68, 0.2);
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-full: 9999px;
            --font-sans: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            --font-mono: 'JetBrains Mono', monospace;
            --shadow-card: 0 10px 25px -5px rgba(0, 0, 0, 0.4), 0 8px 10px -6px rgba(0, 0, 0, 0.4);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: var(--font-sans);
            background-color: var(--bg-body);
            color: var(--text-primary);
            line-height: 1.5;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
        }

        /* Top Navigation Header */
        header.topbar {
            background-color: rgba(17, 24, 39, 0.85);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border-color);
            position: sticky;
            top: 0;
            z-index: 50;
            padding: 0.85rem 1.75rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .brand-container {
            display: flex;
            align-items: center;
            gap: 0.85rem;
        }

        .brand-icon {
            width: 38px;
            height: 38px;
            border-radius: var(--radius-md);
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 0 15px var(--accent-blue-glow);
        }

        .brand-icon svg {
            width: 22px;
            height: 22px;
            fill: white;
        }

        .brand-title {
            font-size: 1.15rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            background: linear-gradient(90deg, #ffffff, #cbd5e1);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .brand-subtitle {
            font-size: 0.72rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.08em;
            font-weight: 600;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .cluster-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.35rem 0.85rem;
            border-radius: var(--radius-full);
            background-color: var(--bg-card-subtle);
            border: 1px solid var(--border-color);
            font-size: 0.8rem;
            color: var(--text-secondary);
        }

        .pulse-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: var(--accent-emerald);
            box-shadow: 0 0 8px var(--accent-emerald);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.5; transform: scale(0.85); }
        }

        .btn {
            font-family: var(--font-sans);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.55rem 1.15rem;
            border-radius: var(--radius-sm);
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            border: none;
            text-decoration: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: white;
            box-shadow: 0 4px 12px var(--accent-blue-glow);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            transform: translateY(-1px);
        }

        .btn-secondary {
            background-color: var(--bg-card-subtle);
            color: var(--text-secondary);
            border: 1px solid var(--border-color);
        }

        .btn-secondary:hover {
            background-color: var(--bg-card-hover);
            color: var(--text-primary);
            border-color: #334155;
        }

        .btn-danger {
            background-color: rgba(239, 68, 68, 0.15);
            color: var(--accent-rose);
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        .btn-danger:hover {
            background-color: var(--accent-rose);
            color: white;
        }

        .btn-sm {
            padding: 0.35rem 0.75rem;
            font-size: 0.775rem;
        }

        /* Main Container Layout */
        main.app-container {
            max-width: 1400px;
            width: 100%;
            margin: 0 auto;
            padding: 1.75rem;
            display: flex;
            flex-direction: column;
            gap: 2rem;
            flex: 1;
        }

        /* Overview Metric Cards Grid */
        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.25rem;
        }

        .metric-card {
            background-color: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            padding: 1.25rem 1.5rem;
            box-shadow: var(--shadow-card);
            position: relative;
            overflow: hidden;
            transition: transform 0.2s ease, border-color 0.2s ease;
        }

        .metric-card:hover {
            transform: translateY(-2px);
            border-color: #334155;
        }

        .metric-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--card-accent, #3b82f6);
        }

        .metric-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }

        .metric-title {
            font-size: 0.8rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 600;
        }

        .metric-icon-wrap {
            width: 32px;
            height: 32px;
            border-radius: var(--radius-sm);
            background-color: var(--bg-card-subtle);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--card-accent, #3b82f6);
        }

        .metric-value {
            font-size: 2rem;
            font-weight: 800;
            letter-spacing: -0.03em;
            color: var(--text-primary);
        }

        .metric-desc {
            font-size: 0.775rem;
            color: var(--text-secondary);
            margin-top: 0.25rem;
        }

        /* Shards Grid */
        .section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1rem;
        }

        .section-title {
            font-size: 1.25rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            display: flex;
            align-items: center;
            gap: 0.65rem;
        }

        .section-badge {
            font-size: 0.75rem;
            font-weight: 600;
            padding: 0.2rem 0.65rem;
            border-radius: var(--radius-full);
            background-color: var(--bg-card-subtle);
            color: var(--text-secondary);
            border: 1px solid var(--border-color);
        }

        .shards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.25rem;
        }

        .shard-card {
            background-color: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            padding: 1.35rem;
            box-shadow: var(--shadow-card);
            display: flex;
            flex-direction: column;
            gap: 1rem;
            position: relative;
            transition: all 0.25s ease;
        }

        .shard-card.active-target {
            border-color: #3b82f6;
            box-shadow: 0 0 20px var(--accent-blue-glow);
            transform: scale(1.02);
        }

        .shard-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-bottom: 0.85rem;
            border-bottom: 1px solid var(--border-color);
        }

        .shard-name-group {
            display: flex;
            align-items: center;
            gap: 0.65rem;
        }

        .shard-indicator {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background-color: var(--accent-emerald);
            box-shadow: 0 0 8px var(--accent-emerald);
        }

        .shard-card.unavailable .shard-indicator {
            background-color: var(--accent-rose);
            box-shadow: 0 0 8px var(--accent-rose);
        }

        .shard-title {
            font-size: 1.05rem;
            font-weight: 700;
        }

        .shard-formula {
            font-family: var(--font-mono);
            font-size: 0.72rem;
            padding: 0.2rem 0.5rem;
            border-radius: var(--radius-sm);
            background-color: var(--bg-card-subtle);
            color: var(--accent-blue);
            font-weight: 600;
        }

        .shard-status-badge {
            font-size: 0.7rem;
            font-weight: 700;
            padding: 0.2rem 0.65rem;
            border-radius: var(--radius-full);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .status-healthy {
            background-color: rgba(16, 185, 129, 0.15);
            color: #34d399;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        .status-down {
            background-color: rgba(239, 68, 68, 0.15);
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        .shard-details-list {
            display: flex;
            flex-direction: column;
            gap: 0.6rem;
            font-size: 0.825rem;
        }

        .shard-detail-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .shard-detail-label {
            color: var(--text-muted);
        }

        .shard-detail-value {
            font-family: var(--font-mono);
            font-weight: 500;
            color: var(--text-primary);
        }

        .shard-stats-strip {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.75rem 1rem;
            background-color: var(--bg-card-subtle);
            border-radius: var(--radius-sm);
            border: 1px solid var(--border-color);
        }

        .shard-stat-count {
            font-size: 1.35rem;
            font-weight: 800;
            color: var(--text-primary);
        }

        /* 2-Column Split: Add Customer Form & Live Calculator */
        .workspace-grid {
            display: grid;
            grid-template-columns: 1.15fr 0.85fr;
            gap: 1.5rem;
        }

        @media (max-width: 1024px) {
            .workspace-grid {
                grid-template-columns: 1fr;
            }
        }

        .panel-card {
            background-color: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            padding: 1.5rem;
            box-shadow: var(--shadow-card);
        }

        .form-group {
            margin-bottom: 1.15rem;
        }

        .form-label {
            display: block;
            font-size: 0.825rem;
            font-weight: 600;
            color: var(--text-secondary);
            margin-bottom: 0.4rem;
        }

        .form-control {
            width: 100%;
            padding: 0.65rem 0.95rem;
            background-color: var(--bg-card-subtle);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-sm);
            color: var(--text-primary);
            font-family: var(--font-sans);
            font-size: 0.875rem;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--border-focus);
            box-shadow: 0 0 0 3px var(--accent-blue-glow);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        /* Interactive Routing Visualizer Card */
        .visualizer-box {
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
            height: 100%;
            justify-content: space-between;
        }

        .calc-display {
            background-color: #070a12;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-sm);
            padding: 1.25rem;
            font-family: var(--font-mono);
            font-size: 0.85rem;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .calc-line {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .calc-highlight {
            color: #38bdf8;
            font-weight: 700;
        }

        .calc-shard-badge {
            padding: 0.25rem 0.75rem;
            border-radius: var(--radius-full);
            font-weight: 700;
            color: white;
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            display: inline-block;
        }

        .flow-diagram {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.5rem;
            margin-top: 0.5rem;
        }

        .flow-node {
            background-color: var(--bg-card-subtle);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-sm);
            padding: 0.75rem 0.5rem;
            text-align: center;
            font-size: 0.75rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .flow-node.highlighted {
            background-color: rgba(59, 130, 246, 0.2);
            border-color: #3b82f6;
            color: #60a5fa;
            transform: translateY(-3px);
            box-shadow: 0 4px 12px var(--accent-blue-glow);
        }

        /* Customer Table & Browser */
        .table-responsive {
            width: 100%;
            overflow-x: auto;
            border-radius: var(--radius-sm);
            border: 1px solid var(--border-color);
        }

        table.data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.85rem;
            text-align: left;
        }

        table.data-table th {
            background-color: var(--bg-card-subtle);
            padding: 0.85rem 1rem;
            font-weight: 600;
            color: var(--text-secondary);
            border-bottom: 1px solid var(--border-color);
            white-space: nowrap;
        }

        table.data-table td {
            padding: 0.85rem 1rem;
            border-bottom: 1px solid rgba(31, 41, 61, 0.6);
            color: var(--text-primary);
        }

        table.data-table tbody tr {
            transition: background-color 0.15s ease;
        }

        table.data-table tbody tr:hover {
            background-color: var(--bg-card-hover);
        }

        .badge-shard {
            font-family: var(--font-mono);
            font-size: 0.72rem;
            font-weight: 700;
            padding: 0.25rem 0.6rem;
            border-radius: var(--radius-full);
            display: inline-block;
        }

        .badge-shard-0 { background-color: rgba(59, 130, 246, 0.15); color: #60a5fa; border: 1px solid rgba(59, 130, 246, 0.3); }
        .badge-shard-1 { background-color: rgba(139, 92, 246, 0.15); color: #a78bfa; border: 1px solid rgba(139, 92, 246, 0.3); }
        .badge-shard-2 { background-color: rgba(245, 158, 11, 0.15); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.3); }
        .badge-shard-3 { background-color: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3); }

        .table-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1.25rem;
            flex-wrap: wrap;
        }

        .search-group {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex: 1;
            min-width: 250px;
        }

        .pagination-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 1.25rem;
            font-size: 0.825rem;
            color: var(--text-secondary);
        }

        .pagination-nav {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Query Playground Section */
        .experiment-grid {
            display: grid;
            grid-template-columns: 320px 1fr;
            gap: 1.5rem;
        }

        @media (max-width: 900px) {
            .experiment-grid {
                grid-template-columns: 1fr;
            }
        }

        .experiment-list {
            display: flex;
            flex-direction: column;
            gap: 0.6rem;
        }

        .experiment-item {
            background-color: var(--bg-card-subtle);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-sm);
            padding: 0.85rem 1rem;
            cursor: pointer;
            transition: all 0.2s ease;
            text-align: left;
        }

        .experiment-item:hover {
            background-color: var(--bg-card-hover);
            border-color: #334155;
        }

        .experiment-item.active {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.15), rgba(139, 92, 246, 0.15));
            border-color: var(--accent-blue);
            color: white;
            box-shadow: 0 2px 8px var(--accent-blue-glow);
        }

        .experiment-item-title {
            font-size: 0.875rem;
            font-weight: 700;
            margin-bottom: 0.2rem;
        }

        .experiment-item-desc {
            font-size: 0.75rem;
            color: var(--text-muted);
        }

        .experiment-console {
            background-color: #070a12;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
        }

        .console-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border-color);
            flex-wrap: wrap;
            gap: 0.75rem;
        }

        .metrics-pill-bar {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex-wrap: wrap;
        }

        .metric-pill {
            font-family: var(--font-mono);
            font-size: 0.75rem;
            padding: 0.3rem 0.65rem;
            border-radius: var(--radius-sm);
            background-color: var(--bg-card-subtle);
            border: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }

        .sql-snippet {
            font-family: var(--font-mono);
            font-size: 0.825rem;
            background-color: #0e1422;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-sm);
            padding: 0.85rem 1.15rem;
            color: #93c5fd;
            overflow-x: auto;
            white-space: pre-wrap;
        }

        .concept-note-box {
            background-color: rgba(59, 130, 246, 0.08);
            border-left: 3px solid var(--accent-blue);
            border-radius: 0 var(--radius-sm) var(--radius-sm) 0;
            padding: 1rem 1.25rem;
            font-size: 0.825rem;
            color: #cbd5e1;
            line-height: 1.6;
        }

        .concept-note-box strong {
            color: #60a5fa;
        }

        /* Failure Simulation Box */
        .simulation-card {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.05), rgba(245, 158, 11, 0.05));
            border: 1px solid rgba(239, 68, 68, 0.2);
            border-radius: var(--radius-md);
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .command-code-box {
            font-family: var(--font-mono);
            font-size: 0.85rem;
            background-color: #070a12;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-sm);
            padding: 0.75rem 1rem;
            color: #fca5a5;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        /* Modal Dialogs */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(0, 0, 0, 0.75);
            backdrop-filter: blur(4px);
            z-index: 100;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.2s ease;
        }

        .modal-overlay.open {
            opacity: 1;
            pointer-events: auto;
        }

        .modal-box {
            background-color: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            max-width: 500px;
            width: 100%;
            padding: 1.75rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.7);
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
            transform: scale(0.95);
            transition: transform 0.2s ease;
        }

        .modal-overlay.open .modal-box {
            transform: scale(1);
        }

        .modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .modal-title {
            font-size: 1.15rem;
            font-weight: 700;
        }

        .modal-footer {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.75rem;
            margin-top: 0.5rem;
        }

        .toast-container {
            position: fixed;
            bottom: 1.5rem;
            right: 1.5rem;
            z-index: 999;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .toast {
            background-color: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-sm);
            padding: 0.85rem 1.25rem;
            box-shadow: var(--shadow-card);
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            min-width: 280px;
            animation: slideIn 0.3s ease;
        }

        .toast-success { border-left: 4px solid var(--accent-emerald); }
        .toast-error { border-left: 4px solid var(--accent-rose); }

        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
    </style>
</head>
<body>

    <!-- Header Topbar -->
    <header class="topbar">
        <div class="brand-container">
            <div class="brand-icon">
                <svg viewBox="0 0 24 24">
                    <path d="M4 6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6zm0 9a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-3z"/>
                </svg>
            </div>
            <div>
                <h1 class="brand-title">MySQL Database Sharding Playground</h1>
                <div class="brand-subtitle">Horizontal Sharding with Laravel 13 & Docker</div>
            </div>
        </div>

        <div class="header-actions">
            <div class="cluster-pill">
                <span class="pulse-dot" id="cluster-indicator"></span>
                <span id="cluster-status-text">4 Shards Active (Docker)</span>
            </div>
            <button class="btn btn-secondary btn-sm" id="btn-refresh-stats" onclick="refreshDashboardStats()">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/></svg>
                Refresh Cluster
            </button>
        </div>
    </header>

    <!-- Main Container -->
    <main class="app-container">

        <!-- Section 1: Overview Metric Cards -->
        <section class="metrics-grid">
            <div class="metric-card" style="--card-accent: #3b82f6;">
                <div class="metric-header">
                    <span class="metric-title">Total Distributed Customers</span>
                    <div class="metric-icon-wrap">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    </div>
                </div>
                <div class="metric-value" id="stat-total-customers">{{ $overview['total_customers'] }}</div>
                <div class="metric-desc">Distributed across {{ count($shards) }} independent MySQL shards</div>
            </div>

            <div class="metric-card" style="--card-accent: #10b981;">
                <div class="metric-header">
                    <span class="metric-title">Healthy Shards</span>
                    <div class="metric-icon-wrap" style="color: #10b981;">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    </div>
                </div>
                <div class="metric-value" id="stat-healthy-shards">{{ $overview['healthy_shards'] }} / {{ $overview['shard_count'] }}</div>
                <div class="metric-desc">Available for read & write queries</div>
            </div>

            <div class="metric-card" style="--card-accent: #ef4444;">
                <div class="metric-header">
                    <span class="metric-title">Unavailable Shards</span>
                    <div class="metric-icon-wrap" style="color: #ef4444;">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                    </div>
                </div>
                <div class="metric-value" id="stat-unavailable-shards">{{ $overview['unavailable_shards'] }}</div>
                <div class="metric-desc">Fault-isolated offline instances</div>
            </div>

            <div class="metric-card" style="--card-accent: #8b5cf6;">
                <div class="metric-header">
                    <span class="metric-title">Routing Strategy</span>
                    <div class="metric-icon-wrap" style="color: #8b5cf6;">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="16 3 21 3 21 8"/><line x1="4" y1="20" x2="21" y2="3"/><polyline points="21 16 21 21 16 21"/><line x1="15" y1="15" x2="21" y2="21"/><line x1="4" y1="4" x2="9" y2="9"/></svg>
                    </div>
                </div>
                <div class="metric-value" style="font-size: 1.5rem; font-family: var(--font-mono);">id % 4</div>
                <div class="metric-desc">Deterministic Modulo Hash Routing</div>
            </div>
        </section>

        <!-- Section 2: Shard Status Cards -->
        <section>
            <div class="section-header">
                <h2 class="section-title">
                    <span>Database Shards Status</span>
                    <span class="section-badge">4 MySQL 8.4 Containers</span>
                </h2>
                <span style="font-size: 0.8rem; color: var(--text-muted);">Independent storage volumes & distinct host ports</span>
            </div>

            <div class="shards-grid" id="shards-grid-container">
                @foreach ($healthSummary as $sName => $s)
                    <div class="shard-card {{ $s['status'] === 'unavailable' ? 'unavailable' : '' }}" id="card-{{ $sName }}">
                        <div class="shard-card-header">
                            <div class="shard-name-group">
                                <span class="shard-indicator"></span>
                                <span class="shard-title">{{ strtoupper(str_replace('_', ' ', $sName)) }}</span>
                            </div>
                            <span class="shard-formula">id % 4 == {{ substr($sName, -1) }}</span>
                            <span class="shard-status-badge {{ $s['status'] === 'healthy' ? 'status-healthy' : 'status-down' }}">
                                {{ $s['status'] }}
                            </span>
                        </div>

                        <div class="shard-stats-strip">
                            <div>
                                <div style="font-size: 0.72rem; color: var(--text-muted); text-transform: uppercase;">Records Stored</div>
                                <div class="shard-stat-count" id="count-{{ $sName }}">{{ $s['customer_count'] ?? 'N/A' }}</div>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-size: 0.72rem; color: var(--text-muted); text-transform: uppercase;">Latency</div>
                                <div style="font-family: var(--font-mono); font-size: 0.95rem; font-weight: 700; color: #38bdf8;">
                                    {{ $s['latency_ms'] !== null ? $s['latency_ms'] . ' ms' : 'Timeout' }}
                                </div>
                            </div>
                        </div>

                        <div class="shard-details-list">
                            <div class="shard-detail-item">
                                <span class="shard-detail-label">Database Name:</span>
                                <span class="shard-detail-value">{{ $s['database'] ?? 'shard_' . substr($sName, -1) . '_db' }}</span>
                            </div>
                            <div class="shard-detail-item">
                                <span class="shard-detail-label">Host Port:</span>
                                <span class="shard-detail-value">{{ $s['port'] }} (Container: 3306)</span>
                            </div>
                            <div class="shard-detail-item">
                                <span class="shard-detail-label">Engine:</span>
                                <span class="shard-detail-value">MySQL {{ $s['mysql_version'] ?? '8.4' }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- Section 3 & 6: Add Customer Form & Live Routing Visualizer -->
        <section class="workspace-grid">
            <!-- Add Customer Form -->
            <div class="panel-card">
                <div class="section-header" style="margin-bottom: 1.25rem;">
                    <h2 class="section-title" style="font-size: 1.1rem;">
                        <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
                        <span>Add Customer & Route to Shard</span>
                    </h2>
                    <span class="section-badge">Modulo Calculation</span>
                </div>

                <form id="add-customer-form" onsubmit="handleCustomerSubmit(event)">
                    @csrf
                    <div class="form-group">
                        <label class="form-label" for="cust-name">Full Name *</label>
                        <input type="text" class="form-control" id="cust-name" name="name" placeholder="e.g. Tariq Al-Mansoor" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="cust-email">Email Address *</label>
                            <input type="email" class="form-control" id="cust-email" name="email" placeholder="e.g. tariq@example.com" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="cust-city">City</label>
                            <input type="text" class="form-control" id="cust-city" name="city" placeholder="e.g. Riyadh">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="cust-forced-id">Optional Forced ID <span style="font-weight: normal; color: var(--text-muted);">(Leave blank for automatic global allocation)</span></label>
                        <input type="number" class="form-control" id="cust-forced-id" name="forced_id" placeholder="e.g. 104" oninput="updateLiveVisualizer(this.value)">
                    </div>

                    <button type="submit" class="btn btn-primary" id="btn-save-customer" style="width: 100%;">
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                        Save Customer & Dispatch to Shard
                    </button>
                </form>
            </div>

            <!-- Live Routing Visualizer -->
            <div class="panel-card visualizer-box">
                <div>
                    <div class="section-header" style="margin-bottom: 0.85rem;">
                        <h2 class="section-title" style="font-size: 1.1rem;">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
                            <span>Live Routing Visualizer</span>
                        </h2>
                        <span class="section-badge" id="viz-status-badge">Ready</span>
                    </div>

                    <p style="font-size: 0.825rem; color: var(--text-secondary); margin-bottom: 1rem;">
                        How the application determines which independent MySQL database holds the record:
                    </p>

                    <div class="calc-display" id="calc-display-box">
                        <div class="calc-line">
                            <span style="color: var(--text-muted);">Customer ID:</span>
                            <span class="calc-highlight" id="viz-customer-id">Auto-Allocated (e.g. 100)</span>
                        </div>
                        <div class="calc-line">
                            <span style="color: var(--text-muted);">Modulo Formula:</span>
                            <span class="calc-highlight" id="viz-formula">customer_id % 4</span>
                        </div>
                        <div class="calc-line">
                            <span style="color: var(--text-muted);">Calculation:</span>
                            <span class="calc-highlight" id="viz-math">100 % 4 = 0</span>
                        </div>
                        <div class="calc-line" style="margin-top: 0.5rem; padding-top: 0.5rem; border-top: 1px dashed var(--border-color);">
                            <span style="font-weight: 600;">Destination Shard:</span>
                            <span class="calc-shard-badge" id="viz-destination">shard_0 (shard_0_db)</span>
                        </div>
                    </div>
                </div>

                <div>
                    <div style="font-size: 0.75rem; color: var(--text-muted); margin-bottom: 0.5rem; font-weight: 600; text-transform: uppercase;">
                        Cluster Shard Distribution Target:
                    </div>
                    <div class="flow-diagram">
                        <div class="flow-node highlighted" id="flow-node-0">
                            <div>Shard 0</div>
                            <div style="font-family: var(--font-mono); font-size: 0.7rem; color: var(--text-muted);">Rem: 0</div>
                        </div>
                        <div class="flow-node" id="flow-node-1">
                            <div>Shard 1</div>
                            <div style="font-family: var(--font-mono); font-size: 0.7rem; color: var(--text-muted);">Rem: 1</div>
                        </div>
                        <div class="flow-node" id="flow-node-2">
                            <div>Shard 2</div>
                            <div style="font-family: var(--font-mono); font-size: 0.7rem; color: var(--text-muted);">Rem: 2</div>
                        </div>
                        <div class="flow-node" id="flow-node-3">
                            <div>Shard 3</div>
                            <div style="font-family: var(--font-mono); font-size: 0.7rem; color: var(--text-muted);">Rem: 3</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Section 4: Browse Customers -->
        <section class="panel-card">
            <div class="section-header">
                <div>
                    <h2 class="section-title">
                        <span>Browse Customers Across Shards</span>
                    </h2>
                    <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.25rem;">
                        Inspect real records stored inside each individual MySQL container
                    </p>
                </div>

                <div style="display: flex; gap: 0.5rem;">
                    <button class="btn btn-secondary btn-sm" onclick="seedSampleData(20)">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
                        Quick Seed (+20 Customers)
                    </button>
                </div>
            </div>

            <!-- Toolbar Filters -->
            <div class="table-toolbar">
                <div class="search-group">
                    <input type="text" class="form-control" id="table-search-input" placeholder="Search by ID, name, email, city..." oninput="debounceCustomerSearch()">
                </div>

                <div style="display: flex; align-items: center; gap: 0.65rem;">
                    <label for="table-shard-filter" style="font-size: 0.825rem; color: var(--text-secondary); font-weight: 600;">Filter Shard:</label>
                    <select class="form-control" id="table-shard-filter" style="width: auto; padding: 0.5rem 1rem;" onchange="loadCustomersPage(1)">
                        <option value="all">All Shards (Scatter-Gather)</option>
                        <option value="shard_0">Shard 0 (shard_0_db)</option>
                        <option value="shard_1">Shard 1 (shard_1_db)</option>
                        <option value="shard_2">Shard 2 (shard_2_db)</option>
                        <option value="shard_3">Shard 3 (shard_3_db)</option>
                    </select>
                </div>
            </div>

            <!-- Customer Data Table -->
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th style="width: 90px;">ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>City</th>
                            <th>Stored On Shard</th>
                            <th>Created At</th>
                            <th style="text-align: right; width: 140px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="customers-table-body">
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                                Loading customers...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Bar -->
            <div class="pagination-container">
                <div id="pagination-info">Showing records...</div>
                <div class="pagination-nav">
                    <button class="btn btn-secondary btn-sm" id="btn-prev-page" onclick="changeCustomerPage(-1)">Previous</button>
                    <span id="pagination-current-page" style="font-family: var(--font-mono); font-weight: 600;">1 / 1</span>
                    <button class="btn btn-secondary btn-sm" id="btn-next-page" onclick="changeCustomerPage(1)">Next</button>
                </div>
            </div>
        </section>

        <!-- Section 5: Interactive Query Playground -->
        <section class="panel-card">
            <div class="section-header" style="margin-bottom: 1.25rem;">
                <div>
                    <h2 class="section-title">
                        <span>Interactive Query Playground</span>
                        <span class="section-badge">6 Educational Experiments</span>
                    </h2>
                    <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.25rem;">
                        Run real pre-configured query scenarios to experience how routing, latency, and DB load differ between single-shard and multi-shard lookups.
                    </p>
                </div>
            </div>

            <div class="experiment-grid">
                <!-- Experiment Selection Menu -->
                <div class="experiment-list">
                    <div class="experiment-item active" onclick="selectExperiment('find_by_id', this)">
                        <div class="experiment-item-title">1. Targeted Lookup by ID</div>
                        <div class="experiment-item-desc">Routes directly to 1 shard via ID % 4 (1 DB call)</div>
                    </div>

                    <div class="experiment-item" onclick="selectExperiment('list_on_shard', this)">
                        <div class="experiment-item-title">2. List Customers on One Shard</div>
                        <div class="experiment-item-desc">Queries an isolated database instance</div>
                    </div>

                    <div class="experiment-item" onclick="selectExperiment('count_all_shards', this)">
                        <div class="experiment-item-title">3. Count Across All Shards</div>
                        <div class="experiment-item-desc">Scatter-Gather aggregate query (4 DB calls)</div>
                    </div>

                    <div class="experiment-item" onclick="selectExperiment('scatter_gather_search', this)">
                        <div class="experiment-item-title">4. Scatter-Gather Search</div>
                        <div class="experiment-item-desc">Broad search across all nodes without a shard key</div>
                    </div>

                    <div class="experiment-item" onclick="selectExperiment('compare_lookup', this)">
                        <div class="experiment-item-title">5. Targeted vs Scatter-Gather</div>
                        <div class="experiment-item-desc">Side-by-side latency & DB calls comparison</div>
                    </div>

                    <div class="experiment-item" onclick="selectExperiment('aggregate_cities', this)">
                        <div class="experiment-item-title">6. Aggregation by City</div>
                        <div class="experiment-item-desc">Why cross-shard GROUP BY requires application merging</div>
                    </div>
                </div>

                <!-- Experiment Execution Console -->
                <div class="experiment-console">
                    <div class="console-header">
                        <div>
                            <div style="font-size: 1.05rem; font-weight: 700;" id="exp-console-title">Targeted Shard Lookup by ID</div>
                            <div style="font-size: 0.775rem; color: var(--text-muted);" id="exp-console-desc">
                                Knowing the shard key allows the application to contact only one server.
                            </div>
                        </div>

                        <!-- Param Controls for active experiment -->
                        <div id="exp-controls-container" style="display: flex; gap: 0.5rem; align-items: center;">
                            <input type="number" class="form-control" id="exp-input-id" value="100" style="width: 110px; padding: 0.45rem 0.65rem;" placeholder="ID">
                            <button class="btn btn-primary btn-sm" onclick="executeCurrentExperiment()">Run Query</button>
                        </div>
                    </div>

                    <!-- Metrics Pill Bar -->
                    <div class="metrics-pill-bar">
                        <div class="metric-pill">
                            <span style="color: var(--text-muted);">Database Calls:</span>
                            <span style="color: #60a5fa; font-weight: 700;" id="metric-db-calls">1</span>
                        </div>
                        <div class="metric-pill">
                            <span style="color: var(--text-muted);">Shards Queried:</span>
                            <span style="color: #a78bfa; font-weight: 700;" id="metric-shards-queried">shard_0</span>
                        </div>
                        <div class="metric-pill">
                            <span style="color: var(--text-muted);">Latency:</span>
                            <span style="color: #34d399; font-weight: 700;" id="metric-latency">0.00 ms</span>
                        </div>
                        <div class="metric-pill">
                            <span style="color: var(--text-muted);">Records Returned:</span>
                            <span style="color: #f59e0b; font-weight: 700;" id="metric-records-returned">0</span>
                        </div>
                    </div>

                    <!-- SQL Template Snippet -->
                    <div>
                        <div style="font-size: 0.72rem; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.35rem; font-weight: 600;">
                            Executed SQL Statement Template:
                        </div>
                        <div class="sql-snippet" id="sql-snippet-code">SELECT * FROM customers WHERE id = 100 LIMIT 1;</div>
                    </div>

                    <!-- Concept Note Callout -->
                    <div class="concept-note-box" id="concept-note-text">
                        <strong>Architectural Insight:</strong> Because the request includes the Shard Key (customer_id), the application routes directly to exactly 1 database shard. Other shards receive 0 queries, preserving their CPU and memory.
                    </div>

                    <!-- Results Output Table -->
                    <div>
                        <div style="font-size: 0.72rem; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.35rem; font-weight: 600;">
                            Query Output Data:
                        </div>
                        <div class="table-responsive" style="max-height: 240px;">
                            <table class="data-table" id="experiment-output-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>City</th>
                                        <th>Origin Shard</th>
                                    </tr>
                                </thead>
                                <tbody id="experiment-output-body">
                                    <tr>
                                        <td colspan="5" style="text-align: center; color: var(--text-muted); padding: 1.5rem;">
                                            Click "Run Query" to execute this experiment
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Section 7: Shard Failure Simulation Guide -->
        <section class="simulation-card">
            <div class="section-header" style="margin-bottom: 0.5rem;">
                <h2 class="section-title" style="color: #fca5a5;">
                    <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    <span>Hands-On Exercise: Simulating a Shard Failure</span>
                </h2>
                <span class="section-badge" style="background: rgba(239, 68, 68, 0.2); color: #fca5a5; border-color: rgba(239, 68, 68, 0.3);">Fault Isolation</span>
            </div>

            <p style="font-size: 0.85rem; color: var(--text-secondary); line-height: 1.6;">
                In a monolithic database, if the server crashes, <strong>100% of your application goes down</strong>. In a sharded system, if Shard 2 fails, <strong>75% of your customer records (Shards 0, 1, 3) remain fully readable and writable!</strong>
            </p>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1rem;">
                <div>
                    <div style="font-size: 0.775rem; font-weight: 700; color: #f87171; margin-bottom: 0.4rem;">
                        Step 1: Stop Shard 2 in Terminal
                    </div>
                    <div class="command-code-box">
                        <span>docker compose stop shard_2</span>
                    </div>
                    <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.35rem;">
                        Then click "Refresh Cluster" above. Shard 2 will turn RED (Unavailable). Notice that customers on Shards 0, 1, and 3 still load normally!
                    </div>
                </div>

                <div>
                    <div style="font-size: 0.775rem; font-weight: 700; color: #34d399; margin-bottom: 0.4rem;">
                        Step 2: Restart Shard 2
                    </div>
                    <div class="command-code-box" style="color: #86efac;">
                        <span>docker compose start shard_2</span>
                    </div>
                    <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.35rem;">
                        Shard 2 reconnects and all data is preserved because each container mounts its own independent Docker volume.
                    </div>
                </div>
            </div>
        </section>

    </main>

    <!-- Customer Details / Edit Modal -->
    <div class="modal-overlay" id="edit-modal">
        <div class="modal-box">
            <div class="modal-header">
                <h3 class="modal-title">Edit Customer</h3>
                <button class="btn btn-secondary btn-sm" onclick="closeEditModal()">✕</button>
            </div>
            <form id="edit-customer-form" onsubmit="handleCustomerUpdate(event)">
                <input type="hidden" id="edit-cust-id">
                <div class="form-group">
                    <label class="form-label">Customer ID (Immutable Shard Key)</label>
                    <input type="text" class="form-control" id="edit-cust-id-display" disabled style="background-color: #070a12; color: #38bdf8; font-family: var(--font-mono);">
                </div>
                <div class="form-group">
                    <label class="form-label" for="edit-cust-name">Full Name *</label>
                    <input type="text" class="form-control" id="edit-cust-name" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="edit-cust-email">Email Address *</label>
                    <input type="email" class="form-control" id="edit-cust-email" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="edit-cust-city">City</label>
                    <input type="text" class="form-control" id="edit-cust-city">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeEditModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Toast Container -->
    <div class="toast-container" id="toast-container"></div>

    <script>
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        let currentSearchTimeout = null;
        let currentPage = 1;
        let activeExperiment = 'find_by_id';

        // Initialize dashboard
        document.addEventListener('DOMContentLoaded', () => {
            loadCustomersPage(1);
            executeCurrentExperiment();
        });

        function showToast(message, type = 'success') {
            const container = document.getElementById('toast-container');
            const toast = document.createElement('div');
            toast.className = `toast toast-${type}`;
            toast.innerHTML = `
                <span>${type === 'success' ? '✓' : '⚠'}</span>
                <span>${message}</span>
            `;
            container.appendChild(toast);
            setTimeout(() => {
                toast.style.opacity = '0';
                setTimeout(() => toast.remove(), 300);
            }, 4000);
        }

        // Live calculation visualizer on customer form
        function updateLiveVisualizer(forcedId) {
            const id = parseInt(forcedId, 10);
            const idDisplay = document.getElementById('viz-customer-id');
            const mathDisplay = document.getElementById('viz-math');
            const destDisplay = document.getElementById('viz-destination');

            for (let i = 0; i < 4; i++) {
                document.getElementById(`flow-node-${i}`).classList.remove('highlighted');
            }

            if (isNaN(id) || id < 0) {
                idDisplay.textContent = 'Auto-Allocated (Global)';
                mathDisplay.textContent = 'Allocating next global sequence...';
                destDisplay.textContent = 'Next in cluster cycle';
                document.getElementById('flow-node-0').classList.add('highlighted');
                return;
            }

            const rem = id % 4;
            idDisplay.textContent = id;
            mathDisplay.textContent = `${id} % 4 = ${rem}`;
            destDisplay.textContent = `shard_${rem} (shard_${rem}_db)`;
            document.getElementById(`flow-node-${rem}`).classList.add('highlighted');
        }

        // Refresh stats API
        async function refreshDashboardStats() {
            const btn = document.getElementById('btn-refresh-stats');
            btn.classList.add('loading');

            try {
                const res = await fetch('/sharding/api/stats');
                const data = await res.json();

                document.getElementById('stat-total-customers').textContent = data.overview.total_customers;
                document.getElementById('stat-healthy-shards').textContent = `${data.overview.healthy_shards} / ${data.overview.shard_count}`;
                document.getElementById('stat-unavailable-shards').textContent = data.overview.unavailable_shards;

                // Update shard cards
                for (const [shardName, s] of Object.entries(data.shards)) {
                    const card = document.getElementById(`card-${shardName}`);
                    const countEl = document.getElementById(`count-${shardName}`);
                    if (countEl) countEl.textContent = s.customer_count !== null ? s.customer_count : 'N/A';

                    if (card) {
                        if (s.status === 'healthy') {
                            card.classList.remove('unavailable');
                            const badge = card.querySelector('.shard-status-badge');
                            if (badge) {
                                badge.className = 'shard-status-badge status-healthy';
                                badge.textContent = 'healthy';
                            }
                        } else {
                            card.classList.add('unavailable');
                            const badge = card.querySelector('.shard-status-badge');
                            if (badge) {
                                badge.className = 'shard-status-badge status-down';
                                badge.textContent = 'unavailable';
                            }
                        }
                    }
                }

                showToast('Cluster status refreshed from live databases');
            } catch (err) {
                showToast('Failed to refresh stats: ' + err.message, 'error');
            } finally {
                btn.classList.remove('loading');
            }
        }

        // Add Customer Form Submit
        async function handleCustomerSubmit(e) {
            e.preventDefault();
            const form = document.getElementById('add-customer-form');
            const submitBtn = document.getElementById('btn-save-customer');
            submitBtn.disabled = true;

            const formData = new FormData(form);
            const payload = {
                name: formData.get('name'),
                email: formData.get('email'),
                city: formData.get('city'),
                forced_id: formData.get('forced_id') ? parseInt(formData.get('forced_id'), 10) : null
            };

            try {
                const res = await fetch('/sharding/api/customers', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });

                const data = await res.json();

                if (!res.ok) {
                    throw new Error(data.message || 'Validation error');
                }

                showToast(`Customer #${data.customer.id} saved to ${data.shard}! (${data.routing.calculation})`);
                form.reset();
                updateLiveVisualizer('');

                // Highlight the target shard card briefly
                const targetCard = document.getElementById(`card-${data.shard}`);
                if (targetCard) {
                    targetCard.classList.add('active-target');
                    setTimeout(() => targetCard.classList.remove('active-target'), 2500);
                }

                // Refresh table and stats
                loadCustomersPage(1);
                refreshDashboardStats();
            } catch (err) {
                showToast(err.message, 'error');
            } finally {
                submitBtn.disabled = false;
            }
        }

        // Load Customers Page with filter and search
        async function loadCustomersPage(page = 1) {
            currentPage = page;
            const shard = document.getElementById('table-shard-filter').value;
            const search = document.getElementById('table-search-input').value;

            const tbody = document.getElementById('customers-table-body');
            tbody.innerHTML = '<tr><td colspan="7" style="text-align: center; padding: 2rem; color: var(--text-muted);">Loading customers...</td></tr>';

            try {
                const url = new URL('/sharding/api/customers', window.location.origin);
                url.searchParams.set('page', page);
                url.searchParams.set('shard', shard);
                if (search) url.searchParams.set('search', search);

                const res = await fetch(url.toString(), {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();

                if (!res.ok) throw new Error(data.error || 'Failed to load records');

                tbody.innerHTML = '';
                if (!data.data || data.data.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="7" style="text-align: center; padding: 2rem; color: var(--text-muted);">No customer records found on selected shard(s).</td></tr>';
                    document.getElementById('pagination-info').textContent = '0 records found';
                    document.getElementById('pagination-current-page').textContent = '1 / 1';
                    document.getElementById('btn-prev-page').disabled = true;
                    document.getElementById('btn-next-page').disabled = true;
                    return;
                }

                data.data.forEach(c => {
                    const tr = document.createElement('tr');
                    const shardIndex = c.shard ? c.shard.split('_')[1] : (c.id % 4);
                    const shardClass = `badge-shard-${shardIndex}`;

                    tr.innerHTML = `
                        <td style="font-family: var(--font-mono); font-weight: 700;">#${c.id}</td>
                        <td style="font-weight: 600;">${escapeHtml(c.name)}</td>
                        <td style="color: var(--text-secondary);">${escapeHtml(c.email)}</td>
                        <td>${c.city ? escapeHtml(c.city) : '<span style="color:var(--text-muted);">-</span>'}</td>
                        <td><span class="badge-shard ${shardClass}">${c.shard || ('shard_' + shardIndex)}</span></td>
                        <td style="color: var(--text-muted); font-size: 0.775rem;">${c.created_at ? new Date(c.created_at).toLocaleDateString() : '-'}</td>
                        <td style="text-align: right;">
                            <button class="btn btn-secondary btn-sm" onclick="openEditModal(${c.id}, '${escapeHtml(c.name)}', '${escapeHtml(c.email)}', '${c.city ? escapeHtml(c.city) : ''}')">Edit</button>
                            <button class="btn btn-danger btn-sm" onclick="deleteCustomer(${c.id})">Delete</button>
                        </td>
                    `;
                    tbody.appendChild(tr);
                });

                document.getElementById('pagination-info').textContent = `Showing ${data.data.length} of ${data.total} records`;
                document.getElementById('pagination-current-page').textContent = `${data.current_page} / ${data.last_page}`;
                document.getElementById('btn-prev-page').disabled = data.current_page <= 1;
                document.getElementById('btn-next-page').disabled = data.current_page >= data.last_page;
            } catch (err) {
                tbody.innerHTML = `<tr><td colspan="7" style="text-align: center; padding: 2rem; color: #f87171;">Error: ${err.message}</td></tr>`;
            }
        }

        function changeCustomerPage(delta) {
            loadCustomersPage(currentPage + delta);
        }

        function debounceCustomerSearch() {
            clearTimeout(currentSearchTimeout);
            currentSearchTimeout = setTimeout(() => {
                loadCustomersPage(1);
            }, 300);
        }

        // Edit Modal
        function openEditModal(id, name, email, city) {
            document.getElementById('edit-cust-id').value = id;
            document.getElementById('edit-cust-id-display').value = `#${id} (Routes to shard_${id % 4})`;
            document.getElementById('edit-cust-name').value = name;
            document.getElementById('edit-cust-email').value = email;
            document.getElementById('edit-cust-city').value = city;
            document.getElementById('edit-modal').classList.add('open');
        }

        function closeEditModal() {
            document.getElementById('edit-modal').classList.remove('open');
        }

        async function handleCustomerUpdate(e) {
            e.preventDefault();
            const id = document.getElementById('edit-cust-id').value;
            const name = document.getElementById('edit-cust-name').value;
            const email = document.getElementById('edit-cust-email').value;
            const city = document.getElementById('edit-cust-city').value;

            try {
                const res = await fetch(`/sharding/api/customers/${id}`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ name, email, city })
                });

                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Failed to update');

                showToast(`Customer #${id} updated on ${data.shard}`);
                closeEditModal();
                loadCustomersPage(currentPage);
            } catch (err) {
                showToast(err.message, 'error');
            }
        }

        async function deleteCustomer(id) {
            if (!confirm(`Are you sure you want to delete Customer #${id} from shard_${id % 4}?`)) return;

            try {
                const res = await fetch(`/sharding/api/customers/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json'
                    }
                });

                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Failed to delete');

                showToast(`Customer #${id} deleted from shard_${id % 4}`);
                loadCustomersPage(currentPage);
                refreshDashboardStats();
            } catch (err) {
                showToast(err.message, 'error');
            }
        }

        async function seedSampleData(count) {
            showToast(`Seeding ${count} records across shards...`);
            for (let i = 0; i < count; i++) {
                const firstNames = ['Omar', 'Fatima', 'Liam', 'Emma', 'Zaid', 'Nour', 'Sophia', 'Bilal'];
                const lastNames = ['Hassan', 'Khalil', 'Smith', 'Davis', 'Wilson', 'Farouk', 'Al-Mansoor'];
                const cities = ['Riyadh', 'Jeddah', 'Dubai', 'Cairo', 'London', 'New York'];

                const fn = firstNames[Math.floor(Math.random() * firstNames.length)];
                const ln = lastNames[Math.floor(Math.random() * lastNames.length)];
                const city = cities[Math.floor(Math.random() * cities.length)];
                const randNum = Math.floor(Math.random() * 9000) + 1000;

                await fetch('/sharding/api/customers', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        name: `${fn} ${ln}`,
                        email: `${fn.toLowerCase()}.${randNum}@example.com`,
                        city: city
                    })
                });
            }
            showToast(`Batch of ${count} customers seeded!`);
            loadCustomersPage(1);
            refreshDashboardStats();
        }

        // Experiment Console Management
        function selectExperiment(type, el) {
            activeExperiment = type;
            document.querySelectorAll('.experiment-item').forEach(i => i.classList.remove('active'));
            el.classList.add('active');

            const controls = document.getElementById('exp-controls-container');
            const title = document.getElementById('exp-console-title');
            const desc = document.getElementById('exp-console-desc');

            if (type === 'find_by_id') {
                title.textContent = '1. Targeted Lookup by ID';
                desc.textContent = 'Calculates the shard using ID % 4 and contacts ONLY that single shard.';
                controls.innerHTML = `
                    <input type="number" class="form-control" id="exp-input-id" value="100" style="width: 110px; padding: 0.45rem 0.65rem;" placeholder="ID">
                    <button class="btn btn-primary btn-sm" onclick="executeCurrentExperiment()">Run Query</button>
                `;
            } else if (type === 'list_on_shard') {
                title.textContent = '2. List Customers on One Shard';
                desc.textContent = 'Select a specific shard and query its independent database directly.';
                controls.innerHTML = `
                    <select class="form-control" id="exp-input-shard" style="width: 130px; padding: 0.45rem 0.65rem;">
                        <option value="shard_0">Shard 0</option>
                        <option value="shard_1">Shard 1</option>
                        <option value="shard_2">Shard 2</option>
                        <option value="shard_3">Shard 3</option>
                    </select>
                    <button class="btn btn-primary btn-sm" onclick="executeCurrentExperiment()">Run Query</button>
                `;
            } else if (type === 'count_all_shards') {
                title.textContent = '3. Count Customers Across All Shards';
                desc.textContent = 'Sends COUNT(*) to all 4 shards independently and sums the counts in Laravel.';
                controls.innerHTML = `
                    <button class="btn btn-primary btn-sm" onclick="executeCurrentExperiment()">Execute Cluster Count</button>
                `;
            } else if (type === 'scatter_gather_search') {
                title.textContent = '4. Scatter-Gather Search';
                desc.textContent = 'Searches without a Shard Key by broadcasting the query to all shards.';
                controls.innerHTML = `
                    <input type="text" class="form-control" id="exp-input-term" value="a" style="width: 140px; padding: 0.45rem 0.65rem;" placeholder="Search term">
                    <button class="btn btn-primary btn-sm" onclick="executeCurrentExperiment()">Scatter Search</button>
                `;
            } else if (type === 'compare_lookup') {
                title.textContent = '5. Targeted Lookup vs Scatter-Gather Comparison';
                desc.textContent = 'Side-by-side benchmark comparing database calls, network overhead, and latency.';
                controls.innerHTML = `
                    <input type="number" class="form-control" id="exp-input-id" value="100" style="width: 110px; padding: 0.45rem 0.65rem;" placeholder="ID">
                    <button class="btn btn-primary btn-sm" onclick="executeCurrentExperiment()">Compare Benchmarks</button>
                `;
            } else if (type === 'aggregate_cities') {
                title.textContent = '6. Aggregate Report: Customers by City';
                desc.textContent = 'Demonstrates why cross-shard GROUP BY requires application merging or an OLAP warehouse.';
                controls.innerHTML = `
                    <select class="form-control" id="exp-input-shard" style="width: 130px; padding: 0.45rem 0.65rem;">
                        <option value="all">All Shards</option>
                        <option value="shard_0">Shard 0</option>
                        <option value="shard_1">Shard 1</option>
                        <option value="shard_2">Shard 2</option>
                        <option value="shard_3">Shard 3</option>
                    </select>
                    <button class="btn btn-primary btn-sm" onclick="executeCurrentExperiment()">Run Aggregation</button>
                `;
            }

            executeCurrentExperiment();
        }

        async function executeCurrentExperiment() {
            const payload = { experiment: activeExperiment };

            if (activeExperiment === 'find_by_id' || activeExperiment === 'compare_lookup') {
                const idEl = document.getElementById('exp-input-id');
                payload.customer_id = idEl ? parseInt(idEl.value, 10) : 100;
            } else if (activeExperiment === 'list_on_shard' || activeExperiment === 'aggregate_cities') {
                const shardEl = document.getElementById('exp-input-shard');
                payload.shard = shardEl ? shardEl.value : 'shard_0';
            } else if (activeExperiment === 'scatter_gather_search') {
                const termEl = document.getElementById('exp-input-term');
                payload.term = termEl ? termEl.value : 'a';
            }

            try {
                const res = await fetch('/sharding/api/experiment', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });

                const data = await res.json();
                if (!res.ok) throw new Error(data.error || 'Failed to run experiment');

                // Update metric pills
                document.getElementById('metric-db-calls').textContent = data.db_calls_count;
                document.getElementById('metric-shards-queried').textContent = data.shards_queried.join(', ');
                document.getElementById('metric-latency').textContent = `${data.execution_time_ms} ms`;
                document.getElementById('metric-records-returned').textContent = data.records_count;

                // Update code snippet & concept note
                document.getElementById('sql-snippet-code').textContent = data.sql_template;
                document.getElementById('concept-note-text').innerHTML = `
                    <strong>Routing Explanation:</strong> ${data.routing_explanation}<br><br>
                    <strong>Architectural Note:</strong> ${data.concept_notes}
                `;

                // Render experiment results table
                const table = document.getElementById('experiment-output-table');
                const tbody = document.getElementById('experiment-output-body');
                tbody.innerHTML = '';

                if (activeExperiment === 'count_all_shards') {
                    table.querySelector('thead').innerHTML = '<tr><th>Shard</th><th>Database Name</th><th>Customer Count</th><th>Status</th></tr>';
                    data.results.forEach(r => {
                        const tr = document.createElement('tr');
                        tr.innerHTML = `
                            <td><span class="badge-shard badge-shard-${r.shard.split('_')[1]}">${r.shard}</span></td>
                            <td style="font-family: var(--font-mono);">${r.database}</td>
                            <td style="font-weight: 700;">${r.customer_count !== null ? r.customer_count : 'OFFLINE'}</td>
                            <td><span class="shard-status-badge ${r.status === 'healthy' ? 'status-healthy' : 'status-down'}">${r.status}</span></td>
                        `;
                        tbody.appendChild(tr);
                    });
                } else if (activeExperiment === 'aggregate_cities') {
                    table.querySelector('thead').innerHTML = '<tr><th>City Name</th><th>Total Customers</th></tr>';
                    data.results.forEach(r => {
                        const tr = document.createElement('tr');
                        tr.innerHTML = `
                            <td style="font-weight: 600;">${escapeHtml(r.city)}</td>
                            <td style="font-family: var(--font-mono); font-weight: 700; color: #38bdf8;">${r.customer_count}</td>
                        `;
                        tbody.appendChild(tr);
                    });
                } else if (activeExperiment === 'compare_lookup') {
                    table.querySelector('thead').innerHTML = '<tr><th>Lookup Strategy</th><th>Database Calls</th><th>Execution Latency</th><th>Record Found</th></tr>';
                    const comp = data.comparison;
                    tbody.innerHTML = `
                        <tr>
                            <td><strong style="color: #60a5fa;">Targeted Lookup (ID % 4)</strong></td>
                            <td style="font-family: var(--font-mono); font-weight: 700;">${comp.targeted.database_calls} call (${comp.targeted.shard_queried})</td>
                            <td style="font-family: var(--font-mono); color: #34d399; font-weight: 700;">${comp.targeted.latency_ms} ms</td>
                            <td>${comp.targeted.found ? '✓ Found' : 'Not Found'}</td>
                        </tr>
                        <tr>
                            <td><strong style="color: #f59e0b;">Scatter-Gather (All Nodes)</strong></td>
                            <td style="font-family: var(--font-mono); font-weight: 700;">${comp.scatter_gather.database_calls} calls (Broadcast)</td>
                            <td style="font-family: var(--font-mono); color: #f87171; font-weight: 700;">${comp.scatter_gather.latency_ms} ms</td>
                            <td>${comp.scatter_gather.found ? '✓ Found' : 'Not Found'}</td>
                        </tr>
                    `;
                } else {
                    table.querySelector('thead').innerHTML = '<tr><th>ID</th><th>Name</th><th>Email</th><th>City</th><th>Origin Shard</th></tr>';
                    if (!data.results || data.results.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="5" style="text-align: center; color: var(--text-muted); padding: 1.5rem;">No records matched this query.</td></tr>';
                    } else {
                        data.results.forEach(r => {
                            const tr = document.createElement('tr');
                            const shardIndex = r.shard ? r.shard.split('_')[1] : (r.id % 4);
                            tr.innerHTML = `
                                <td style="font-family: var(--font-mono); font-weight: 700;">#${r.id}</td>
                                <td>${escapeHtml(r.name)}</td>
                                <td style="color: var(--text-secondary);">${escapeHtml(r.email)}</td>
                                <td>${r.city ? escapeHtml(r.city) : '-'}</td>
                                <td><span class="badge-shard badge-shard-${shardIndex}">${r.shard || ('shard_' + shardIndex)}</span></td>
                            `;
                            tbody.appendChild(tr);
                        });
                    }
                }
            } catch (err) {
                showToast(err.message, 'error');
            }
        }

        function escapeHtml(str) {
            if (!str) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }
    </script>
</body>
</html>
