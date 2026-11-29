<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('partials.pwa-head')
    <title>{{ $title ?? 'Maquis Express' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    @livewireStyles
    <style>
        /* =====================================================================
           Maquis Express — système de design de l'application
           Mêmes couleurs que le site public et la page de connexion.
           ===================================================================== */
        :root {
            /* Marque */
            --color-primary: #0B4D3C;
            --color-primary-900: #062E24;
            --color-primary-700: #146652;
            --color-primary-300: #5EBFA0;
            --color-mint: #EEF6F2;
            --color-accent: #D2622A;
            --color-accent-dark: #B5501D;
            --color-accent-light: #F2A26F;
            /* États */
            --color-success: #1E8E5A;
            --color-success-bg: #E8F6EE;
            --color-warning: #B7791F;
            --color-warning-bg: #FDF4E3;
            --color-danger: #D93B3B;
            --color-danger-bg: #FDECEC;
            /* Surfaces et texte */
            --color-bg: #F4F7F5;
            --color-surface: #FFFFFF;
            --color-text: #10231D;
            --color-text-secondary: #5B6B65;
            --color-border: #E3EAE6;
            --shadow-sm: 0 1px 2px rgba(6,46,36,.05), 0 1px 6px rgba(6,46,36,.04);
            --shadow-md: 0 8px 24px rgba(6,46,36,.08);
            --font-display: 'Plus Jakarta Sans', 'Inter', sans-serif;
            --sidebar-width: 248px;
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'Inter', -apple-system, sans-serif;
            background: var(--color-bg);
            color: var(--color-text);
            margin: 0;
            font-feature-settings: 'tnum' 1;
            -webkit-font-smoothing: antialiased;
        }

        a { color: var(--color-accent); }

        /* ---------- Menu latéral ---------- */
        .sidebar {
            position: fixed; top: 0; left: 0; bottom: 0;
            width: var(--sidebar-width);
            background:
                radial-gradient(420px 260px at 100% 0%, rgba(94,191,160,.16), transparent 60%),
                linear-gradient(180deg, #0B4D3C 0%, #062E24 100%);
            display: flex; flex-direction: column;
            padding: 22px 14px;
            overflow-y: auto;
        }
        .sidebar-brand {
            display: flex; align-items: center; gap: 11px;
            padding: 0 8px 22px 8px; margin-bottom: 6px;
            border-bottom: 1px solid rgba(255,255,255,0.10);
        }
        .sidebar-brand .badge {
            width: 38px; height: 38px; border-radius: 11px;
            background: linear-gradient(135deg, var(--color-accent), var(--color-accent-dark));
            color: white; display: flex; align-items: center; justify-content: center;
            font-weight: 800; font-size: 13px; font-family: var(--font-display);
            box-shadow: 0 6px 14px rgba(210,98,42,.35); flex-shrink: 0;
        }
        .sidebar-brand .name { color: white; font-weight: 800; font-size: 15px; line-height: 1.2; font-family: var(--font-display); }
        .sidebar-brand .sub { color: rgba(255,255,255,0.5); font-size: 11px; }

        .sidebar-nav { display: flex; flex-direction: column; gap: 2px; margin-top: 10px; }
        .nav-group {
            font-size: 10.5px; font-weight: 800; letter-spacing: .09em; text-transform: uppercase;
            color: rgba(255,255,255,0.38); padding: 16px 12px 6px;
        }
        .sidebar-link {
            position: relative; display: flex; align-items: center; gap: 12px;
            padding: 10px 12px; border-radius: 10px;
            color: rgba(255,255,255,0.74); text-decoration: none;
            font-size: 14px; font-weight: 600;
            transition: background .15s ease, color .15s ease;
        }
        .sidebar-link svg { flex-shrink: 0; opacity: .85; }
        .sidebar-link:hover { background: rgba(255,255,255,0.07); color: white; }
        .sidebar-link.active { background: rgba(255,255,255,0.12); color: white; }
        .sidebar-link.active::before {
            content: ''; position: absolute; left: -14px; top: 8px; bottom: 8px; width: 4px;
            border-radius: 0 4px 4px 0; background: var(--color-accent);
        }
        .sidebar-link.active svg { opacity: 1; color: #FFB37F; }
        .sidebar-link.disabled { color: rgba(255,255,255,0.32); cursor: default; pointer-events: none; }
        .sidebar-link .soon { margin-left: auto; font-size: 10px; font-weight: 600; background: rgba(255,255,255,0.1); padding: 2px 6px; border-radius: 5px; }

        .sidebar-footer {
            margin-top: auto; padding: 14px 10px 0;
            border-top: 1px solid rgba(255,255,255,0.10);
            color: rgba(255,255,255,0.55); font-size: 12px; line-height: 1.5;
        }
        .sidebar-footer strong { color: white; font-size: 13px; }

        /* ---------- Structure ---------- */
        .app-shell { margin-left: var(--sidebar-width); min-height: 100vh; display: flex; flex-direction: column; }

        .topbar {
            position: sticky; top: 0; z-index: 40;
            background: rgba(255,255,255,0.88);
            backdrop-filter: saturate(160%) blur(10px);
            border-bottom: 1px solid var(--color-border);
            padding: 12px 32px;
            display: flex; justify-content: space-between; align-items: center; gap: 12px;
        }
        .topbar .date { font-size: 13px; color: var(--color-text-secondary); font-weight: 500; }
        .topbar .acting-user { display: flex; align-items: center; gap: 10px; font-size: 13px; }
        .topbar .avatar {
            width: 34px; height: 34px; border-radius: 50%;
            background: linear-gradient(135deg, var(--color-primary-300), var(--color-primary-700));
            color: white; display: flex; align-items: center; justify-content: center;
            font-weight: 800; font-size: 13px; font-family: var(--font-display);
        }
        .topbar .who { line-height: 1.25; }
        .topbar .who strong { display: block; font-size: 13px; color: var(--color-text); }
        .topbar .who small { color: var(--color-text-secondary); font-size: 12px; }
        .topbar .logout {
            background: white; border: 1px solid var(--color-border); color: var(--color-text-secondary);
            cursor: pointer; font-size: 13px; font-weight: 600; font-family: inherit;
            padding: 7px 12px; border-radius: 9px; transition: color .15s, border-color .15s;
        }
        .topbar .logout:hover { color: var(--color-danger); border-color: #F3C2C2; }

        main { flex: 1; max-width: 1200px; width: 100%; margin: 0 auto; padding: 28px 32px 56px; }

        /* ---------- Titres ---------- */
        h1, h2, h3 { font-family: var(--font-display); letter-spacing: -0.015em; color: var(--color-text); }
        h1 { font-size: 26px; font-weight: 800; margin: 0; }
        h3 { font-size: 16px; font-weight: 800; }

        /* ---------- Cartes ---------- */
        .card {
            background: var(--color-surface);
            border: 1px solid var(--color-border);
            border-radius: 16px;
            padding: 20px;
            box-shadow: var(--shadow-sm);
        }
        a.card { transition: transform .15s ease, box-shadow .15s ease; }
        a.card:hover { transform: translateY(-2px); box-shadow: var(--shadow-md); }

        /* ---------- Boutons ---------- */
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            border: 1px solid transparent; border-radius: 10px;
            padding: 10px 18px; font-weight: 700; font-size: 14px; font-family: inherit;
            cursor: pointer; text-decoration: none; line-height: 1.2;
            transition: background .15s ease, border-color .15s ease, transform .05s ease, box-shadow .15s ease;
        }
        .btn:active { transform: translateY(1px); }
        .btn:focus-visible { outline: none; box-shadow: 0 0 0 4px rgba(94,191,160,.30); }
        .btn:disabled, .btn[disabled] { opacity: .6; cursor: not-allowed; }
        .btn-primary { background: var(--color-accent); color: white; box-shadow: 0 4px 12px rgba(210,98,42,.22); }
        .btn-primary:hover { background: var(--color-accent-dark); }
        .btn-secondary { background: var(--color-primary); color: white; }
        .btn-secondary:hover { background: var(--color-primary-700); }
        .btn-ghost { background: white; color: var(--color-text); border-color: var(--color-border); }
        .btn-ghost:hover { border-color: var(--color-primary-300); background: var(--color-mint); }
        .btn-danger { background: var(--color-danger); color: white; }
        .btn-danger:hover { background: #BF2F2F; }
        /* Dans une liste, un bouton qui retire ou bloque reste rouge mais sans fond : il ne crie pas sur chaque ligne */
        main table .btn-danger { background: var(--color-surface); color: var(--color-danger); border: 1px solid #F1C4C4; box-shadow: none; }
        main table .btn-danger:hover { background: var(--color-danger-bg); }

        /* ---------- Formulaires ---------- */
        select, input, textarea {
            font-family: inherit; font-size: 14px; color: var(--color-text);
            padding: 10px 12px; border-radius: 10px;
            border: 1px solid var(--color-border); background: white;
            transition: border-color .15s, box-shadow .15s;
        }
        input[type=checkbox], input[type=radio] { padding: 0; accent-color: var(--color-primary); width: 16px; height: 16px; }
        select:focus, input:focus, textarea:focus {
            outline: none; border-color: var(--color-primary-300);
            box-shadow: 0 0 0 4px rgba(94,191,160,.18);
        }
        label { color: var(--color-text); }
        ::placeholder { color: #9AA8A2; }

        /* ---------- Tableaux ---------- */
        table { border-collapse: collapse; }
        thead th { font-size: 11.5px !important; text-transform: uppercase; letter-spacing: .05em; color: var(--color-text-secondary) !important; font-weight: 700 !important; }
        tbody tr { transition: background .12s ease; }
        tbody tr:hover { background: #F8FBF9; }

        /* ---------- Messages ---------- */
        .flash { display: flex; gap: 10px; align-items: flex-start; border-radius: 14px; padding: 14px 16px; margin-bottom: 16px; font-size: 14px; border: 1px solid; }
        .flash-error { background: var(--color-danger-bg); border-color: #F6C9C9; color: #8E2222; }
        .flash-success { background: var(--color-success-bg); border-color: #BFE5CF; color: #145C3A; }

        /* Les messages des écrans (carte à bordure gauche colorée) prennent
           automatiquement un fond teinté assorti : succès, erreur, alerte */
        div.card[style*="border-left: 6px solid var(--color-danger)"] { background: var(--color-danger-bg); border-color: #F6CFCF; }
        div.card[style*="border-left: 6px solid var(--color-primary-300)"] { background: var(--color-success-bg); border-color: #C6E8D4; }
        div.card[style*="border-left: 6px solid var(--color-accent)"] { background: var(--color-warning-bg); border-color: #F3DDB8; }

        /* Lignes « libellé … montant » : le montant ne se coupe jamais en deux */
        main [style*="justify-content: space-between"] > strong:last-child,
        main [style*="justify-content: space-between"] > b:last-child { white-space: nowrap; flex-shrink: 0; }

        /* Pagination Livewire (sans Tailwind) */
        nav[role=navigation] svg { width: 16px; height: 16px; }
        nav[role=navigation] { font-size: 13px; }

        /* ---------- Téléphone ---------- */
        .mobile-menu-toggle { display: none; background: white; border: 1px solid var(--color-border); border-radius: 10px; width: 40px; height: 40px; cursor: pointer; color: var(--color-text); align-items: center; justify-content: center; }

        @media (max-width: 860px) {
            .sidebar { transform: translateX(-100%); transition: transform 0.22s ease; z-index: 100; width: 270px; }
            .sidebar.open { transform: translateX(0); box-shadow: 0 0 40px rgba(0,0,0,0.3); }
            .app-shell { margin-left: 0; }
            .mobile-menu-toggle { display: inline-flex; }
            .topbar { padding: 10px 16px; }
            .topbar .date, .topbar .who { display: none; }
            main { padding: 16px 16px 40px; }
            h1 { font-size: 22px; }
            .sidebar-overlay { display: none; position: fixed; inset: 0; background: rgba(6,46,36,0.45); z-index: 90; }
            .sidebar-overlay.open { display: block; }
            div[style*="grid-template-columns: repeat(auto-fit"] { grid-template-columns: 1fr !important; }
            div[style*="grid-template-columns: 2fr 1fr"],
            div[style*="grid-template-columns: 1fr 1.4fr"],
            div[style*="grid-template-columns: 1fr 1.6fr"],
            div[style*="grid-template-columns: 1fr 1.3fr"],
            div[style*="grid-template-columns: 1fr 1fr"] { grid-template-columns: 1fr !important; }
            div[style*="grid-template-columns: repeat(2, 1fr)"] { grid-template-columns: 1fr !important; }
            div[style*="grid-template-columns: repeat(auto-fill"] { grid-template-columns: repeat(2, 1fr) !important; }
            .btn { white-space: nowrap; }
            /* Une colonne ne s'élargit jamais au-delà de l'écran à cause d'un
               long contenu (ex. une liste déroulante au texte long) */
            main [style*="display: grid"] > *, main [style*="display: flex"] > * { min-width: 0; }
            select, input, textarea { max-width: 100%; }
            img, svg, video { max-width: 100%; }
            /* En-têtes « titre + boutons » : les boutons passent dessous au lieu de déborder */
            .page-head { flex-wrap: wrap !important; row-gap: 12px !important; }
            /* Lignes « libellé … montant » : le montant reste sur une seule ligne */
            .amount, .nowrap { white-space: nowrap; flex-shrink: 0; }
        }

        /* ---------- Tableaux sur téléphone : chaque ligne devient une fiche ----------
           Les libellés des colonnes sont recopiés automatiquement (script en bas). */
        @media (max-width: 640px) {
            main table:not(.keep-table) { display: block; width: 100% !important; border: 0; }
            main table:not(.keep-table) thead { display: none; }
            main table:not(.keep-table) tbody, main table:not(.keep-table) tfoot { display: block; }
            main table:not(.keep-table) tr {
                display: block; padding: 14px 16px !important;
                border-bottom: 1px solid var(--color-border) !important;
            }
            main table:not(.keep-table) tbody tr:last-child { border-bottom: 0 !important; }
            main table:not(.keep-table) tbody tr:hover { background: transparent; }
            main table:not(.keep-table) td, main table:not(.keep-table) tfoot th {
                display: flex !important; justify-content: flex-end; align-items: center; flex-wrap: wrap; gap: 4px 10px;
                padding: 4px 0 !important; border: 0 !important; text-align: right !important;
                white-space: normal !important; width: auto !important; min-height: 0;
            }
            /* Tableau déjà dans une carte avec marge : pas de double marge */
            main .card:not([style*="padding: 0"]) > table:not(.keep-table) tr,
            main .card:not([style*="padding: 0"]) > div > table:not(.keep-table) tr { padding-left: 0 !important; padding-right: 0 !important; }
            main table:not(.keep-table) td::before {
                content: attr(data-label); flex-shrink: 0; text-align: left; margin-right: auto;
                font-size: 12px; font-weight: 600; color: var(--color-text-secondary);
            }
            /* Première colonne = le nom : en titre de la fiche */
            main table:not(.keep-table) td:first-child {
                justify-content: flex-start; text-align: left !important;
                font-size: 15px; padding-bottom: 6px !important;
            }
            main table:not(.keep-table) td:first-child::before { content: none; }
            /* Colonne sans titre (boutons) : boutons alignés, sur toute la largeur */
            main table:not(.keep-table) td[data-label=""] { justify-content: flex-start; flex-wrap: wrap; padding-top: 8px !important; }
            main table:not(.keep-table) td[data-label=""]::before { content: none; }
            main table:not(.keep-table) td[data-label=""] { gap: 8px; }
            main table:not(.keep-table) td[data-label=""] > * { flex: 0 0 auto; margin: 0 !important; }
            /* Les boutons d'une fiche se partagent la ligne : aucun ne reste seul en dessous */
            main table:not(.keep-table) td[data-label=""] { flex-wrap: nowrap; }
            main table:not(.keep-table) td[data-label=""] > .btn { flex: 1 1 0; min-width: 0; white-space: normal !important; line-height: 1.2; text-align: center; }
            main table:not(.keep-table) td[data-label=""]:has(> :not(.btn):not(button)) { flex-wrap: wrap; }
            main table:not(.keep-table) td:first-child > * { margin-left: 0 !important; }
            main table:not(.keep-table) td:empty { display: none !important; }
            /* Ligne vide « aucun résultat » (une seule cellule) */
            main table:not(.keep-table) td[colspan] { justify-content: center; text-align: center !important; }
            main table:not(.keep-table) td[colspan]::before { content: none; }
            /* Fiches : même taille pour toutes les valeurs */
            main table:not(.keep-table) td:not(:first-child) { font-size: 14.5px !important; }
            main table:not(.keep-table) td:first-child { font-size: 16px !important; font-weight: 700; }
            /* Boutons des fiches : assez grands pour le pouce */
            main table:not(.keep-table) td[data-label=""] .btn,
            main table:not(.keep-table) td[data-label=""] button,
            main table:not(.keep-table) td[data-label=""] a { min-height: 40px; display: inline-flex; align-items: center; justify-content: center; padding-left: 14px !important; padding-right: 14px !important; }
        }

        /* ===== Téléphone : réglages communs à tous les écrans ===== */
        @media (max-width: 640px) {
            /* Cases de chiffres : 2 par ligne au lieu d'une longue colonne */
            main [style*="minmax(140px, 1fr)"], main [style*="minmax(150px, 1fr)"], main [style*="minmax(160px, 1fr)"],
            main [style*="minmax(170px, 1fr)"], main [style*="minmax(180px, 1fr)"], main [style*="minmax(190px, 1fr)"] {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important; gap: 10px !important;
            }
            main [style*="minmax(170px, 1fr)"] > .card, main [style*="minmax(180px, 1fr)"] > .card, main [style*="minmax(190px, 1fr)"] > .card,
            main [style*="minmax(150px, 1fr)"] > .card { padding: 12px 13px !important; min-width: 0; }
            main [style*="minmax(170px, 1fr)"] > .card [style*="font-size: 22px"], main [style*="minmax(180px, 1fr)"] > .card [style*="font-size: 2"],
            main [style*="minmax(190px, 1fr)"] > .card [style*="font-size: 2"], main [style*="minmax(170px, 1fr)"] > .card [style*="font-size: 2"] { font-size: 19px !important; overflow-wrap: anywhere; }
            /* Boutons : hauteur confortable ; les longs textes passent à la ligne */
            main .btn { min-height: 42px; }
            main .btn[style*="width: 100%"], main .btn[style*="flex: 1"] { white-space: normal !important; text-align: center; }
            /* iPhone : sous 16px, l'écran zoome tout seul quand on touche une case. On l'évite. */
            main :where(select, textarea, input:not([type=checkbox]):not([type=radio])) { font-size: 16px; }
            /* Cases à cocher plus faciles à toucher */
            main input[type=checkbox], main input[type=radio] { width: 20px; height: 20px; flex-shrink: 0; }
            /* Bouton principal d'un formulaire : toute la largeur */
            main form > .btn-primary:last-child, main .card > .btn-primary:last-child { width: 100%; justify-content: center; }
        }
    </style>
</head>
<body>
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="badge">ME</div>
            <div>
                <div class="name">Maquis Express</div>
                <div class="sub">Gestion de restaurant</div>
            </div>
        </div>

        @php
            $currentRestaurant = auth()->user()?->currentRestaurant();
            // Maquis verrouillé : lecture seule, on cache les écrans qui servent à vendre
            $readOnly = \App\Support\ReadOnlyGuard::isReadOnly();
        @endphp
        @php $canManage = auth()->check() && (auth()->user()->isPlatformAdmin() || in_array(auth()->user()->role, ['owner', 'manager'], true)); @endphp
        <nav class="sidebar-nav">
            @if (auth()->user()?->isAssociate())
                <div class="nav-group">Suivi du maquis</div>
                <a href="{{ route('dashboard.index') }}" class="sidebar-link {{ request()->routeIs('dashboard.index') ? 'active' : '' }}">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/></svg>
                    Tableau de bord
                </a>
                <a href="{{ route('journal') }}" class="sidebar-link {{ request()->routeIs('journal') ? 'active' : '' }}">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12h6"/><path d="M9 15.5h4"/><path d="M9 8.5h6"/></svg>
                    Journal
                </a>
                <a href="{{ route('sales.today') }}" class="sidebar-link {{ request()->routeIs('sales.today') ? 'active' : '' }}">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                    Ventes du jour
                </a>
                <a href="{{ route('cash-register.history') }}" class="sidebar-link {{ request()->routeIs('cash-register.*') ? 'active' : '' }}">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M18 17V9M13 17V5M8 17v-3"/></svg>
                    Historique caisse
                </a>
                <a href="{{ route('stock.index') }}" class="sidebar-link {{ request()->routeIs('stock.index') ? 'active' : '' }}">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8l-9-5-9 5v8l9 5 9-5V8z"/><path d="M3 8l9 5 9-5M12 13v8"/></svg>
                    Stock
                </a>
                <a href="{{ route('stock.count') }}" class="sidebar-link {{ request()->routeIs('stock.count*') ? 'active' : '' }}">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="4" width="14" height="18" rx="2"/><path d="M9 2h6v4H9z"/><path d="m9 14 2 2 4-4"/></svg>
                    Comptage
                </a>
                <a href="{{ route('exports.index') }}" class="sidebar-link {{ request()->routeIs('exports.*') ? 'active' : '' }}">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/></svg>
                    Exports
                </a>
                <div style="margin: 14px 10px 0; font-size: 12px; line-height: 1.45; color: rgba(255,255,255,.6);">Compte associé : vous consultez tout, sans rien modifier.</div>
            @else
            @if ($canManage)
                <div class="nav-group">Pilotage</div>
                <a href="{{ route('dashboard.index') }}" class="sidebar-link {{ request()->routeIs('dashboard.index') ? 'active' : '' }}">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/></svg>
                    Tableau de bord
                </a>
            @endif
            <div class="nav-group">Service</div>
            @if ($readOnly)
                {{-- rien pour vendre --}}
            @elseif ($currentRestaurant?->usesTables() ?? true)
                <a href="{{ route('tables.index') }}" class="sidebar-link {{ request()->routeIs('tables.index') || request()->routeIs('orders.new') ? 'active' : '' }}">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="3" y1="15" x2="21" y2="15"/><line x1="9" y1="9" x2="9" y2="21"/><line x1="15" y1="9" x2="15" y2="21"/></svg>
                    Tables & commandes
                </a>
            @else
                <a href="{{ route('orders.new') }}" class="sidebar-link {{ request()->routeIs('orders.new') ? 'active' : '' }}">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                    Vente rapide
                </a>
            @endif
            @php
                $paysBefore = $currentRestaurant?->paysBeforeService() ?? false;
                // Le maquis s'adapte au personnel : sans serveuse, la personne qui
                // prend la commande encaisse elle-même (pas de comptoir, pas de sacoche)
                $hasServers = $currentRestaurant?->hasActiveServers() ?? false;
                $showCounter = $paysBefore && ($hasServers || \App\Models\Order::where('status', 'awaiting_payment')->exists());
                $showSacoches = ! $paysBefore && $currentRestaurant
                    && ($hasServers || \App\Support\PeriodStats::sacochesOutstanding($currentRestaurant->id) > 0);
            @endphp
            @if(! $readOnly && $showCounter && auth()->check() && (auth()->user()->isPlatformAdmin() || in_array(auth()->user()->role, ['owner', 'manager', 'cashier'])))
                <a href="{{ route('counter') }}" class="sidebar-link {{ request()->routeIs('counter') ? 'active' : '' }}">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10h18v10H3z"/><path d="M7 10V6h10v4"/><path d="M12 14h.01"/></svg>
                    Comptoir
                </a>
            @endif
            @if(($currentRestaurant?->creditEnabled() ?? false) && auth()->check() && (auth()->user()->isPlatformAdmin() || in_array(auth()->user()->role, ['owner', 'manager', 'cashier'])))
                <a href="{{ route('credits') }}" class="sidebar-link {{ request()->routeIs('credits') ? 'active' : '' }}">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>
                    Crédits
                </a>
            @endif
            @if(! $readOnly && auth()->check() && (auth()->user()->isPlatformAdmin() || in_array(auth()->user()->role, ['owner', 'manager', 'cashier'])))
                <a href="{{ route('cash-register.manage') }}" class="sidebar-link {{ request()->routeIs('cash-register.manage') ? 'active' : '' }}">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 3v4M8 3v4"/></svg>
                    Caisse
                </a>
                @if ($showSacoches)
                    <a href="{{ route('sacoches') }}" class="sidebar-link {{ request()->routeIs('sacoches') ? 'active' : '' }}">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8h12l1 12H5L6 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>
                        Sacoches
                    </a>
                @endif
            @endif
            @if(auth()->check() && (auth()->user()->isPlatformAdmin() || in_array(auth()->user()->role, ['owner', 'manager'])))
                <a href="{{ route('cash-register.history') }}" class="sidebar-link {{ request()->routeIs('cash-register.history') ? 'active' : '' }}">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M18 17V9M13 17V5M8 17v-3"/></svg>
                    Historique caisse
                </a>
            @endif
            @if(auth()->check() && (auth()->user()->isPlatformAdmin() || in_array(auth()->user()->role, ['owner', 'manager', 'cashier'])))
                <a href="{{ route('sales.today') }}" class="sidebar-link {{ request()->routeIs('sales.today') ? 'active' : '' }}">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                    Ventes du jour
                </a>
            @endif
            @if(auth()->check() && (auth()->user()->isPlatformAdmin() || in_array(auth()->user()->role, ['owner', 'manager', 'cashier'])))
                <a href="{{ route('expenses.index') }}" class="sidebar-link {{ request()->routeIs('expenses.index') ? 'active' : '' }}">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 9V7a5 5 0 0 0-10 0v2"/><rect x="3" y="9" width="18" height="12" rx="2"/></svg>
                    Dépenses
                </a>
            @endif
            @if(auth()->check() && (auth()->user()->isPlatformAdmin() || in_array(auth()->user()->role, ['owner', 'manager'])))
                <div class="nav-group">Gestion</div>
                <a href="{{ route('users.manage') }}" class="sidebar-link {{ request()->routeIs('users.manage') ? 'active' : '' }}">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    Utilisateurs
                </a>
                <a href="{{ route('journal') }}" class="sidebar-link {{ request()->routeIs('journal') ? 'active' : '' }}">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12h6"/><path d="M9 15.5h4"/><path d="M9 8.5h6"/></svg>
                    Journal
                </a>
                @unless ($readOnly)
                    <a href="{{ route('products.manage') }}" class="sidebar-link {{ request()->routeIs('products.manage') ? 'active' : '' }}">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3h18v18H3z"/><path d="M8 21V9"/></svg>
                        Menu & produits
                    </a>
                @endunless
                <a href="{{ route('stock.index') }}" class="sidebar-link {{ request()->routeIs('stock.index') ? 'active' : '' }}">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8l-9-5-9 5v8l9 5 9-5V8z"/><path d="M3 8l9 5 9-5M12 13v8"/></svg>
                    Stock
                </a>
                <a href="{{ route('stock.count') }}" class="sidebar-link {{ request()->routeIs('stock.count*') ? 'active' : '' }}">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="4" width="14" height="18" rx="2"/><path d="M9 2h6v4H9z"/><path d="m9 14 2 2 4-4"/></svg>
                    Comptage
                </a>
                <a href="{{ route('exports.index') }}" class="sidebar-link {{ request()->routeIs('exports.*') ? 'active' : '' }}">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/></svg>
                    Exports
                </a>
            @endif
            @if(auth()->check() && (auth()->user()->isPlatformAdmin() || auth()->user()->role === 'owner'))
                <a href="{{ route('settings') }}" class="sidebar-link {{ request()->routeIs('settings') ? 'active' : '' }}">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                    Paramètres
                </a>
            @endif
            @endif
        </nav>

        <div style="margin-top: auto; padding: 0 4px;">@include('partials.pwa-install', ['variant' => 'dark'])</div>

        <div class="sidebar-footer" style="margin-top: 14px;">
            @if ($currentRestaurant)
                <strong>{{ $currentRestaurant->name }}</strong>
                @if ($currentRestaurant->commune || $currentRestaurant->city)
                    <br>{{ collect([$currentRestaurant->commune, $currentRestaurant->city])->filter()->join(', ') }}
                @endif
            @elseif (auth()->user()?->isPlatformAdmin())
                <strong>Super Admin</strong>
            @endif
            <div style="margin-top: 8px;">
                <a href="{{ route('legal.terms') }}" target="_blank" style="color: rgba(255,255,255,0.5); font-size: 11px;">Conditions</a>
                · <a href="{{ route('legal.privacy') }}" target="_blank" style="color: rgba(255,255,255,0.5); font-size: 11px;">Confidentialité</a>
            </div>
        </div>
    </aside>

    <div class="app-shell">
        <div class="topbar">
            <button class="mobile-menu-toggle" onclick="toggleSidebar()">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>
            <div class="date">{{ ucfirst(\Carbon\Carbon::now()->locale('fr')->isoFormat('dddd D MMMM YYYY')) }}</div>
            <div class="acting-user">
                @auth
                    @php $sacoche = auth()->user()->isServer() ? auth()->user()->sacocheBalance() : 0; @endphp
                    @if (auth()->user()->isServer() && (! $paysBefore || $sacoche > 0))
                        <div title="Argent encaissé à verser à la caisse" style="padding: 6px 12px; border-radius: 999px; font-size: 13px; font-weight: 700; background: {{ $sacoche > 0 ? 'var(--color-warning-bg)' : 'var(--color-success-bg)' }}; color: {{ $sacoche > 0 ? 'var(--color-accent-dark)' : 'var(--color-success)' }};">
                            Ma sacoche : {{ number_format($sacoche, 0, ',', ' ') }} FCFA
                        </div>
                    @endif
                    @php
                        $roleLabels = ['owner' => 'Patron', 'manager' => 'Gérante', 'cashier' => 'Caisse / comptoir', 'server' => 'Serveuse', 'associate' => 'Associé'];
                        $roleLabel = auth()->user()->isPlatformAdmin() ? 'Super Admin' : ($roleLabels[auth()->user()->role] ?? auth()->user()->role);
                    @endphp
                    <a href="{{ route('profile') }}" class="me-profile-link" title="Mon profil" style="display: flex; align-items: center; gap: 10px; color: inherit; text-decoration: none; border-radius: 999px;">
                        <x-avatar :user="auth()->user()" size="34" />
                        <div class="who">
                            <strong>{{ auth()->user()->first_name }} {{ auth()->user()->last_name }}</strong>
                            <small>{{ $roleLabel }}</small>
                        </div>
                    </a>
                    <form method="POST" action="{{ route('logout') }}" style="margin: 0 0 0 6px;">
                        @csrf
                        <button type="submit" class="logout" title="Se déconnecter">Déconnexion</button>
                    </form>
                @endauth
            </div>
        </div>

        <main>
            @if (auth()->user()?->isPlatformAdmin())
                <div class="card" style="border-left: 6px solid var(--color-accent); margin-bottom: 16px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                    <div style="font-size: 14px;">
                        <strong>Mode Super Admin</strong>
                        @if ($currentRestaurant)
                            — vous êtes dans <strong>{{ $currentRestaurant->name }}</strong>
                            @if ($currentRestaurant->isLocked())
                                <span style="color: var(--color-danger); font-weight: 600;">(verrouillé)</span>
                            @endif
                        @endif
                    </div>
                    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                        @php $newDemos = \App\Models\DemoRequest::where('status', 'new')->count(); @endphp
                        @php $newSignups = \App\Models\Restaurant::where('signup_source', 'self')->whereNull('prospect_status')->count(); @endphp
                        @if ($newSignups > 0)
                            <a href="{{ route('admin.restaurants') }}" class="btn btn-primary" style="padding: 7px 14px; font-size: 13px; text-decoration: none;">
                                <x-icon name="bell" size="15" /> {{ $newSignups }} nouvel{{ $newSignups > 1 ? 's' : '' }} inscrit{{ $newSignups > 1 ? 's' : '' }} à appeler
                            </a>
                        @endif
                        @if ($newDemos > 0)
                            <a href="{{ route('admin.restaurants') }}" class="btn btn-primary" style="padding: 7px 14px; font-size: 13px; text-decoration: none;">
                                <x-icon name="bell" size="15" /> {{ $newDemos }} nouvelle{{ $newDemos > 1 ? 's' : '' }} demande{{ $newDemos > 1 ? 's' : '' }} de démo
                            </a>
                        @endif
                        <a href="{{ route('admin.restaurants') }}" class="btn btn-ghost" style="padding: 7px 14px; font-size: 13px; text-decoration: none;">Tous les maquis</a>
                        @if ($currentRestaurant)
                            <form method="POST" action="{{ route('admin.leave-restaurant') }}" style="margin: 0;">
                                @csrf
                                <button type="submit" class="btn btn-secondary" style="padding: 7px 14px; font-size: 13px;">Quitter ce maquis</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Lecture seule : abonnement impayé, suspendu ou essai terminé --}}
            @if (\App\Support\ReadOnlyGuard::isLocked())
                <div class="card" style="border-left: 6px solid var(--color-danger); margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; font-size: 14px;">
                    <span>
                        <strong>Mode lecture seule.</strong>
                        @if ($currentRestaurant->isTrialExpired())
                            Votre essai gratuit est terminé.
                        @elseif ($currentRestaurant->isSubscriptionExpired())
                            Votre abonnement n'a pas été renouvelé (payé jusqu'au {{ $currentRestaurant->paid_until->format('d/m/Y') }}).
                        @else
                            L'accès de votre maquis est suspendu.
                        @endif
                        Vous pouvez consulter vos chiffres, mais plus vendre ni enregistrer. Vos données sont conservées.
                    </span>
                    @if (auth()->user()->role === 'owner')
                        <a href="{{ route('settings') }}#abonnement" class="btn btn-primary" style="padding: 7px 14px; font-size: 13px; text-decoration: none;">Payer l'abonnement</a>
                    @endif
                </div>
            @endif

            {{-- Rappel d'abonnement : échéance proche ou dépassée (patron et gérante) --}}
            @if ($currentRestaurant && in_array(auth()->user()?->role, ['owner', 'manager'], true) && $currentRestaurant->needsRenewalReminder())
                @php $daysLeft = $currentRestaurant->daysLeft(); @endphp
                <div class="card" style="border-left: 6px solid {{ $currentRestaurant->isInGracePeriod() ? 'var(--color-danger)' : 'var(--color-accent)' }}; margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; font-size: 14px;">
                    <span>
                        @if ($currentRestaurant->isInGracePeriod())
                            <strong>Abonnement à renouveler :</strong> l'échéance est passée. L'accès sera coupé le
                            {{ $currentRestaurant->lockAt()->format('d/m/Y') }} à {{ \App\Models\Restaurant::LOCK_HOUR }} h.
                        @elseif ($currentRestaurant->subscription_status === 'trial')
                            <strong>Votre essai gratuit se termine {{ $daysLeft === 0 ? "aujourd'hui" : 'dans ' . $daysLeft . ' jour' . ($daysLeft > 1 ? 's' : '') }}</strong>
                            ({{ $currentRestaurant->trial_ends_at->format('d/m/Y') }}).
                        @else
                            <strong>Votre abonnement se termine {{ $daysLeft === 0 ? "aujourd'hui" : 'dans ' . $daysLeft . ' jour' . ($daysLeft > 1 ? 's' : '') }}</strong>
                            ({{ $currentRestaurant->paid_until->format('d/m/Y') }}).
                        @endif
                    </span>
                    @if (auth()->user()->role === 'owner')
                        <a href="{{ route('settings') }}#abonnement" class="btn btn-primary" style="padding: 7px 14px; font-size: 13px; text-decoration: none;">Renouveler</a>
                    @endif
                </div>
            @endif

            {{-- Messages venus d'une redirection (accès refusé, compte désactivé…) --}}
            <x-flash :in-component="false" />

            {{ $slot }}
        </main>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
            document.getElementById('sidebarOverlay').classList.toggle('open');
        }

        // Tableaux sur téléphone : chaque cellule reçoit le nom de sa colonne
        // (affiché devant la valeur quand la ligne devient une fiche).
        (function () {
            function label() {
                document.querySelectorAll('main table').forEach(function (table) {
                    var heads = Array.prototype.map.call(table.querySelectorAll('thead th'), function (th) {
                        return th.textContent.trim();
                    });
                    // Sans en-têtes : cellules sans libellé (alignées à gauche)
                    table.querySelectorAll('tbody tr').forEach(function (tr) {
                        var col = 0;
                        Array.prototype.forEach.call(tr.children, function (td) {
                            var text = heads[col] || '';
                            if (td.getAttribute('data-label') !== text) td.setAttribute('data-label', text);
                            col += parseInt(td.getAttribute('colspan') || '1', 10);
                        });
                    });
                });
            }
            var pending = false;
            function schedule() {
                if (pending) return;
                pending = true;
                requestAnimationFrame(function () { pending = false; label(); });
            }
            document.addEventListener('DOMContentLoaded', function () {
                label();
                var main = document.querySelector('main');
                if (main) new MutationObserver(schedule).observe(main, { childList: true, subtree: true });
            });
        })();
    </script>

    {{-- ===== Messages en bas de l'écran : succès (vert, part tout seul) et erreurs (rouge, à fermer) ===== --}}
    <div class="toasts" x-data aria-live="polite">
        <template x-for="t in $store.toasts.items" :key="t.key">
            <div class="toast-item" :class="t.type" :role="t.type === 'error' ? 'alert' : 'status'"
                 x-show="t.show" x-transition:enter="ti-enter" x-transition:enter-start="ti-from" x-transition:leave="ti-leave" x-transition:leave-end="ti-from">
                <span class="ti-ico" aria-hidden="true">
                    <svg x-show="t.type === 'success'" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5 10 17.5 19 7"/></svg>
                    <svg x-show="t.type === 'error'" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 7v6"/><path d="M12 17h.01"/></svg>
                </span>
                <span class="ti-text" x-text="t.text"></span>
                <button type="button" class="ti-undo" x-show="t.undo && t.wire" @click="$store.toasts.undo(t)">Annuler</button>
                <button type="button" class="ti-x" @click="$store.toasts.close(t.key)" aria-label="Fermer le message">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>
        </template>
    </div>
    <style>
        .toasts { position: fixed; left: 0; right: 0; bottom: calc(16px + env(safe-area-inset-bottom, 0px)); z-index: 95;
                  display: flex; flex-direction: column; align-items: center; gap: 8px; padding: 0 16px; pointer-events: none; }
        @media (min-width: 861px) { .toasts { left: var(--sidebar-width, 0px); bottom: 24px; } }
        /* Au-dessus des barres du bas (vente rapide, comptage) */
        body:has(.new-order) .toasts { bottom: calc(96px + env(safe-area-inset-bottom, 0px)); }
        body:has(.sc-sticky) .toasts { bottom: calc(88px + env(safe-area-inset-bottom, 0px)); }
        .toast-item { pointer-events: auto; width: 100%; max-width: 460px; display: flex; align-items: center; gap: 10px;
                      padding: 10px 8px 10px 12px; border-radius: 14px; color: #fff; font-size: 14.5px; font-weight: 600; line-height: 1.35;
                      box-shadow: 0 14px 34px -10px rgba(6, 30, 22, .55), 0 2px 6px rgba(6, 30, 22, .18); }
        .toast-item.success { background: #0B4D3C; }
        .toast-item.error { background: #8E2222; }
        .ti-ico { flex-shrink: 0; width: 28px; height: 28px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; background: rgba(255,255,255,.18); }
        .toast-item.success .ti-ico { background: #5EBFA0; color: #0B4D3C; }
        .ti-text { flex: 1; min-width: 0; overflow-wrap: anywhere; }
        .ti-undo { flex-shrink: 0; border: 0; border-radius: 10px; padding: 8px 12px; min-height: 36px; background: rgba(255,255,255,.16); color: #fff;
                   font: inherit; font-size: 14px; font-weight: 800; cursor: pointer; }
        .ti-undo:hover { background: rgba(255,255,255,.26); }
        .ti-x { flex-shrink: 0; width: 36px; height: 36px; border: 0; border-radius: 50%; background: transparent; color: rgba(255,255,255,.8);
                display: inline-flex; align-items: center; justify-content: center; cursor: pointer; }
        .ti-x:hover { background: rgba(255,255,255,.12); color: #fff; }
        .ti-enter { transition: opacity .2s ease-out, transform .25s cubic-bezier(.2,.8,.2,1); }
        .ti-leave { transition: opacity .18s ease-in, transform .18s ease-in; }
        .ti-from { opacity: 0; transform: translateY(14px) scale(.98); }
        @media (prefers-reduced-motion: reduce) { .ti-enter, .ti-leave { transition: none; } }
    </style>
    <script>
        document.addEventListener('alpine:init', function () {
            var KEY = 'me-toasts-seen';
            var seen = [], pageSeen = [];
            try { seen = JSON.parse(sessionStorage.getItem(KEY) || '[]'); } catch (e) {}
            Alpine.store('toasts', {
                items: [],
                push: function (t, wire) {
                    // Déjà montré (même message pendant l'action suivante, ou page rechargée) : on ne le répète pas
                    if (!t || !t.text || seen.indexOf(t.id) !== -1 || pageSeen.indexOf(t.id) !== -1) return;
                    pageSeen.push(t.id);
                    if (t.persist) {
                        seen.push(t.id);
                        if (seen.length > 50) seen = seen.slice(-50);
                        try { sessionStorage.setItem(KEY, JSON.stringify(seen)); } catch (e) {}
                    }

                    var self = this;
                    var item = { key: t.id + '-' + Date.now(), type: t.type, text: t.text, undo: t.undo || null, wire: wire || null, show: true };
                    this.items.push(item);
                    if (this.items.length > 3) this.close(this.items[0].key);
                    // Un succès part tout seul ; une erreur reste jusqu'à ce qu'on la ferme
                    if (t.type === 'success') setTimeout(function () { self.close(item.key); }, item.undo ? 7000 : 4000);
                },
                close: function (key) {
                    var self = this;
                    var item = this.items.find(function (i) { return i.key === key; });
                    if (!item || !item.show) return;
                    item.show = false;
                    setTimeout(function () { self.items = self.items.filter(function (i) { return i.key !== key; }); }, 220);
                },
                undo: function (t) {
                    if (t.wire && t.undo) t.wire.call(t.undo.call, ...(t.undo.args || []));
                    this.close(t.key);
                },
            });
        });
    </script>

    @include('partials.money-input-script')
    @include('partials.avatar-picker-script')
    @include('partials.product-icons')
    {{-- Service client WhatsApp : patron et gérant seulement, jamais sur les écrans de service --}}
    @php
        $waUser = auth()->user();
        $waShow = $waUser && ! $waUser->isPlatformAdmin() && in_array($waUser->role, ['owner', 'manager'], true)
            && ! request()->routeIs('orders.new', 'counter', 'payment.take', 'payment.success', 'tables.index');
    @endphp
    @if ($waShow)
        @include('partials.whatsapp-fab', ['mode' => 'quiet', 'message' => 'Bonjour, je suis ' . trim($waUser->first_name . ' ' . $waUser->last_name)
            . ', ' . ($waUser->role === 'owner' ? 'patron' : 'gérant') . ' de « ' . ($waUser->currentRestaurant()?->name ?? '') . " ». J'ai besoin d'aide avec Maquis Express."])
    @endif
    @include('partials.tap-feedback')
    @include('partials.offline-banner')
    @include('partials.confirm')
    @livewireScripts
</body>
</html>