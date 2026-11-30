<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }} ERD</title>

    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%23315ea8'/%3E%3Ctext x='32' y='43' text-anchor='middle' font-family='Arial' font-size='34' font-weight='700' fill='white'%3EE%3C/text%3E%3C/svg%3E">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <style>
        :root {
            --bg: #080e1c;
            --panel: #0e1627;
            --panel-2: #111b2e;
            --panel-3: #182640;
            --text: #edf3fc;
            --muted: #71809c;
            --border: rgba(151,176,220,.13);
            --border-strong: rgba(116,153,216,.32);
            --accent: #315ea8;
            --accent-hover: #3b6fc0;
            --success: #55c98a;
            --danger: #e87575;
            --warning: #d8ae63;

            --relation-foreignKey: #38bdf8;
            --relation-belongsTo: #78a5f5;
            --relation-hasOne: #55c98a;
            --relation-hasMany: #a78bfa;
            --relation-belongsToMany: #f2b35d;
            --relation-hasOneThrough: #4dd0e1;
            --relation-hasManyThrough: #2dd4bf;
            --relation-morphOne: #f472b6;
            --relation-morphMany: #fb7185;
            --relation-morphTo: #fb923c;
            --relation-morphToMany: #e879f9;
            --relation-morphedByMany: #c084fc;
            --relation-unknown: #667995;
        }

        * { box-sizing: border-box; }

        html, body {
            width: 100%;
            height: 100%;
            margin: 0;
        }

        body {
            overflow: hidden;
            background: var(--bg);
            color: var(--text);
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }

        button, input { font: inherit; }
        button { border: 0; }

        .erd-app {
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            background: var(--bg);
        }

        .erd-header {
            height: 68px;
            min-height: 68px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding: 0 18px;
            background: rgba(14,22,39,.96);
            border-bottom: 1px solid var(--border);
            z-index: 100;
        }

        .erd-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .erd-logo {
            width: 38px;
            height: 38px;
            flex: 0 0 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            background: linear-gradient(145deg,#263b65,#172746);
            border: 1px solid rgba(117,157,231,.18);
            color: #9fc0ff;
            font-size: 17px;
            font-weight: 800;
        }

        .erd-brand-copy {
            display: flex;
            flex-direction: column;
            gap: 2px;
            min-width: 0;
        }

        .erd-brand-title {
            color: #edf3fc;
            font-size: 15px;
            font-weight: 750;
            line-height: 1.2;
            white-space: nowrap;
        }

        .erd-brand-subtitle {
            color: #687996;
            font-size: 10px;
            line-height: 1.2;
            white-space: nowrap;
        }

        .erd-navbar-filters {
            display: flex;
            align-items: center;
            gap: 4px;
            margin-left: 8px;
            padding: 3px;
            border: 1px solid rgba(151,176,220,.08);
            border-radius: 9px;
            background: rgba(255,255,255,.018);
        }

        .erd-navbar-filter {
            position: relative;
            height: 32px;
            min-width: 34px;
            padding: 0 9px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            border: 1px solid transparent;
            border-radius: 7px;
            background: transparent;
            color: #687995;
            cursor: pointer;
            font-size: 10px;
            font-weight: 650;
            transition: .16s ease;
        }

        .erd-navbar-filter i { font-size: 12px; }
        .erd-navbar-filter:hover { background: rgba(255,255,255,.045); color: #dce6f5; }
        .erd-navbar-filter.active {
            background: rgba(77,131,232,.14);
            border-color: rgba(77,131,232,.28);
            color: #9dbdff;
        }
        .erd-navbar-filter.active i { color: #78a5f5; }

        .erd-navbar-filter[data-tooltip]::after {
            content: attr(data-tooltip);
            position: absolute;
            left: 50%;
            top: calc(100% + 9px);
            transform: translateX(-50%) translateY(-3px);
            padding: 6px 8px;
            border: 1px solid rgba(151,176,220,.12);
            border-radius: 6px;
            background: #17233a;
            color: #dce6f5;
            box-shadow: 0 8px 25px rgba(0,0,0,.35);
            font-size: 9px;
            font-weight: 600;
            line-height: 1;
            white-space: nowrap;
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transition: .15s ease;
            z-index: 500;
        }

        .erd-navbar-filter:hover[data-tooltip]::after {
            opacity: 1;
            visibility: visible;
            transform: translateX(-50%) translateY(0);
        }

        .erd-toolbar {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
            min-width: 0;
        }

        .erd-search-wrap { position: relative; }

        .erd-search-icon {
            position: absolute;
            left: 11px;
            top: 50%;
            transform: translateY(-50%);
            color: #647593;
            font-size: 12px;
            pointer-events: none;
        }

        .erd-search {
            width: 210px;
            height: 36px;
            padding: 0 12px 0 32px;
            outline: none;
            border: 1px solid rgba(151,176,220,.11);
            border-radius: 8px;
            background: #0a1222;
            color: #edf3fc;
            font-size: 11px;
        }

        .erd-search::placeholder { color: #596a86; }
        .erd-search:focus { border-color: rgba(116,153,216,.42); background: #0c1527; }

        .erd-button {
            height: 36px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 0 13px;
            border: 1px solid rgba(151,176,220,.11);
            border-radius: 8px;
            background: #182640;
            color: #edf3fc;
            cursor: pointer;
            font-size: 11px;
            font-weight: 650;
            transition: .18s ease;
            white-space: nowrap;
        }

        .erd-button:hover { background: #1d2c48; border-color: var(--border-strong); }
        .erd-button:active { transform: translateY(1px); }
        .erd-button.primary { background: var(--accent); border-color: #6093ef; color: #fff; }
        .erd-button.primary:hover { background: var(--accent-hover); }
        .erd-button:disabled { opacity: .55; cursor: wait; }

        .erd-dropdown { position: relative; }
        .erd-dropdown-menu {
            position: absolute;
            right: 0;
            top: calc(100% + 6px);
            min-width: 168px;
            padding: 5px;
            border: 1px solid rgba(151,176,220,.16);
            border-radius: 9px;
            background: #111b2e;
            box-shadow: 0 16px 38px rgba(0,0,0,.45);
            display: none;
            z-index: 300;
        }
        .erd-dropdown.open .erd-dropdown-menu { display: block; }
        .erd-dropdown-item {
            width: 100%;
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 10px;
            border-radius: 6px;
            background: transparent;
            color: #cfe0fa;
            font-size: 11px;
            font-weight: 600;
            text-align: left;
            cursor: pointer;
        }
        .erd-dropdown-item:hover { background: rgba(77,131,232,.14); color: #fff; }

        .erd-main {
            position: relative;
            flex: 1;
            min-height: 0;
            overflow: hidden;
            background: radial-gradient(circle at 1px 1px, rgba(150,175,220,.075) 1px, transparent 1px);
            background-size: 24px 24px;
            cursor: grab;
        }
        .erd-main.is-panning { cursor: grabbing; }

        .erd-stage {
            position: absolute;
            left: 0;
            top: 0;
            width: 5000px;
            height: 5000px;
            transform-origin: 0 0;
        }

        .erd-relations {
            position: absolute;
            left: 0;
            top: 0;
            z-index: 3;
            pointer-events: none;
            overflow: visible;
        }

        .erd-workspace {
            position: absolute;
            left: 0;
            top: 0;
            width: 5000px;
            height: 5000px;
            z-index: 2;
        }

        .erd-table {
            position: absolute;
            width: 305px;
            overflow: visible;
            border: 1px solid rgba(151,176,220,.14);
            border-radius: 11px;
            background: rgba(14,22,39,.97);
            box-shadow: 0 18px 45px rgba(0,0,0,.28), 0 3px 10px rgba(0,0,0,.18);
            user-select: none;
            transition: border-color .15s ease, box-shadow .15s ease;
        }

        .erd-table:hover,
        .erd-table.is-relation-hover {
            border-color: rgba(116,153,216,.45);
            box-shadow: 0 22px 55px rgba(0,0,0,.38), 0 0 0 1px rgba(77,131,232,.18);
        }

        .erd-table.selected-history {
            border-color: rgba(120,165,245,.7);
            box-shadow: 0 22px 55px rgba(0,0,0,.35), 0 0 0 2px rgba(77,131,232,.18);
        }

        .erd-table.hidden { display: none; }

        .erd-table-header {
            min-height: 56px;
            padding: 11px 13px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: #182640;
            border-radius: 10px 10px 0 0;
            border-bottom: 1px solid rgba(151,176,220,.08);
            cursor: move;
        }

        .erd-table.simple .erd-table-header {
            border-radius: 10px;
            border-bottom: 0;
            min-height: 52px;
        }

        .erd-table-title-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .erd-table-name {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            color: #edf3fc;
            font-size: 13.5px;
            font-weight: 750;
        }

        .erd-table-header-actions {
            display: flex;
            align-items: center;
            gap: 5px;
            flex: 0 0 auto;
        }

        .erd-table-operation {
            padding: 3px 6px;
            border-radius: 4px;
            background: rgba(255,255,255,.06);
            color: #7f91ae;
            font-size: 8px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .3px;
        }

        .erd-table-inspect-btn {
            width: 22px;
            height: 22px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 5px;
            background: rgba(255,255,255,.05);
            color: #8498b8;
            cursor: pointer;
            font-size: 10px;
        }

        .erd-table-inspect-btn:hover {
            background: rgba(77,131,232,.2);
            color: #c2d7ff;
        }

        .erd-table-meta {
            margin-top: 4px;
            color: #667895;
            font-size: 9px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .erd-columns { padding: 3px 0; }

        .erd-column {
            position: relative;
            display: grid;
            grid-template-columns: minmax(0,1fr) auto;
            align-items: center;
            gap: 10px;
            padding: 7px 13px;
            border-bottom: 1px solid rgba(255,255,255,.045);
            font-size: 11px;
            transition: background .12s ease;
        }

        .erd-column:last-child { border-bottom: 0; }
        .erd-column.is-connected-col { background: rgba(77,131,232,.03); }
        .erd-column.is-relation-hover-col { background: rgba(77,131,232,.16) !important; }

        .erd-col-port {
            position: absolute;
            top: 50%;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            transform: translateY(-50%);
            background: var(--port-color, #78a5f5);
            border: 1.5px solid #080e1c;
            box-shadow: 0 0 8px var(--port-color, rgba(120,165,245,.65));
            opacity: 0;
            pointer-events: none;
            z-index: 4;
        }

        .erd-col-port.left { left: -4px; }
        .erd-col-port.right { right: -4px; }
        .erd-column.has-port-left .erd-col-port.left { opacity: 1; }
        .erd-column.has-port-right .erd-col-port.right { opacity: 1; }

        .erd-column-name {
            min-width: 0;
            color: #d9e2f2;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .erd-column-type {
            color: #7486a3;
            white-space: nowrap;
            font-size: 10px;
        }

        .erd-badges { white-space: nowrap; }

        .erd-badge {
            display: inline-block;
            margin-left: 4px;
            padding: 2px 4px;
            border-radius: 3px;
            background: rgba(255,255,255,.08);
            color: #9aaac2;
            font-size: 8px;
            font-weight: 750;
        }

        .erd-badge.primary { background: rgba(82,130,226,.16); color: #8db5ff; }
        .erd-badge.unique { background: rgba(85,201,138,.14); color: #7ee0a9; }
        .erd-badge.fk { background: rgba(56,189,248,.16); color: #7dd3fc; }

        .erd-table-footer {
            padding: 7px 13px;
            border-top: 1px solid rgba(255,255,255,.06);
            border-radius: 0 0 10px 10px;
            color: #596982;
            font-size: 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .erd-table.simple { width: 265px; }
        .erd-table.simple .erd-table-operation,
        .erd-table.simple .erd-table-meta,
        .erd-table.simple .erd-columns,
        .erd-table.simple .erd-table-footer { display: none; }

        .erd-relation-hit {
            fill: none;
            stroke: transparent;
            stroke-width: 14;
            pointer-events: stroke;
            cursor: pointer;
        }

        .erd-relation-line {
            fill: none;
            stroke: var(--relation-color, #667995);
            stroke-width: 1.85;
            opacity: .72;
            marker-end: url(#erd-arrow);
            vector-effect: non-scaling-stroke;
            pointer-events: none;
            transition: opacity .15s ease, stroke-width .15s ease;
        }

        .erd-relation-line.model-only {
            stroke-dasharray: 6 4;
        }

        .erd-relation-line.is-hovered {
            opacity: 1;
            stroke-width: 3;
        }

        .erd-flow-particle {
            fill: var(--relation-color, #78a5f5);
            opacity: .96;
            filter: url(#erd-particle-glow);
            pointer-events: none;
        }

        .erd-flow-particle-halo {
            fill: var(--relation-color, #78a5f5);
            opacity: .24;
            filter: url(#erd-particle-glow);
            pointer-events: none;
        }

        .erd-wire-tooltip {
            position: fixed;
            display: none;
            padding: 8px 11px;
            border: 1px solid rgba(151,176,220,.22);
            border-radius: 8px;
            background: rgba(11,18,33,.97);
            box-shadow: 0 16px 36px rgba(0,0,0,.45);
            backdrop-filter: blur(10px);
            color: #edf3fc;
            font-size: 11px;
            pointer-events: none;
            z-index: 400;
            max-width: 340px;
        }

        .erd-wire-tooltip.open { display: block; }
        .erd-wire-tooltip-cols { font-weight: 700; color: #fff; margin-bottom: 4px; }
        .erd-wire-tooltip-meta { font-size: 9.5px; color: #8da2c2; display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }

        .erd-table-history {
            position: fixed;
            left: 18px;
            top: 84px;
            width: 350px;
            max-height: calc(100vh - 155px);
            display: none;
            flex-direction: column;
            border: 1px solid rgba(151,176,220,.14);
            border-radius: 11px;
            background: rgba(14,22,39,.97);
            box-shadow: 0 18px 45px rgba(0,0,0,.35);
            backdrop-filter: blur(12px);
            z-index: 80;
            overflow: hidden;
        }

        .erd-table-history.open { display: flex; }

        .erd-history-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 13px;
            border-bottom: 1px solid rgba(151,176,220,.09);
            background: rgba(24,38,64,.8);
        }

        .erd-history-heading { min-width: 0; }
        .erd-history-title { color: #edf3fc; font-size: 13px; font-weight: 750; }
        .erd-history-subtitle { margin-top: 3px; color: #697b97; font-size: 9.5px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

        .erd-history-close {
            width: 28px;
            height: 28px;
            flex: 0 0 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            background: rgba(255,255,255,.04);
            color: #73849f;
            cursor: pointer;
        }
        .erd-history-close:hover { background: rgba(255,255,255,.08); color: #e3ebf8; }

        .erd-history-body {
            overflow-y: auto;
            padding: 10px;
            scrollbar-width: thin;
            scrollbar-color: #273754 transparent;
        }

        .erd-history-section {
            margin-bottom: 11px;
            border: 1px solid rgba(151,176,220,.08);
            border-radius: 8px;
            background: rgba(255,255,255,.018);
            overflow: hidden;
        }

        .erd-history-section:last-child { margin-bottom: 0; }

        .erd-history-section-title {
            display: flex;
            align-items: center;
            gap: 7px;
            padding: 9px 10px;
            border-bottom: 1px solid rgba(151,176,220,.07);
            color: #9cb1d2;
            font-size: 9px;
            font-weight: 750;
            text-transform: uppercase;
            letter-spacing: .45px;
        }

        .erd-history-section-title i { color: #7298db; font-size: 10px; }
        .erd-history-content { padding: 9px 10px; }
        .erd-history-item { padding: 7px 0; border-bottom: 1px solid rgba(255,255,255,.045); }
        .erd-history-item:first-child { padding-top: 0; }
        .erd-history-item:last-child { padding-bottom: 0; border-bottom: 0; }
        .erd-history-item-title { color: #dce6f5; font-size: 10.5px; font-weight: 650; line-height: 1.4; word-break: break-word; }
        .erd-history-item-meta { margin-top: 3px; color: #7183a0; font-size: 9px; line-height: 1.5; word-break: break-word; }
        .erd-history-empty { color: #61728d; font-size: 9.5px; line-height: 1.5; }

        .erd-history-relation { padding: 8px 0; border-bottom: 1px solid rgba(255,255,255,.045); }
        .erd-history-relation:first-child { padding-top: 0; }
        .erd-history-relation:last-child { padding-bottom: 0; border-bottom: 0; }
        .erd-history-relation-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .erd-history-relation-name { color: #dce6f5; font-size: 10.5px; font-weight: 700; }

        .erd-history-status {
            flex: 0 0 auto;
            padding: 3px 6px;
            border-radius: 4px;
            font-size: 7.5px;
            font-weight: 750;
            text-transform: uppercase;
        }
        .erd-history-status.matched { background: rgba(85,201,138,.12); color: #79dda5; }
        .erd-history-status.database_only { background: rgba(216,174,99,.12); color: #d9b875; }
        .erd-history-status.model_only { background: rgba(120,165,245,.12); color: #9dbdff; }
        .erd-history-status.ran { background: rgba(85,201,138,.12); color: #79dda5; }
        .erd-history-status.pending { background: rgba(216,174,99,.12); color: #d9b875; }
        .erd-history-status.unknown { background: rgba(255,255,255,.08); color: #8da2c2; }

        .erd-history-relation-path { margin-top: 5px; color: #9fb0cc; font-size: 9px; line-height: 1.5; word-break: break-word; }
        .erd-history-relation-source { margin-top: 5px; display: flex; flex-wrap: wrap; gap: 4px; }

        .erd-history-tag {
            padding: 3px 5px;
            border-radius: 4px;
            background: rgba(255,255,255,.05);
            color: #889bb8;
            font-size: 7.5px;
            font-weight: 650;
        }
        .erd-history-tag.source-model { color: #9dbdff; }
        .erd-history-tag.source-migration { color: #d9b875; }

        .erd-view-selector {
            position: fixed;
            left: 18px;
            top: 84px;
            width: 155px;
            padding: 10px;
            border: 1px solid rgba(151,176,220,.12);
            border-radius: 10px;
            background: rgba(14,22,39,.94);
            box-shadow: 0 14px 35px rgba(0,0,0,.25);
            backdrop-filter: blur(10px);
            z-index: 30;
        }

        .erd-table-history.open ~ .erd-view-selector { left: 382px; }

        .erd-selector-title {
            margin-bottom: 7px;
            color: #8192ad;
            font-size: 9px;
            font-weight: 750;
            text-transform: uppercase;
            letter-spacing: .6px;
        }

        .erd-view-options { display: flex; gap: 4px; }

        .erd-view-option {
            flex: 1;
            height: 29px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            border: 1px solid transparent;
            border-radius: 6px;
            background: transparent;
            color: #6e7f9b;
            cursor: pointer;
            font-size: 9.5px;
            font-weight: 650;
        }
        .erd-view-option:hover { background: rgba(255,255,255,.035); color: #dce6f5; }
        .erd-view-option.active { background: rgba(77,131,232,.12); border-color: rgba(77,131,232,.22); color: #a4c2ff; }
        .erd-view-radio { width: 7px; height: 7px; border-radius: 50%; border: 1px solid #5e7190; }
        .erd-view-option.active .erd-view-radio { border-color: #78a5f5; background: #78a5f5; box-shadow: 0 0 0 2px rgba(120,165,245,.12); }

        .erd-table-drawer-toggle {
            position: fixed;
            right: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 38px;
            height: 104px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(151,176,220,.14);
            border-right: 0;
            border-radius: 10px 0 0 10px;
            background: rgba(14,22,39,.96);
            color: #8da6ca;
            box-shadow: -10px 14px 34px rgba(0,0,0,.30);
            backdrop-filter: blur(12px);
            cursor: pointer;
            z-index: 90;
            transition: width .18s ease, background .18s ease, color .18s ease;
        }
        .erd-table-drawer-toggle:hover { width: 44px; background: #172640; color: #e1ebfb; }
        .erd-table-drawer-toggle-inner {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            writing-mode: vertical-rl;
            transform: rotate(180deg);
            font-size: 8px;
            font-weight: 750;
            letter-spacing: .6px;
            text-transform: uppercase;
        }

        .erd-table-drawer-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(3,7,15,.34);
            backdrop-filter: blur(1px);
            opacity: 0;
            pointer-events: none;
            z-index: 95;
            transition: opacity .2s ease;
        }
        .erd-table-drawer-backdrop.open { opacity: 1; pointer-events: auto; }

        .erd-table-selector {
            position: fixed;
            top: 82px;
            right: 13px;
            bottom: 48px;
            width: 282px;
            display: flex;
            flex-direction: column;
            border: 1px solid rgba(151,176,220,.12);
            border-radius: 10px;
            background: rgba(14,22,39,.97);
            box-shadow: 0 14px 35px rgba(0,0,0,.35);
            backdrop-filter: blur(10px);
            z-index: 100;
            transform: translateX(calc(100% + 28px));
            opacity: 0;
            pointer-events: none;
            transition: transform .24s cubic-bezier(.22,.61,.36,1), opacity .20s ease;
        }
        .erd-table-selector.open { transform: translateX(0); opacity: 1; pointer-events: auto; }

        .erd-table-selector-header { padding: 11px; border-bottom: 1px solid rgba(151,176,220,.08); }
        .erd-table-selector-title-row { display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; }
        .erd-table-selector-title-wrap { display: flex; align-items: center; gap: 7px; }
        .erd-table-selector-title-icon {
            width: 25px;
            height: 25px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            background: rgba(77,131,232,.12);
            color: #8fb5ff;
            font-size: 10px;
        }
        .erd-table-selector-title { color: #dce6f5; font-size: 11px; font-weight: 750; }
        .erd-table-selector-count { color: #647693; font-size: 9.5px; }

        .erd-table-drawer-close {
            width: 27px;
            height: 27px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            background: rgba(255,255,255,.035);
            color: #7386a4;
            cursor: pointer;
        }
        .erd-table-drawer-close:hover { background: rgba(255,255,255,.08); color: #edf3fc; }

        .erd-selector-search {
            width: 100%;
            height: 30px;
            padding: 0 9px;
            outline: none;
            border: 1px solid rgba(151,176,220,.1);
            border-radius: 6px;
            background: #0a1222;
            color: #eaf1fb;
            font-size: 10px;
        }
        .erd-selector-actions { display: flex; gap: 5px; margin-top: 7px; }
        .erd-selector-action {
            flex: 1;
            height: 26px;
            border: 1px solid rgba(151,176,220,.09);
            border-radius: 5px;
            background: rgba(255,255,255,.025);
            color: #7f91ad;
            cursor: pointer;
            font-size: 9px;
            font-weight: 650;
        }
        .erd-selector-action:hover { background: rgba(255,255,255,.055); color: #dce6f5; }

        .erd-table-list {
            overflow-y: auto;
            padding: 5px;
            scrollbar-width: thin;
            scrollbar-color: #273754 transparent;
        }

        .erd-table-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 7px;
            border-radius: 6px;
            color: #9baac0;
            cursor: pointer;
            font-size: 10px;
        }
        .erd-table-item:hover { background: rgba(255,255,255,.035); color: #e3ebf8; }
        .erd-table-item.filtered { display: none; }
        .erd-table-item input { width: 13px; height: 13px; margin: 0; accent-color: #5f8ee5; }
        .erd-table-item-dot { width: 5px; height: 5px; flex: 0 0 5px; border-radius: 50%; background: #596b88; }
        .erd-table-item-dot.relational { background: #78a5f5; box-shadow: 0 0 7px rgba(120,165,245,.50); }
        .erd-table-item-name { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .erd-table-item-history {
            width: 22px;
            height: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 5px;
            background: transparent;
            color: #586b87;
            cursor: pointer;
            opacity: 0;
        }
        .erd-table-item:hover .erd-table-item-history { opacity: 1; }
        .erd-table-item-history:hover { background: rgba(255,255,255,.06); color: #a9c4f7; }

        .erd-relation-legend {
            position: fixed;
            left: 16px;
            bottom: 74px;
            width: 265px;
            padding: 10px 11px;
            border: 1px solid rgba(151,176,220,.12);
            border-radius: 9px;
            background: rgba(9,15,28,.93);
            backdrop-filter: blur(10px);
            box-shadow: 0 12px 30px rgba(0,0,0,.28);
            z-index: 30;
        }

        .erd-relation-legend-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-bottom: 7px;
            border-bottom: 1px solid rgba(255,255,255,.06);
        }

        .erd-relation-legend-title {
            display: flex;
            align-items: center;
            gap: 6px;
            color: #a9b9d0;
            font-size: 8.5px;
            font-weight: 750;
            text-transform: uppercase;
            letter-spacing: .55px;
        }
        .erd-relation-legend-title i { color: #82a9e8; }
        .erd-relation-legend-count { color: #6a7d9c; font-size: 8px; }

        .erd-source-pills {
            display: flex;
            gap: 4px;
            padding-top: 7px;
            padding-bottom: 7px;
            border-bottom: 1px solid rgba(255,255,255,.05);
        }

        .erd-source-pill {
            flex: 1;
            height: 23px;
            border: 1px solid rgba(151,176,220,.1);
            border-radius: 5px;
            background: rgba(255,255,255,.02);
            color: #798ca9;
            font-size: 8.5px;
            font-weight: 650;
            cursor: pointer;
        }
        .erd-source-pill:hover { color: #dbe7fa; background: rgba(255,255,255,.05); }
        .erd-source-pill.active {
            background: rgba(77,131,232,.15);
            border-color: rgba(77,131,232,.32);
            color: #9ec0ff;
        }

        .erd-relation-legend-list {
            display: flex;
            flex-wrap: wrap;
            gap: 6px 10px;
            padding-top: 8px;
            max-height: 92px;
            overflow-y: auto;
        }

        .erd-relation-legend-item {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: #7587a2;
            font-size: 8px;
        }
        .erd-relation-legend-dot { width: 7px; height: 7px; flex: 0 0 7px; border-radius: 50%; box-shadow: 0 0 7px currentColor; }
        .erd-relation-legend-item strong { color: #b5c3d9; font-weight: 650; }
        .erd-legend-line-guide { display: flex; gap: 10px; padding-top: 7px; margin-top: 7px; border-top: 1px solid rgba(255,255,255,.05); font-size: 8px; color: #7183a0; }
        .erd-legend-line-sample { display: inline-flex; align-items: center; gap: 5px; }
        .erd-legend-line-sample span { display: inline-block; width: 16px; border-top: 2px solid #86a9e6; }
        .erd-legend-line-sample.dashed span { border-top-style: dashed; }

        .erd-bottom {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 32px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 18px;
            pointer-events: none;
            z-index: 20;
        }

        .erd-info {
            display: flex;
            align-items: center;
            gap: 7px;
            padding: 7px 10px;
            border: 1px solid rgba(151,176,220,.09);
            border-radius: 7px;
            background: rgba(11,18,33,.9);
            color: #7688a6;
            font-size: 9.5px;
            backdrop-filter: blur(8px);
        }

        .erd-info-dot { width: 6px; height: 6px; border-radius: 50%; background: #55c98a; box-shadow: 0 0 8px rgba(85,201,138,.45); }

        .erd-controls {
            display: flex;
            align-items: center;
            gap: 3px;
            padding: 4px;
            border: 1px solid rgba(151,176,220,.1);
            border-radius: 8px;
            background: rgba(11,18,33,.92);
            pointer-events: auto;
            backdrop-filter: blur(8px);
            margin-bottom: 10px;
        }

        .erd-control {
            width: 27px;
            height: 27px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 5px;
            background: transparent;
            color: #71829d;
            cursor: pointer;
            font-size: 11px;
        }
        .erd-control:hover { background: rgba(255,255,255,.05); color: #dce6f5; }
        .erd-zoom-value { min-width: 40px; text-align: center; color: #7a8ca8; font-size: 8.5px; font-weight: 650; }

        .erd-empty {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            text-align: center;
            color: #71809c;
        }
        .erd-empty-icon {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 13px;
            border: 1px solid rgba(116,153,216,.16);
            border-radius: 13px;
            background: #111d32;
            color: #8fb4ff;
            font-size: 19px;
            font-weight: 800;
        }
        .erd-empty-title { margin-bottom: 6px; color: #dce6f5; font-size: 15px; font-weight: 700; }
        .erd-empty-text { max-width: 360px; margin-bottom: 15px; color: #61728d; font-size: 11px; line-height: 1.6; }

        .erd-toast {
            position: fixed;
            right: 20px;
            bottom: 85px;
            z-index: 200;
            padding: 10px 14px;
            border: 1px solid rgba(255,255,255,.08);
            border-radius: 8px;
            background: #17233a;
            color: #dce6f5;
            box-shadow: 0 15px 35px rgba(0,0,0,.35);
            font-size: 10.5px;
            opacity: 0;
            transform: translateY(8px);
            pointer-events: none;
            transition: .2s ease;
        }
        .erd-toast.show { opacity: 1; transform: translateY(0); }

        .erd-footer {
            height: 32px;
            min-height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-top: 1px solid rgba(255,255,255,.06);
            background: #0d1425;
            color: #596982;
            font-size: 9.5px;
            z-index: 100;
        }
        .erd-footer strong { margin-left: 4px; color: #8192ad; font-weight: 600; }

        @media (max-width: 1050px) {
            .erd-brand-subtitle { display: none; }
            .erd-search { width: 160px; }
        }
        @media (max-width: 800px) {
            .erd-brand-copy { display: none; }
            .erd-navbar-filters { margin-left: 0; }
            .erd-search { width: 130px; }
            .erd-button-text { display: none; }
            .erd-table-history { left: 10px; width: min(320px, calc(100vw - 20px)); }
            .erd-relation-legend { left: 10px; bottom: 73px; width: 215px; }
        }
        @media (prefers-reduced-motion: reduce) {
            .erd-flow-particle, .erd-flow-particle-halo { display: none; }
        }
    </style>
</head>
<body>

<div class="erd-app">
    <header class="erd-header">
        <div class="erd-brand">
            <div class="erd-logo">E</div>
            <div class="erd-brand-copy">
                <div class="erd-brand-title">{{ config('app.name') }} ERD</div>
                <div class="erd-brand-subtitle">Column-level schema &amp; Eloquent visualizer</div>
            </div>

            <div class="erd-navbar-filters">
                <button type="button" class="erd-navbar-filter active" data-table-filter="all" data-tooltip="All tables" aria-label="Show all tables">
                    <i class="fa-solid fa-border-all"></i>
                </button>
                <button type="button" class="erd-navbar-filter" data-table-filter="relational" data-tooltip="Relational tables" aria-label="Show relational tables">
                    <i class="fa-solid fa-code-branch"></i>
                </button>
                <button type="button" class="erd-navbar-filter" data-table-filter="non-relational" data-tooltip="Non-relational tables" aria-label="Show non-relational tables">
                    <i class="fa-solid fa-layer-group"></i>
                </button>
            </div>
        </div>

        <div class="erd-toolbar">
            <div class="erd-search-wrap">
                <span class="erd-search-icon"><i class="fa-solid fa-magnifying-glass"></i></span>
                <input type="search" id="tableSearch" class="erd-search" placeholder="Search tables or columns..." autocomplete="off">
            </div>

            <button type="button" class="erd-button" id="resetLayoutButton" title="Reset auto-layout">
                <span class="erd-button-icon"><i class="fa-solid fa-diagram-project"></i></span>
                <span class="erd-button-text">Auto Layout</span>
            </button>

            <div class="erd-dropdown" id="exportDropdown">
                <button type="button" class="erd-button" id="exportToggle" title="Export diagram">
                    <span class="erd-button-icon"><i class="fa-solid fa-download"></i></span>
                    <span class="erd-button-text">Export</span>
                </button>
                <div class="erd-dropdown-menu">
                    <button type="button" class="erd-dropdown-item" id="exportSvgBtn">
                        <i class="fa-solid fa-vector-square"></i> Export SVG
                    </button>
                    <button type="button" class="erd-dropdown-item" id="exportJsonBtn">
                        <i class="fa-solid fa-file-code"></i> Export JSON
                    </button>
                </div>
            </div>

            <button type="button" class="erd-button primary" id="analyzeButton">
                <span class="erd-button-icon"><i class="fa-solid fa-wand-magic-sparkles"></i></span>
                <span class="erd-button-text">Analyze Schema</span>
            </button>

            <button type="button" class="erd-button" id="refreshButton" style="display:none;">
                <span class="erd-button-icon"><i class="fa-solid fa-arrows-rotate"></i></span>
                <span class="erd-button-text">Refresh</span>
            </button>
        </div>
    </header>

    <main class="erd-main" id="erdCanvas">
        <div class="erd-stage" id="erdStage">
            <svg class="erd-relations" id="erdRelations" width="5000" height="5000" viewBox="0 0 5000 5000" preserveAspectRatio="none">
                <defs>
                    <marker id="erd-arrow" markerWidth="8" markerHeight="8" refX="7" refY="4" orient="auto" markerUnits="strokeWidth">
                        <path d="M0,0 L8,4 L0,8 Z" fill="context-stroke"/>
                    </marker>
                    <filter id="erd-particle-glow" x="-100%" y="-100%" width="300%" height="300%">
                        <feGaussianBlur stdDeviation="2.5" result="blur"/>
                        <feMerge>
                            <feMergeNode in="blur"/>
                            <feMergeNode in="SourceGraphic"/>
                        </feMerge>
                    </filter>
                </defs>
                <g id="erdRelationLines"></g>
            </svg>
            <div class="erd-workspace" id="erdWorkspace"></div>
        </div>

        <div class="erd-table-history" id="erdTableHistory">
            <div class="erd-history-header">
                <div class="erd-history-heading">
                    <div class="erd-history-title" id="erdHistoryTitle">Table Inspector</div>
                    <div class="erd-history-subtitle" id="erdHistorySubtitle">Select a table to inspect its schema and history.</div>
                </div>
                <button type="button" class="erd-history-close" id="erdHistoryClose" title="Close inspector">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="erd-history-body" id="erdHistoryBody"></div>
        </div>

        <div class="erd-view-selector" id="erdViewSelector">
            <div class="erd-selector-title">View Mode</div>
            <div class="erd-view-options">
                <button type="button" class="erd-view-option" data-view-mode="simple">
                    <span class="erd-view-radio"></span>
                    <span>Simple</span>
                </button>
                <button type="button" class="erd-view-option active" data-view-mode="detailed">
                    <span class="erd-view-radio"></span>
                    <span>Detailed</span>
                </button>
            </div>
        </div>

        <aside class="erd-table-selector" id="erdTableSelector">
            <div class="erd-table-selector-header">
                <div class="erd-table-selector-title-row">
                    <div class="erd-table-selector-title-wrap">
                        <div class="erd-table-selector-title-icon"><i class="fa-solid fa-table-list"></i></div>
                        <div class="erd-table-selector-title">Tables</div>
                    </div>
                    <div class="erd-table-selector-count" id="tableSelectorCount">0 / 0</div>
                    <button type="button" class="erd-table-drawer-close" id="erdTableDrawerClose" title="Close tables" aria-label="Close tables">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
                <input type="search" class="erd-selector-search" id="tableSelectorSearch" placeholder="Find table..." autocomplete="off">
                <div class="erd-selector-actions">
                    <button type="button" class="erd-selector-action" id="selectAllTables">Select All</button>
                    <button type="button" class="erd-selector-action" id="clearAllTables">Clear</button>
                </div>
            </div>
            <div class="erd-table-list" id="erdTableList"></div>
        </aside>

        <button type="button" class="erd-table-drawer-toggle" id="erdTableDrawerToggle" aria-expanded="false" aria-label="Open tables" title="Tables">
            <span class="erd-table-drawer-toggle-inner">
                <i class="fa-solid fa-table-list"></i>
                <span>Tables</span>
            </span>
        </button>

        <div class="erd-table-drawer-backdrop" id="erdTableDrawerBackdrop"></div>

        <div class="erd-relation-legend" id="erdRelationLegend">
            <div class="erd-relation-legend-header">
                <div class="erd-relation-legend-title">
                    <i class="fa-solid fa-code-branch"></i>
                    Relations
                </div>
                <div class="erd-relation-legend-count" id="relationLegendCount">0</div>
            </div>
            <div class="erd-source-pills" id="relationSourcePills">
                <button type="button" class="erd-source-pill active" data-source-filter="all">All</button>
                <button type="button" class="erd-source-pill" data-source-filter="migration">FK</button>
                <button type="button" class="erd-source-pill" data-source-filter="model">Model</button>
                <button type="button" class="erd-source-pill" data-source-filter="matched">Matched</button>
            </div>
            <div class="erd-relation-legend-list" id="erdRelationLegendList"></div>
            <div class="erd-legend-line-guide">
                <span class="erd-legend-line-sample"><span></span> DB Foreign Key</span>
                <span class="erd-legend-line-sample dashed"><span></span> Model Only</span>
            </div>
        </div>

        <div class="erd-bottom">
            <div class="erd-info">
                <span class="erd-info-dot"></span>
                <span id="tableCount">0 tables</span>
                <span>·</span>
                <span id="modelCount">0 models</span>
                <span>·</span>
                <span id="relationCount">0 relations</span>
            </div>

            <div class="erd-controls">
                <button type="button" class="erd-control" id="zoomOut" title="Zoom out"><i class="fa-solid fa-minus"></i></button>
                <span class="erd-zoom-value" id="zoomValue">100%</span>
                <button type="button" class="erd-control" id="zoomIn" title="Zoom in"><i class="fa-solid fa-plus"></i></button>
                <button type="button" class="erd-control" id="resetView" title="Reset view"><i class="fa-solid fa-expand"></i></button>
            </div>
        </div>
    </main>

    <div class="erd-wire-tooltip" id="erdWireTooltip"></div>
    <div class="erd-toast" id="erdToast"></div>

    <footer class="erd-footer">
        Developed by <strong>Karthik Guggilapu</strong>
    </footer>
</div>

<script>
    window.ERD = {!! json_encode([
        'metadata' => $metadata ?? [],
        'migrations' => $migrations ?? [],
        'models' => $models ?? [],
        'relations' => $relations ?? [],
        'history' => $history ?? [],
        'layout' => $layout ?? [],
    ]) !!};

    const canvas = document.getElementById('erdCanvas');
    const stage = document.getElementById('erdStage');
    const workspace = document.getElementById('erdWorkspace');
    const relationLines = document.getElementById('erdRelationLines');
    const searchInput = document.getElementById('tableSearch');
    const analyzeButton = document.getElementById('analyzeButton');
    const refreshButton = document.getElementById('refreshButton');
    const resetLayoutButton = document.getElementById('resetLayoutButton');
    const exportDropdown = document.getElementById('exportDropdown');
    const exportToggle = document.getElementById('exportToggle');
    const exportSvgBtn = document.getElementById('exportSvgBtn');
    const exportJsonBtn = document.getElementById('exportJsonBtn');
    const tableCount = document.getElementById('tableCount');
    const modelCount = document.getElementById('modelCount');
    const relationCount = document.getElementById('relationCount');
    const zoomInButton = document.getElementById('zoomIn');
    const zoomOutButton = document.getElementById('zoomOut');
    const resetViewButton = document.getElementById('resetView');
    const zoomValue = document.getElementById('zoomValue');
    const toast = document.getElementById('erdToast');
    const wireTooltip = document.getElementById('erdWireTooltip');
    const tableSelector = document.getElementById('erdTableSelector');
    const tableList = document.getElementById('erdTableList');
    const tableSelectorSearch = document.getElementById('tableSelectorSearch');
    const tableSelectorCount = document.getElementById('tableSelectorCount');
    const selectAllTables = document.getElementById('selectAllTables');
    const clearAllTables = document.getElementById('clearAllTables');
    const drawerToggle = document.getElementById('erdTableDrawerToggle');
    const drawerClose = document.getElementById('erdTableDrawerClose');
    const drawerBackdrop = document.getElementById('erdTableDrawerBackdrop');
    const historyPanel = document.getElementById('erdTableHistory');
    const historyTitle = document.getElementById('erdHistoryTitle');
    const historySubtitle = document.getElementById('erdHistorySubtitle');
    const historyBody = document.getElementById('erdHistoryBody');
    const historyClose = document.getElementById('erdHistoryClose');
    const viewModeButtons = document.querySelectorAll('[data-view-mode]');
    const navbarFilterButtons = document.querySelectorAll('[data-table-filter]');
    const sourceFilterButtons = document.querySelectorAll('[data-source-filter]');

    const SVG_NS = 'http://www.w3.org/2000/svg';

    const ERD_RELATION_TYPES = {
        foreignKey: { label: 'foreignKey', color: '#38bdf8' },
        belongsTo: { label: 'belongsTo', color: '#78a5f5' },
        hasOne: { label: 'hasOne', color: '#55c98a' },
        hasMany: { label: 'hasMany', color: '#a78bfa' },
        belongsToMany: { label: 'belongsToMany', color: '#f2b35d' },
        hasOneThrough: { label: 'hasOneThrough', color: '#4dd0e1' },
        hasManyThrough: { label: 'hasManyThrough', color: '#2dd4bf' },
        morphOne: { label: 'morphOne', color: '#f472b6' },
        morphMany: { label: 'morphMany', color: '#fb7185' },
        morphTo: { label: 'morphTo', color: '#fb923c' },
        morphToMany: { label: 'morphToMany', color: '#e879f9' },
        morphedByMany: { label: 'morphedByMany', color: '#c084fc' },
        unknown: { label: 'relation', color: '#667995' }
    };

    let tableElements = [];
    let selectedTables = new Set();
    let selectedHistoryTable = null;
    let viewMode = 'detailed';
    let tableFilter = 'all';
    let relationSourceFilter = 'all';
    let zoom = 1;
    let panX = 0;
    let panY = 0;
    let isPanning = false;
    let panStartX = 0;
    let panStartY = 0;
    let initialPanX = 0;
    let initialPanY = 0;
    let layoutSaveTimer = null;

    function normalizeTableName(value) {
        return String(value ?? '').trim().toLowerCase();
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function getTables() {
        const migrations = window.ERD.migrations?.migrations ?? [];
        const tables = new Map();

        migrations.forEach(migration => {
            (migration.tables ?? []).forEach(table => {
                if (!table.name) return;

                const key = normalizeTableName(table.name);
                const op = table.operation ?? 'table';

                if (op === 'drop' || op === 'dropIfExists') {
                    tables.delete(key);
                    return;
                }

                if (op === 'rename' && table.to && tables.has(key)) {
                    const renamed = tables.get(key);
                    tables.delete(key);
                    renamed.name = table.to;
                    renamed.migration = migration.file ?? renamed.migration;
                    tables.set(normalizeTableName(table.to), renamed);
                    return;
                }

                if (!tables.has(key)) {
                    tables.set(key, {
                        name: table.name,
                        columns: [...(table.columns ?? [])],
                        indexes: [...(table.indexes ?? [])],
                        operation: op,
                        migration: migration.file ?? migration.id ?? null,
                    });
                    return;
                }

                const existing = tables.get(key);

                if (op === 'create') {
                    existing.columns = [...(table.columns ?? [])];
                    existing.indexes = [...(table.indexes ?? [])];
                } else {
                    const dropped = new Set((table.dropped_columns ?? []).map(normalizeTableName));
                    if (dropped.size) {
                        existing.columns = existing.columns.filter(c => !dropped.has(normalizeTableName(c.name)));
                    }

                    (table.renamed_columns ?? []).forEach(rc => {
                        const fromCol = normalizeTableName(rc.from);
                        const found = existing.columns.find(c => normalizeTableName(c.name) === fromCol);
                        if (found && rc.to) {
                            found.name = rc.to;
                        }
                    });

                    const existingNames = new Set(existing.columns.map(c => normalizeTableName(c.name)));
                    (table.columns ?? []).forEach(column => {
                        const colKey = normalizeTableName(column.name);
                        if (colKey && !existingNames.has(colKey)) {
                            existing.columns.push(column);
                            existingNames.add(colKey);
                        }
                    });

                    (table.indexes ?? []).forEach(idx => existing.indexes.push(idx));
                }

                existing.operation = op;
                existing.migration = migration.file ?? existing.migration;
            });
        });

        return [...tables.values()];
    }

    function getRelations() {
        return window.ERD.relations?.relations ?? [];
    }

    function getFilteredRelations() {
        return getRelations().filter(relation => {
            if (relationSourceFilter === 'matched') {
                return relation.status === 'matched';
            }
            if (relationSourceFilter === 'migration') {
                return Boolean(relation.database_constraint);
            }
            if (relationSourceFilter === 'model') {
                return Boolean(relation.eloquent_relation);
            }
            return true;
        });
    }

    function getHistory() {
        return window.ERD.history?.tables ?? [];
    }

    function resolveExistingRelationTable(value) {
        const name = normalizeTableName(value);
        if (!name) return '';

        const available = new Set(getTables().map(t => normalizeTableName(t.name)));
        if (available.has(name)) return name;

        if (name.endsWith('ies')) {
            const singular = name.slice(0, -3) + 'y';
            if (available.has(singular)) return singular;
        }
        if (name.endsWith('s') && !name.endsWith('ss')) {
            const singular = name.slice(0, -1);
            if (available.has(singular)) return singular;
        }
        const plural = name.endsWith('y') ? name.slice(0, -1) + 'ies' : name + 's';
        if (available.has(plural)) return plural;

        return name;
    }

    function getRelationEndpoint(relation, side) {
        if (side === 'from') {
            return resolveExistingRelationTable(relation.from_table ?? relation.from ?? relation.table);
        }
        return resolveExistingRelationTable(relation.to_table ?? relation.to ?? relation.referenced_table);
    }

    function getRelationColumnEndpoint(relation, side) {
        if (side === 'from') {
            return normalizeTableName(relation.from_column ?? relation.foreign_key ?? '');
        }
        return normalizeTableName(relation.to_column ?? relation.local_key ?? 'id');
    }

    function getRelationTypeInfo(relation) {
        const raw = relation?.type ?? (typeof relation?.eloquent_relation === 'string' ? relation.eloquent_relation : 'unknown');
        return ERD_RELATION_TYPES[String(raw).trim()] ?? ERD_RELATION_TYPES.unknown;
    }

    function getRelationshipTables() {
        const set = new Set();
        getRelations().forEach(relation => {
            const from = getRelationEndpoint(relation, 'from');
            const to = getRelationEndpoint(relation, 'to');
            if (from) set.add(from);
            if (to) set.add(to);
        });
        return set;
    }

    function matchesTableFilter(tableName) {
        const relTables = getRelationshipTables();
        const normalized = normalizeTableName(tableName);
        if (tableFilter === 'relational') return relTables.has(normalized);
        if (tableFilter === 'non-relational') return !relTables.has(normalized);
        return true;
    }

    function renderRelationLegend() {
        const list = document.getElementById('erdRelationLegendList');
        const count = document.getElementById('relationLegendCount');
        if (!list || !count) return;

        const types = new Map();
        const visibleRels = getFilteredRelations();
        visibleRels.forEach(relation => {
            const info = getRelationTypeInfo(relation);
            types.set(info.label, info);
        });

        count.textContent = `${visibleRels.length}`;
        list.innerHTML = [...types.values()]
            .sort((a, b) => a.label.localeCompare(b.label))
            .map(info => `
                <div class="erd-relation-legend-item" title="${escapeHtml(info.label)}">
                    <span class="erd-relation-legend-dot" style="background:${info.color};color:${info.color};"></span>
                    <strong>${escapeHtml(info.label)}</strong>
                </div>
            `).join('');
    }

    function renderTables() {
        workspace.innerHTML = '';
        tableElements = [];
        clearRelations();

        const tables = getTables();
        const relations = getRelations();
        const models = window.ERD.models?.models ?? [];

        tableCount.textContent = `${tables.length} table${tables.length === 1 ? '' : 's'}`;
        modelCount.textContent = `${models.length} model${models.length === 1 ? '' : 's'}`;
        relationCount.textContent = `${relations.length} relation${relations.length === 1 ? '' : 's'}`;

        if (!tables.length) {
            renderEmptyState();
            refreshButton.style.display = 'none';
            renderTableSelector();
            renderRelationLegend();
            closeHistory();
            return;
        }

        const currentNames = new Set(tables.map(t => normalizeTableName(t.name)));
        selectedTables = new Set([...selectedTables].filter(name => currentNames.has(name)));
        if (selectedTables.size === 0) {
            tables.forEach(t => selectedTables.add(normalizeTableName(t.name)));
        }

        const fkColumnsByTable = new Map();
        relations.forEach(rel => {
            if (!rel.database_constraint) return;
            const fromT = getRelationEndpoint(rel, 'from');
            const fromC = getRelationColumnEndpoint(rel, 'from');
            if (fromT && fromC) {
                if (!fkColumnsByTable.has(fromT)) fkColumnsByTable.set(fromT, new Set());
                fkColumnsByTable.get(fromT).add(fromC);
            }
        });

        tables.forEach(table => {
            const key = normalizeTableName(table.name);
            const element = createTable(table, fkColumnsByTable.get(key) ?? new Set());
            tableElements.push({ element, name: key, table });
        });

        renderTableSelector();
        renderRelationLegend();
        applyViewMode(false);
        layoutTables(false);
        applySearch();
        refreshButton.style.display = 'inline-flex';

        if (selectedHistoryTable) {
            if (currentNames.has(selectedHistoryTable)) {
                renderHistory(selectedHistoryTable);
            } else {
                closeHistory();
            }
        }

        centerCanvasOnTables();
    }

    function renderEmptyState() {
        workspace.innerHTML = `
            <div class="erd-empty">
                <div class="erd-empty-icon">E</div>
                <div class="erd-empty-title">No schema analyzed yet</div>
                <div class="erd-empty-text">Analyze your Laravel migrations and Eloquent models to generate the column-level schema visualization.</div>
                <button type="button" class="erd-button primary" onclick="analyzeSchema()">
                    <span class="erd-button-icon"><i class="fa-solid fa-wand-magic-sparkles"></i></span>
                    <span>Analyze Schema</span>
                </button>
            </div>
        `;
    }

    function createTable(table, fkColumns) {
        const element = document.createElement('div');
        element.className = 'erd-table';
        const tableKey = normalizeTableName(table.name);
        element.dataset.table = tableKey;

        const columnsHtml = (table.columns ?? []).map(column => {
            const colKey = normalizeTableName(column.name);
            const badges = [];
            if (column.primary) badges.push({ text: 'PK', className: 'primary' });
            if (fkColumns.has(colKey)) badges.push({ text: 'FK', className: 'fk' });
            if (column.unique) badges.push({ text: 'UQ', className: 'unique' });
            if (column.nullable) badges.push({ text: 'NULL', className: '' });

            return `
                <div class="erd-column" data-column="${escapeHtml(colKey)}">
                    <span class="erd-col-port left"></span>
                    <span class="erd-col-port right"></span>
                    <div class="erd-column-name">
                        ${escapeHtml(column.name ?? '')}
                        ${badges.length ? `<span class="erd-badges">${badges.map(b => `<span class="erd-badge ${b.className}">${b.text}</span>`).join('')}</span>` : ''}
                    </div>
                    <div class="erd-column-type">${escapeHtml(column.type ?? '')}</div>
                </div>
            `;
        }).join('');

        const colCount = (table.columns ?? []).length;

        element.innerHTML = `
            <div class="erd-table-header">
                <div class="erd-table-title-row">
                    <div class="erd-table-name">${escapeHtml(table.name)}</div>
                    <div class="erd-table-header-actions">
                        <span class="erd-table-operation">${escapeHtml(table.operation ?? 'table')}</span>
                        <button type="button" class="erd-table-inspect-btn" title="Inspect table &amp; history">
                            <i class="fa-solid fa-clock-rotate-left"></i>
                        </button>
                    </div>
                </div>
                <div class="erd-table-meta">${escapeHtml(table.migration ?? '')}</div>
            </div>
            <div class="erd-columns">
                ${columnsHtml || '<div class="erd-column"><div class="erd-column-name">No columns detected</div></div>'}
            </div>
            <div class="erd-table-footer">
                <span>${colCount} column${colCount === 1 ? '' : 's'}</span>
                <span>${(table.indexes ?? []).length} index${(table.indexes ?? []).length === 1 ? '' : 'es'}</span>
            </div>
        `;

        element.querySelector('.erd-table-inspect-btn')?.addEventListener('click', event => {
            event.stopPropagation();
            openHistory(tableKey);
        });

        element.addEventListener('dblclick', event => {
            event.stopPropagation();
            openHistory(tableKey);
        });

        makeDraggable(element);
        workspace.appendChild(element);

        return element;
    }

    function layoutTables(forceAuto = false) {
        const saved = (!forceAuto && window.ERD.layout?.tables) ? window.ERD.layout.tables : {};
        const visible = tableElements.filter(item => !item.element.classList.contains('hidden'));
        if (!visible.length) return;

        const unsaved = [];
        visible.forEach(item => {
            const coords = saved[item.name];
            if (coords && typeof coords.x === 'number' && typeof coords.y === 'number') {
                item.element.style.left = `${Math.round(coords.x)}px`;
                item.element.style.top = `${Math.round(coords.y)}px`;
            } else {
                unsaved.push(item);
            }
        });

        if (!unsaved.length) return;

        const visibleNames = new Set(unsaved.map(item => item.name));
        const graph = new Map();
        unsaved.forEach(item => graph.set(item.name, new Set()));

        getRelations().forEach(relation => {
            const from = getRelationEndpoint(relation, 'from');
            const to = getRelationEndpoint(relation, 'to');
            if (!from || !to || from === to) return;
            if (!visibleNames.has(from) || !visibleNames.has(to)) return;
            graph.get(from).add(to);
            graph.get(to).add(from);
        });

        const components = [];
        const visited = new Set();

        unsaved.forEach(item => {
            if (visited.has(item.name)) return;
            const component = [];
            const queue = [item.name];
            visited.add(item.name);

            while (queue.length) {
                const current = queue.shift();
                component.push(current);
                [...(graph.get(current) ?? [])].sort((a, b) => a.localeCompare(b)).forEach(neighbor => {
                    if (visited.has(neighbor)) return;
                    visited.add(neighbor);
                    queue.push(neighbor);
                });
            }
            components.push(component);
        });

        components.sort((a, b) => (b.length - a.length) || a[0].localeCompare(b[0]));

        const itemByName = new Map(unsaved.map(item => [item.name, item]));
        const padding = 120;
        const nodeGapX = 95;
        const componentGapX = 190;
        const componentGapY = 150;
        const maxLevelWidth = 1750;
        const maxCanvasX = 4650;

        let cursorX = padding;
        let cursorY = padding;
        let currentRowHeight = 0;

        components.forEach(component => {
            let root = component[0];
            component.forEach(name => {
                const d = graph.get(name)?.size ?? 0;
                const rd = graph.get(root)?.size ?? 0;
                if (d > rd || (d === rd && name.localeCompare(root) < 0)) root = name;
            });

            const levels = new Map();
            const depths = new Map([[root, 0]]);
            const queue = [root];

            while (queue.length) {
                const current = queue.shift();
                const depth = depths.get(current);
                if (!levels.has(depth)) levels.set(depth, []);
                levels.get(depth).push(current);

                [...(graph.get(current) ?? [])]
                    .filter(n => !depths.has(n))
                    .sort((a, b) => ((graph.get(b)?.size ?? 0) - (graph.get(a)?.size ?? 0)) || a.localeCompare(b))
                    .forEach(neighbor => {
                        depths.set(neighbor, depth + 1);
                        queue.push(neighbor);
                    });
            }

            let componentWidth = 0;
            let componentHeight = 0;
            const packedLevels = [];

            [...levels.entries()].sort((a, b) => a[0] - b[0]).forEach(([, names]) => {
                names.sort((a, b) => (a === root ? -1 : b === root ? 1 : a.localeCompare(b)));
                const rows = [];
                let row = [];
                let rowWidth = 0;

                names.forEach(name => {
                    const item = itemByName.get(name);
                    if (!item) return;
                    const w = item.element.offsetWidth || 305;
                    const needed = row.length ? rowWidth + nodeGapX + w : w;
                    if (row.length && needed > maxLevelWidth) {
                        rows.push({ items: row, width: rowWidth });
                        row = [];
                        rowWidth = 0;
                    }
                    row.push(item);
                    rowWidth += row.length === 1 ? w : nodeGapX + w;
                });

                if (row.length) rows.push({ items: row, width: rowWidth });

                let levelHeight = 0;
                rows.forEach(rowData => {
                    rowData.height = Math.max(...rowData.items.map(i => i.element.offsetHeight || 52));
                    levelHeight += rowData.height + 65;
                    componentWidth = Math.max(componentWidth, rowData.width);
                });

                componentHeight += levelHeight;
                packedLevels.push({ rows });
            });

            componentHeight = Math.max(52, componentHeight - 65);
            componentWidth = Math.max(305, componentWidth);

            if (cursorX !== padding && cursorX + componentWidth > maxCanvasX) {
                cursorX = padding;
                cursorY += currentRowHeight + componentGapY;
                currentRowHeight = 0;
            }

            let levelY = cursorY;
            packedLevels.forEach(level => {
                level.rows.forEach(rowData => {
                    let x = cursorX + (componentWidth - rowData.width) / 2;
                    rowData.items.forEach(item => {
                        item.element.style.left = `${Math.round(x)}px`;
                        item.element.style.top = `${Math.round(levelY)}px`;
                        x += (item.element.offsetWidth || 305) + nodeGapX;
                    });
                    levelY += rowData.height + 65;
                });
            });

            currentRowHeight = Math.max(currentRowHeight, componentHeight);
            cursorX += componentWidth + componentGapX;
        });
    }

    function applyViewMode(relayout = true) {
        viewModeButtons.forEach(button => {
            button.classList.toggle('active', button.dataset.viewMode === viewMode);
        });
        tableElements.forEach(item => {
            item.element.classList.toggle('simple', viewMode === 'simple');
        });
        if (relayout) layoutTables(false);
        drawRelations();
    }

    function renderTableSelector() {
        const tables = getTables();
        const relTables = getRelationshipTables();
        tableList.innerHTML = '';

        tables.forEach(table => {
            const name = normalizeTableName(table.name);
            const item = document.createElement('label');
            item.className = 'erd-table-item';
            item.dataset.name = name;

            const checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.checked = selectedTables.has(name);
            checkbox.addEventListener('change', () => {
                if (checkbox.checked) {
                    selectedTables.add(name);
                } else {
                    selectedTables.delete(name);
                    if (selectedHistoryTable === name) closeHistory();
                }
                updateTableSelectorCount();
                applySearch();
                layoutTables(false);
                drawRelations();
            });

            const dot = document.createElement('span');
            dot.className = 'erd-table-item-dot' + (relTables.has(name) ? ' relational' : '');

            const label = document.createElement('span');
            label.className = 'erd-table-item-name';
            label.textContent = table.name;

            const historyBtn = document.createElement('button');
            historyBtn.type = 'button';
            historyBtn.className = 'erd-table-item-history';
            historyBtn.title = 'Inspect table';
            historyBtn.innerHTML = '<i class="fa-solid fa-clock-rotate-left"></i>';
            historyBtn.addEventListener('click', event => {
                event.preventDefault();
                event.stopPropagation();
                openHistory(name);
            });

            item.appendChild(checkbox);
            item.appendChild(dot);
            item.appendChild(label);
            item.appendChild(historyBtn);
            tableList.appendChild(item);
        });

        updateTableSelectorCount();
        applyTableSelectorSearch();
    }

    function updateTableSelectorCount() {
        tableSelectorCount.textContent = `${selectedTables.size} / ${getTables().length}`;
    }

    function applyTableSelectorSearch() {
        const search = tableSelectorSearch.value.trim().toLowerCase();
        tableList.querySelectorAll('.erd-table-item').forEach(item => {
            item.classList.toggle('filtered', !!search && !item.dataset.name.includes(search));
        });
    }

    function selectAll() {
        getTables().forEach(t => selectedTables.add(normalizeTableName(t.name)));
        tableList.querySelectorAll('input[type="checkbox"]').forEach(cb => cb.checked = true);
        updateTableSelectorCount();
        applySearch();
        layoutTables(false);
        drawRelations();
    }

    function clearAll() {
        selectedTables.clear();
        tableList.querySelectorAll('input[type="checkbox"]').forEach(cb => cb.checked = false);
        updateTableSelectorCount();
        closeHistory();
        applySearch();
    }

    function applySearch() {
        const search = searchInput.value.trim().toLowerCase();
        tableElements.forEach(item => {
            const selected = selectedTables.has(item.name);
            const matchesName = !search || item.name.includes(search);
            const matchesCol = !search || (item.table.columns ?? []).some(c => normalizeTableName(c.name).includes(search));
            const matchesFilter = matchesTableFilter(item.name);
            item.element.classList.toggle('hidden', !(selected && (matchesName || matchesCol) && matchesFilter));
        });
        drawRelations();
    }

    function clearRelations() {
        relationLines.innerHTML = '';
        document.querySelectorAll('.erd-column').forEach(col => {
            col.classList.remove('has-port-left', 'has-port-right', 'is-connected-col', 'is-relation-hover-col');
        });
    }

    function getTableElement(tableName) {
        const normalized = normalizeTableName(tableName);
        return tableElements.find(t => t.name === normalized)?.element ?? null;
    }

    function getElementRect(element) {
        return {
            left: parseFloat(element.style.left) || 0,
            top: parseFloat(element.style.top) || 0,
            width: element.offsetWidth,
            height: element.offsetHeight,
        };
    }

    function findColumnElement(tableElement, columnName) {
        if (!tableElement || !columnName) return null;
        return tableElement.querySelector(`.erd-column[data-column="${CSS.escape(columnName)}"]`);
    }

    function chooseHorizontalSides(fromRect, toRect) {
        const fromCenter = fromRect.left + fromRect.width / 2;
        const toCenter = toRect.left + toRect.width / 2;
        const horizontalGap = Math.abs(toCenter - fromCenter) - (fromRect.width + toRect.width) / 2;

        if (horizontalGap > -30) {
            return fromCenter <= toCenter
                ? { fromSide: 'right', toSide: 'left' }
                : { fromSide: 'left', toSide: 'right' };
        }

        return fromCenter <= toCenter
            ? { fromSide: 'right', toSide: 'right' }
            : { fromSide: 'left', toSide: 'left' };
    }

    function computeAnchorPoint(tableElement, columnName, side, slotIndex, slotCount, color) {
        const rect = getElementRect(tableElement);
        const x = side === 'right' ? rect.left + rect.width : rect.left;

        if (viewMode === 'detailed') {
            const colEl = findColumnElement(tableElement, columnName);
            if (colEl) {
                colEl.classList.add('is-connected-col');
                colEl.classList.add(side === 'right' ? 'has-port-right' : 'has-port-left');
                colEl.style.setProperty('--port-color', color);

                const spread = slotCount > 1 ? (slotIndex - (slotCount - 1) / 2) * 5 : 0;
                const y = rect.top + colEl.offsetTop + colEl.offsetHeight / 2 + spread;
                return { x, y, side, colEl };
            }
        }

        const usableHeight = Math.max(24, rect.height - 16);
        const step = Math.min(12, usableHeight / Math.max(1, slotCount));
        const offset = (slotIndex - (slotCount - 1) / 2) * step;
        return { x, y: rect.top + rect.height / 2 + offset, side, colEl: null };
    }

    function createRelationPath(from, to, laneIndex, laneCount, isSelf) {
        const laneOffset = laneCount > 1 ? (laneIndex - (laneCount - 1) / 2) * 26 : 0;

        if (isSelf) {
            const loopOut = 78 + laneIndex * 28;
            const c1x = from.x + loopOut;
            const c2x = to.x + loopOut;
            return `M ${from.x} ${from.y} C ${c1x} ${from.y - 12}, ${c2x} ${to.y + 12}, ${to.x} ${to.y}`;
        }

        if (from.side === to.side) {
            const dir = from.side === 'right' ? 1 : -1;
            const reach = 75 + Math.abs(laneOffset) + laneIndex * 20;
            const c1x = from.x + dir * reach;
            const c2x = to.x + dir * reach;
            return `M ${from.x} ${from.y} C ${c1x} ${from.y}, ${c2x} ${to.y}, ${to.x} ${to.y}`;
        }

        const distanceX = Math.abs(to.x - from.x);
        const distanceY = Math.abs(to.y - from.y);
        const curve = Math.max(64, Math.min(220, Math.max(distanceX, distanceY) * 0.36));

        const c1x = from.side === 'right' ? from.x + curve : from.x - curve;
        const c2x = to.side === 'right' ? to.x + curve : to.x - curve;
        const c1y = from.y + laneOffset;
        const c2y = to.y + laneOffset;

        return `M ${from.x} ${from.y} C ${c1x} ${c1y}, ${c2x} ${c2y}, ${to.x} ${to.y}`;
    }

    function drawRelations() {
        clearRelations();

        const visibleRelations = [];
        getFilteredRelations().forEach((relation, index) => {
            const fromName = getRelationEndpoint(relation, 'from');
            const toName = getRelationEndpoint(relation, 'to');
            if (!fromName || !toName) return;
            if (!selectedTables.has(fromName) || !selectedTables.has(toName)) return;

            const fromElement = getTableElement(fromName);
            const toElement = getTableElement(toName);
            if (!fromElement || !toElement) return;
            if (fromElement.classList.contains('hidden') || toElement.classList.contains('hidden')) return;

            const fromCol = getRelationColumnEndpoint(relation, 'from');
            const toCol = getRelationColumnEndpoint(relation, 'to');
            const isSelf = fromName === toName;

            const sides = isSelf
                ? { fromSide: 'right', toSide: 'right' }
                : chooseHorizontalSides(getElementRect(fromElement), getElementRect(toElement));

            const pairKey = [fromName, toName].sort().join('||');
            visibleRelations.push({
                relation,
                index,
                fromName,
                toName,
                fromCol,
                toCol,
                fromElement,
                toElement,
                fromSide: sides.fromSide,
                toSide: sides.toSide,
                pairKey,
                isSelf,
            });
        });

        const pairGroups = new Map();
        const portBuckets = new Map();

        visibleRelations.forEach(item => {
            if (!pairGroups.has(item.pairKey)) pairGroups.set(item.pairKey, []);
            pairGroups.get(item.pairKey).push(item);

            const fromBucketKey = viewMode === 'detailed'
                ? `${item.fromName}|${item.fromSide}|${item.fromCol}`
                : `${item.fromName}|${item.fromSide}`;
            const toBucketKey = viewMode === 'detailed'
                ? `${item.toName}|${item.toSide}|${item.toCol}`
                : `${item.toName}|${item.toSide}`;

            if (!portBuckets.has(fromBucketKey)) portBuckets.set(fromBucketKey, []);
            portBuckets.get(fromBucketKey).push({ item, end: 'from' });

            if (!portBuckets.has(toBucketKey)) portBuckets.set(toBucketKey, []);
            portBuckets.get(toBucketKey).push({ item, end: 'to' });
        });

        visibleRelations.forEach(item => {
            const info = getRelationTypeInfo(item.relation);
            const pairList = pairGroups.get(item.pairKey);
            const laneIndex = pairList.indexOf(item);
            const laneCount = pairList.length;

            const fromBucketKey = viewMode === 'detailed'
                ? `${item.fromName}|${item.fromSide}|${item.fromCol}`
                : `${item.fromName}|${item.fromSide}`;
            const toBucketKey = viewMode === 'detailed'
                ? `${item.toName}|${item.toSide}|${item.toCol}`
                : `${item.toName}|${item.toSide}`;

            const fromBucket = portBuckets.get(fromBucketKey);
            const toBucket = portBuckets.get(toBucketKey);
            const fromSlot = fromBucket.findIndex(e => e.item === item && e.end === 'from');
            const toSlot = toBucket.findIndex(e => e.item === item && e.end === 'to');

            const fromPt = computeAnchorPoint(item.fromElement, item.fromCol, item.fromSide, fromSlot, fromBucket.length, info.color);
            const toPt = computeAnchorPoint(item.toElement, item.toCol, item.toSide, toSlot, toBucket.length, info.color);

            const pathData = createRelationPath(fromPt, toPt, laneIndex, laneCount, item.isSelf);
            const pathId = `erd-relation-${item.index}-${laneIndex}`;

            const path = document.createElementNS(SVG_NS, 'path');
            path.setAttribute('id', pathId);
            path.setAttribute('class', 'erd-relation-line' + (!item.relation.database_constraint ? ' model-only' : ''));
            path.setAttribute('d', pathData);
            path.setAttribute('data-from', item.fromName);
            path.setAttribute('data-to', item.toName);
            path.setAttribute('data-relation-type', info.label);
            path.style.setProperty('--relation-color', info.color);

            const hitPath = document.createElementNS(SVG_NS, 'path');
            hitPath.setAttribute('class', 'erd-relation-hit');
            hitPath.setAttribute('d', pathData);

            hitPath.addEventListener('mouseenter', event => {
                path.classList.add('is-hovered');
                item.fromElement.classList.add('is-relation-hover');
                item.toElement.classList.add('is-relation-hover');
                fromPt.colEl?.classList.add('is-relation-hover-col');
                toPt.colEl?.classList.add('is-relation-hover-col');
                showWireTooltip(event, item, info);
            });

            hitPath.addEventListener('mousemove', positionWireTooltip);

            hitPath.addEventListener('mouseleave', () => {
                path.classList.remove('is-hovered');
                item.fromElement.classList.remove('is-relation-hover');
                item.toElement.classList.remove('is-relation-hover');
                fromPt.colEl?.classList.remove('is-relation-hover-col');
                toPt.colEl?.classList.remove('is-relation-hover-col');
                hideWireTooltip();
            });

            hitPath.addEventListener('click', event => {
                event.stopPropagation();
                openHistory(item.fromName);
            });

            relationLines.appendChild(path);
            relationLines.appendChild(hitPath);
            createFlowParticles(path, item.index, info.color);
        });
    }

    function showWireTooltip(event, item, info) {
        const rel = item.relation;
        const statusLabel = rel.status === 'matched'
            ? 'Matched (DB FK + Eloquent)'
            : (rel.database_constraint ? 'DB Foreign Key' : 'Eloquent Model');

        const methodBadge = rel.relation ? `· ${rel.relation}()` : '';
        const deleteBadge = rel.on_delete ? `· onDelete: ${rel.on_delete}` : '';
        const pivotBadge = rel.pivot_table ? `· pivot: ${rel.pivot_table}` : '';

        wireTooltip.innerHTML = `
            <div class="erd-wire-tooltip-cols">
                ${escapeHtml(item.fromName)}.${escapeHtml(item.fromCol || '?')}
                →
                ${escapeHtml(item.toName)}.${escapeHtml(item.toCol || '?')}
            </div>
            <div class="erd-wire-tooltip-meta">
                <span style="color:${info.color};font-weight:700;">${escapeHtml(info.label)}</span>
                <span>${escapeHtml(statusLabel)}</span>
                <span>${escapeHtml(methodBadge)}</span>
                <span>${escapeHtml(deleteBadge)}</span>
                <span>${escapeHtml(pivotBadge)}</span>
            </div>
        `;
        wireTooltip.classList.add('open');
        positionWireTooltip(event);
    }

    function positionWireTooltip(event) {
        wireTooltip.style.left = `${Math.min(window.innerWidth - 350, event.clientX + 14)}px`;
        wireTooltip.style.top = `${Math.min(window.innerHeight - 90, event.clientY + 14)}px`;
    }

    function hideWireTooltip() {
        wireTooltip.classList.remove('open');
    }

    function createFlowParticles(path, relationIndex, color) {
        const particleCount = 2;
        const duration = 2.8 + (relationIndex % 4) * 0.3;

        for (let index = 0; index < particleCount; index++) {
            ['halo', 'dot'].forEach(kind => {
                const circle = document.createElementNS(SVG_NS, 'circle');
                circle.setAttribute('r', kind === 'halo' ? '5' : '2.7');
                circle.setAttribute('class', kind === 'halo' ? 'erd-flow-particle-halo' : 'erd-flow-particle');
                circle.style.setProperty('--relation-color', color);

                const motion = document.createElementNS(SVG_NS, 'animateMotion');
                motion.setAttribute('dur', `${duration}s`);
                motion.setAttribute('begin', `${index * 1.3}s`);
                motion.setAttribute('repeatCount', 'indefinite');
                motion.setAttribute('rotate', 'auto');

                const mpath = document.createElementNS(SVG_NS, 'mpath');
                mpath.setAttribute('href', `#${path.id}`);
                mpath.setAttributeNS('http://www.w3.org/1999/xlink', 'xlink:href', `#${path.id}`);

                motion.appendChild(mpath);
                circle.appendChild(motion);
                relationLines.appendChild(circle);
            });
        }
    }

    function makeDraggable(element) {
        const header = element.querySelector('.erd-table-header');
        if (!header) return;

        let dragging = false;
        let moved = false;
        let startX = 0;
        let startY = 0;
        let startLeft = 0;
        let startTop = 0;

        header.addEventListener('mousedown', event => {
            if (event.target.closest('.erd-table-inspect-btn')) return;
            event.stopPropagation();
            dragging = true;
            moved = false;
            startX = event.clientX;
            startY = event.clientY;
            startLeft = parseFloat(element.style.left) || 0;
            startTop = parseFloat(element.style.top) || 0;
            element.style.zIndex = '100';
            document.body.style.userSelect = 'none';
        });

        document.addEventListener('mousemove', event => {
            if (!dragging) return;
            const deltaX = (event.clientX - startX) / zoom;
            const deltaY = (event.clientY - startY) / zoom;
            if (Math.abs(deltaX) > 2 || Math.abs(deltaY) > 2) moved = true;
            element.style.left = `${Math.max(0, startLeft + deltaX)}px`;
            element.style.top = `${Math.max(0, startTop + deltaY)}px`;
            drawRelations();
        });

        document.addEventListener('mouseup', () => {
            if (!dragging) return;
            dragging = false;
            element.style.zIndex = '';
            document.body.style.userSelect = '';
            if (moved) scheduleLayoutSave();
        });
    }

    function scheduleLayoutSave() {
        const tables = {};
        tableElements.forEach(item => {
            tables[item.name] = {
                x: Math.round(parseFloat(item.element.style.left) || 0),
                y: Math.round(parseFloat(item.element.style.top) || 0),
            };
        });

        window.ERD.layout = window.ERD.layout || {};
        window.ERD.layout.tables = tables;

        clearTimeout(layoutSaveTimer);
        layoutSaveTimer = setTimeout(() => persistLayout({ tables }), 400);
    }

    async function persistLayout(payload) {
        try {
            await fetch('{{ route('erd.layout') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json',
                },
                body: JSON.stringify(payload),
            });
        } catch {
            // Non-blocking layout persistence
        }
    }

    function openHistory(tableName) {
        const normalized = normalizeTableName(tableName);
        selectedHistoryTable = normalized;
        historyPanel.classList.add('open');
        renderHistory(normalized);
        highlightHistoryTable(normalized);
    }

    function closeHistory() {
        selectedHistoryTable = null;
        historyPanel.classList.remove('open');
        historyBody.innerHTML = '';
        historyTitle.textContent = 'Table Inspector';
        historySubtitle.textContent = 'Select a table to inspect its schema and history.';
        tableElements.forEach(item => item.element.classList.remove('selected-history'));
    }

    function highlightHistoryTable(tableName) {
        tableElements.forEach(item => item.element.classList.toggle('selected-history', item.name === tableName));
    }

    function getTableHistory(tableName) {
        const normalized = normalizeTableName(tableName);
        return getHistory().find(item => normalizeTableName(item.table) === normalized) ?? null;
    }

    function renderHistory(tableName) {
        const history = getTableHistory(tableName);
        const table = getTables().find(item => normalizeTableName(item.name) === normalizeTableName(tableName));

        historyTitle.textContent = table?.name ?? tableName;
        historySubtitle.textContent = 'Columns, migrations, Eloquent model & relations';

        const columnsSection = renderColumnInspector(table);
        if (!history) {
            historyBody.innerHTML = `${columnsSection}<div class="erd-history-section"><div class="erd-history-section-title"><i class="fa-solid fa-clock-rotate-left"></i>History</div><div class="erd-history-content"><div class="erd-history-empty">No recorded history found. Click Analyze Schema to refresh.</div></div></div>`;
            highlightHistoryTable(tableName);
            return;
        }

        historyBody.innerHTML = `
            ${columnsSection}
            ${renderMigrationHistory(history.migrations ?? [])}
            ${renderModelHistory(history.models ?? [])}
            ${renderRelationHistory(history.relations ?? [])}
        `;

        highlightHistoryTable(tableName);
    }

    function renderColumnInspector(table) {
        if (!table) return '';
        const cols = table.columns ?? [];
        const indexes = table.indexes ?? [];

        return `
            <div class="erd-history-section">
                <div class="erd-history-section-title"><i class="fa-solid fa-table-columns"></i>Columns &amp; Indexes (${cols.length})</div>
                <div class="erd-history-content">
                    ${cols.length ? cols.map(c => `
                        <div class="erd-history-item">
                            <div class="erd-history-item-title">${escapeHtml(c.name)} <span style="color:#7486a3;font-weight:500;">(${escapeHtml(c.type)})</span></div>
                            <div class="erd-history-item-meta">
                                ${[c.primary ? 'Primary' : '', c.unique ? 'Unique' : '', c.unsigned ? 'Unsigned' : '', c.nullable ? 'Nullable' : 'Not null'].filter(Boolean).join(' · ')}
                            </div>
                        </div>
                    `).join('') : '<div class="erd-history-empty">No columns detected.</div>'}
                    ${indexes.length ? `<div class="erd-history-item"><div class="erd-history-item-title">Indexes</div><div class="erd-history-item-meta">${indexes.map(i => `${escapeHtml(i.type)}(${escapeHtml((i.columns ?? []).join(', '))})`).join('<br>')}</div></div>` : ''}
                </div>
            </div>
        `;
    }

    function renderMigrationHistory(migrations) {
        return `
            <div class="erd-history-section">
                <div class="erd-history-section-title"><i class="fa-solid fa-database"></i>Migration History</div>
                <div class="erd-history-content">
                    ${migrations.length ? migrations.map(m => {
                        const status = String(m.status ?? 'unknown').toLowerCase();
                        const batchInfo = m.batch !== null && m.batch !== undefined ? ` · batch #${m.batch}` : '';
                        return `
                            <div class="erd-history-item">
                                <div class="erd-history-relation-top">
                                    <div class="erd-history-item-title">${escapeHtml(m.file ?? 'Migration')}</div>
                                    <span class="erd-history-status ${escapeHtml(status)}">${escapeHtml(status)}</span>
                                </div>
                                <div class="erd-history-item-meta">
                                    Operation: ${escapeHtml(m.operation ?? 'table')}${escapeHtml(batchInfo)}
                                    ${m.columns?.length ? ` · ${m.columns.length} column${m.columns.length === 1 ? '' : 's'}` : ''}
                                </div>
                            </div>
                        `;
                    }).join('') : '<div class="erd-history-empty">No migration history recorded.</div>'}
                </div>
            </div>
        `;
    }

    function renderModelHistory(models) {
        return `
            <div class="erd-history-section">
                <div class="erd-history-section-title"><i class="fa-solid fa-cube"></i>Eloquent Model</div>
                <div class="erd-history-content">
                    ${models.length ? models.map(model => {
                        const castsEntries = Object.entries(model.casts ?? {});
                        const fillable = model.fillable ?? [];
                        const traits = model.traits ?? [];
                        const modelRelations = model.relations ?? [];

                        return `
                            <div class="erd-history-item">
                                <div class="erd-history-item-title">${escapeHtml(model.class ?? model.name ?? 'Model')}</div>
                                <div class="erd-history-item-meta">${escapeHtml(model.file ?? '')}</div>
                                ${traits.length ? `<div class="erd-history-item-meta">Traits: ${escapeHtml(traits.join(', '))}</div>` : ''}
                                ${fillable.length ? `<div class="erd-history-item-meta">Fillable: ${escapeHtml(fillable.join(', '))}</div>` : ''}
                                ${castsEntries.length ? `<div class="erd-history-item-meta">Casts: ${escapeHtml(castsEntries.map(([k, v]) => `${k}: ${v}`).join(', '))}</div>` : ''}
                                ${modelRelations.length ? `
                                    <div class="erd-history-item-meta" style="margin-top:6px;">
                                        ${modelRelations.map(r => `<div>${escapeHtml(r.name)}() · ${escapeHtml(r.type)} → ${escapeHtml(r.related_table ?? r.morph_name ?? 'dynamic')}</div>`).join('')}
                                    </div>
                                ` : ''}
                            </div>
                        `;
                    }).join('') : '<div class="erd-history-empty">No Eloquent model detected for this table.</div>'}
                </div>
            </div>
        `;
    }

    function renderRelationHistory(relations) {
        return `
            <div class="erd-history-section">
                <div class="erd-history-section-title"><i class="fa-solid fa-code-branch"></i>Relations (${relations.length})</div>
                <div class="erd-history-content">
                    ${relations.length ? relations.map(rel => {
                        const fromT = rel.from_table ?? '';
                        const fromC = rel.from_column ?? '';
                        const toT = rel.to_table ?? '';
                        const toC = rel.to_column ?? '';
                        const status = String(rel.status ?? 'matched').toLowerCase().replace(/\s+/g, '_');
                        const relName = rel.relation ? `${rel.relation}() · ${rel.type}` : (rel.type ?? 'foreignKey');

                        return `
                            <div class="erd-history-relation">
                                <div class="erd-history-relation-top">
                                    <div class="erd-history-relation-name">${escapeHtml(relName)}</div>
                                    <span class="erd-history-status ${escapeHtml(status)}">${escapeHtml(status.replace(/_/g, ' '))}</span>
                                </div>
                                <div class="erd-history-relation-path">
                                    <strong>${escapeHtml(fromT)}.${escapeHtml(fromC)}</strong> → <strong>${escapeHtml(toT)}.${escapeHtml(toC)}</strong>
                                    ${rel.on_delete ? `<br>onDelete: ${escapeHtml(rel.on_delete)}` : ''}
                                    ${rel.pivot_table ? `<br>pivot: ${escapeHtml(rel.pivot_table)}` : ''}
                                    ${rel.through_table ? `<br>through: ${escapeHtml(rel.through_table)}` : ''}
                                </div>
                                <div class="erd-history-relation-source">
                                    ${rel.database_constraint ? '<span class="erd-history-tag source-migration">DB FK</span>' : ''}
                                    ${rel.eloquent_relation ? '<span class="erd-history-tag source-model">Eloquent</span>' : ''}
                                    ${rel.migration ? `<span class="erd-history-tag">${escapeHtml(rel.migration)}</span>` : ''}
                                    ${rel.model_file ? `<span class="erd-history-tag">${escapeHtml(rel.model_file)}</span>` : ''}
                                </div>
                            </div>
                        `;
                    }).join('') : '<div class="erd-history-empty">This table has no detected relationships.</div>'}
                </div>
            </div>
        `;
    }

    function updateView() {
        stage.style.transform = `translate(${panX}px, ${panY}px) scale(${zoom})`;
        zoomValue.textContent = `${Math.round(zoom * 100)}%`;
    }

    function setZoom(value) {
        zoom = Math.min(1.8, Math.max(0.4, value));
        updateView();
    }

    function centerCanvasOnTables() {
        const visible = tableElements.filter(item => !item.element.classList.contains('hidden'));
        if (!visible.length) {
            zoom = 1;
            panX = 0;
            panY = 0;
            updateView();
            return;
        }

        let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
        visible.forEach(item => {
            const r = getElementRect(item.element);
            minX = Math.min(minX, r.left);
            minY = Math.min(minY, r.top);
            maxX = Math.max(maxX, r.left + r.width);
            maxY = Math.max(maxY, r.top + r.height);
        });

        const contentW = Math.max(300, maxX - minX);
        const contentH = Math.max(200, maxY - minY);
        const fitZoom = Math.min(1, Math.max(0.45, Math.min((canvas.clientWidth - 120) / contentW, (canvas.clientHeight - 120) / contentH)));
        zoom = Math.round(fitZoom * 20) / 20;
        panX = Math.round((canvas.clientWidth - contentW * zoom) / 2 - minX * zoom);
        panY = Math.round((canvas.clientHeight - contentH * zoom) / 2 - minY * zoom);
        updateView();
    }

    function openTableDrawer() {
        tableSelector.classList.add('open');
        drawerBackdrop?.classList.add('open');
        drawerToggle?.setAttribute('aria-expanded', 'true');
    }

    function closeTableDrawer() {
        tableSelector.classList.remove('open');
        drawerBackdrop?.classList.remove('open');
        drawerToggle?.setAttribute('aria-expanded', 'false');
    }

    function exportJsonSchema() {
        const payload = {
            exported_at: new Date().toISOString(),
            tables: getTables(),
            models: window.ERD.models?.models ?? [],
            relations: getRelations(),
        };
        downloadFile('schema-erd.json', JSON.stringify(payload, null, 2), 'application/json');
        showToast('Exported schema-erd.json');
    }

    function exportSvgDiagram() {
        const visible = tableElements.filter(item => !item.element.classList.contains('hidden'));
        if (!visible.length) {
            showToast('No visible tables to export.');
            return;
        }

        let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
        visible.forEach(item => {
            const r = getElementRect(item.element);
            minX = Math.min(minX, r.left);
            minY = Math.min(minY, r.top);
            maxX = Math.max(maxX, r.left + r.width);
            maxY = Math.max(maxY, r.top + r.height);
        });

        const pad = 60;
        const vbX = Math.floor(minX - pad);
        const vbY = Math.floor(minY - pad);
        const vbW = Math.ceil(maxX - minX + pad * 2);
        const vbH = Math.ceil(maxY - minY + pad * 2);

        const pathsMarkup = [...relationLines.querySelectorAll('path.erd-relation-line')].map(p => {
            const color = p.style.getPropertyValue('--relation-color') || '#78a5f5';
            const dashed = p.classList.contains('model-only') ? ' stroke-dasharray="6 4"' : '';
            return `<path d="${p.getAttribute('d')}" fill="none" stroke="${color}" stroke-width="2"${dashed} marker-end="url(#export-arrow)"/>`;
        }).join('\n');

        const cardsMarkup = visible.map(item => {
            const r = getElementRect(item.element);
            const cols = viewMode === 'detailed' ? (item.table.columns ?? []) : [];
            const headerH = 44;
            const rowH = 24;
            const totalH = headerH + cols.length * rowH + (cols.length ? 8 : 0);

            const colsSvg = cols.map((col, idx) => {
                const cy = r.top + headerH + idx * rowH + 17;
                return `
                    <text x="${r.left + 12}" y="${cy}" fill="#d9e2f2" font-family="Inter, Arial, sans-serif" font-size="11">${escapeHtml(col.name)}</text>
                    <text x="${r.left + r.width - 12}" y="${cy}" text-anchor="end" fill="#7486a3" font-family="Inter, Arial, sans-serif" font-size="10">${escapeHtml(col.type)}</text>
                `;
            }).join('');

            return `
                <g>
                    <rect x="${r.left}" y="${r.top}" width="${r.width}" height="${totalH}" rx="10" fill="#0e1627" stroke="#2c3e5e"/>
                    <rect x="${r.left}" y="${r.top}" width="${r.width}" height="${headerH}" rx="10" fill="#182640"/>
                    <text x="${r.left + 14}" y="${r.top + 27}" fill="#edf3fc" font-family="Inter, Arial, sans-serif" font-size="13" font-weight="700">${escapeHtml(item.table.name)}</text>
                    ${colsSvg}
                </g>
            `;
        }).join('\n');

        const svg = `<?xml version="1.0" encoding="UTF-8"?>
<svg xmlns="http://www.w3.org/2000/svg" viewBox="${vbX} ${vbY} ${vbW} ${vbH}" width="${vbW}" height="${vbH}">
    <defs>
        <marker id="export-arrow" markerWidth="8" markerHeight="8" refX="7" refY="4" orient="auto">
            <path d="M0,0 L8,4 L0,8 Z" fill="#78a5f5"/>
        </marker>
    </defs>
    <rect x="${vbX}" y="${vbY}" width="${vbW}" height="${vbH}" fill="#080e1c"/>
    ${cardsMarkup}
    ${pathsMarkup}
</svg>`;

        downloadFile('schema-erd.svg', svg, 'image/svg+xml');
        showToast('Exported schema-erd.svg');
    }

    function downloadFile(filename, content, mimeType) {
        const blob = new Blob([content], { type: mimeType });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        link.remove();
        URL.revokeObjectURL(url);
    }

    async function analyzeSchema() {
        setLoading(true);

        try {
            const response = await fetch('{{ route('erd.refresh') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json',
                },
            });

            const data = await response.json();
            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Schema analysis failed.');
            }

            if (data.registry) {
                window.ERD = data.registry;
                renderTables();
            } else {
                await reloadRegistry();
            }

            showToast(`Analyzed: ${data.migrations} migrations, ${data.models} models, ${data.relations} relations.`);
        } catch (error) {
            showToast(error.message || 'Schema analysis failed.');
        } finally {
            setLoading(false);
        }
    }

    async function reloadRegistry() {
        try {
            const response = await fetch(window.location.href, { headers: { 'Accept': 'text/html' } });
            const html = await response.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const script = [...doc.scripts].find(s => s.textContent.includes('window.ERD'));
            const match = script?.textContent.match(/window\.ERD\s*=\s*(\{[\s\S]*?\});/);

            if (!match) {
                window.location.reload();
                return;
            }

            window.ERD = JSON.parse(match[1]);
            renderTables();
        } catch {
            window.location.reload();
        }
    }

    function setLoading(loading) {
        analyzeButton.disabled = loading;
        refreshButton.disabled = loading;
        analyzeButton.querySelector('.erd-button-text').textContent = loading ? 'Analyzing...' : 'Analyze Schema';
        refreshButton.querySelector('.erd-button-text').textContent = loading ? 'Working...' : 'Refresh';
    }

    let toastTimer = null;
    function showToast(message) {
        toast.textContent = message;
        toast.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toast.classList.remove('show'), 3200);
    }

    /* Event Bindings */
    canvas.addEventListener('mousedown', event => {
        if (event.target.closest('.erd-table, .erd-controls, .erd-view-selector, .erd-table-selector, .erd-table-history, .erd-relation-legend')) {
            return;
        }
        isPanning = true;
        panStartX = event.clientX;
        panStartY = event.clientY;
        initialPanX = panX;
        initialPanY = panY;
        canvas.classList.add('is-panning');
    });

    document.addEventListener('mousemove', event => {
        if (!isPanning) return;
        panX = initialPanX + (event.clientX - panStartX);
        panY = initialPanY + (event.clientY - panStartY);
        updateView();
    });

    document.addEventListener('mouseup', () => {
        if (!isPanning) return;
        isPanning = false;
        canvas.classList.remove('is-panning');
    });

    canvas.addEventListener('wheel', event => {
        if (event.target.closest('.erd-table-selector, .erd-view-selector, .erd-table-history, .erd-relation-legend')) return;
        if (!event.ctrlKey) return;
        event.preventDefault();
        setZoom(zoom + (event.deltaY < 0 ? 0.1 : -0.1));
    }, { passive: false });

    zoomInButton.addEventListener('click', () => setZoom(zoom + 0.1));
    zoomOutButton.addEventListener('click', () => setZoom(zoom - 0.1));
    resetViewButton.addEventListener('click', centerCanvasOnTables);

    resetLayoutButton.addEventListener('click', async () => {
        if (window.ERD.layout) window.ERD.layout.tables = {};
        layoutTables(true);
        drawRelations();
        centerCanvasOnTables();
        await persistLayout({ reset: true, tables: {} });
        showToast('Auto-layout applied.');
    });

    exportToggle.addEventListener('click', event => {
        event.stopPropagation();
        exportDropdown.classList.toggle('open');
    });
    document.addEventListener('click', () => exportDropdown.classList.remove('open'));
    exportSvgBtn.addEventListener('click', () => { exportDropdown.classList.remove('open'); exportSvgDiagram(); });
    exportJsonBtn.addEventListener('click', () => { exportDropdown.classList.remove('open'); exportJsonSchema(); });

    historyClose.addEventListener('click', event => { event.stopPropagation(); closeHistory(); });

    viewModeButtons.forEach(button => {
        button.addEventListener('click', event => {
            event.stopPropagation();
            viewMode = button.dataset.viewMode;
            applyViewMode(false);
        });
    });

    navbarFilterButtons.forEach(button => {
        button.addEventListener('click', event => {
            event.stopPropagation();
            tableFilter = button.dataset.tableFilter;
            navbarFilterButtons.forEach(b => b.classList.toggle('active', b === button));
            applySearch();
            layoutTables(false);
            drawRelations();
        });
    });

    sourceFilterButtons.forEach(button => {
        button.addEventListener('click', event => {
            event.stopPropagation();
            relationSourceFilter = button.dataset.sourceFilter;
            sourceFilterButtons.forEach(b => b.classList.toggle('active', b === button));
            renderRelationLegend();
            drawRelations();
        });
    });

    drawerToggle?.addEventListener('click', event => {
        event.stopPropagation();
        tableSelector.classList.contains('open') ? closeTableDrawer() : openTableDrawer();
    });
    drawerClose?.addEventListener('click', event => { event.stopPropagation(); closeTableDrawer(); });
    drawerBackdrop?.addEventListener('click', closeTableDrawer);

    tableSelectorSearch.addEventListener('input', applyTableSelectorSearch);
    selectAllTables.addEventListener('click', event => { event.stopPropagation(); selectAll(); });
    clearAllTables.addEventListener('click', event => { event.stopPropagation(); clearAll(); });
    searchInput.addEventListener('input', applySearch);

    [tableSelector, tableSelectorSearch, selectAllTables, clearAllTables, historyPanel].forEach(el => {
        el.addEventListener('mousedown', e => e.stopPropagation());
        el.addEventListener('wheel', e => e.stopPropagation(), { passive: true });
    });

    analyzeButton.addEventListener('click', analyzeSchema);
    refreshButton.addEventListener('click', analyzeSchema);

    renderTables();
</script>

</body>
</html>
