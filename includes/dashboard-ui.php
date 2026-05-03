<?php
// Shared dashboard UI components for PalmPay-style mobile fintech theme
// Usage: include this file, then call dashboardHeader(), dashboardCSS(), dashboardBottomNav(), dashboardFooterJS()

function dashboardCSS($activeNav = 'home') {
?>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
        :root{
            --bg:#F7F8FC;--card:#fff;--green:#00C853;--green-dark:#00A544;
            --green-grad:linear-gradient(135deg,#00C853 0%,#00E676 50%,#69F0AE 100%);
            --navy:#0B0F3B;--text:#1A1D3F;--text-sec:#6B7280;--text-m:#9CA3AF;--border:#ECEDF3;
            --indigo:#6366F1;--amber:#F59E0B;--red:#EF4444;--blue:#3B82F6;--purple:#8B5CF6;
            --shadow:0 2px 12px rgba(0,0,0,.06);--shadow-lg:0 8px 32px rgba(0,0,0,.1);
            --r:16px;--r-sm:12px;--r-lg:20px;
            --font:'Inter',-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;
        }
        html{font-size:16px;scroll-behavior:smooth}
        body{font-family:var(--font);background:var(--bg);color:var(--text);-webkit-font-smoothing:antialiased;min-height:100vh;padding-bottom:80px;overflow-x:hidden}
        .app{max-width:480px;margin:0 auto;position:relative}

        /* Header */
        .app-header{display:flex;align-items:center;justify-content:space-between;padding:1rem 1.25rem .75rem}
        .header-left{display:flex;align-items:center;gap:.5rem}
        .back-btn{width:36px;height:36px;border-radius:50%;border:1.5px solid var(--border);background:var(--card);display:flex;align-items:center;justify-content:center;color:var(--text-sec);text-decoration:none;transition:all .2s}
        .back-btn:hover{border-color:#ccc;background:var(--bg);color:var(--text)}
        .back-btn svg{width:18px;height:18px}
        .page-title{font-size:1.05rem;font-weight:700;color:var(--text);letter-spacing:-.02em}
        .header-right{display:flex;align-items:center;gap:.5rem}
        .hdr-btn{width:36px;height:36px;border-radius:50%;border:1.5px solid var(--border);background:var(--card);display:flex;align-items:center;justify-content:center;cursor:pointer;color:var(--text-sec);transition:all .2s;text-decoration:none}
        .hdr-btn:hover{border-color:#ccc;background:var(--bg);color:var(--text)}
        .hdr-btn svg{width:18px;height:18px}

        /* Alerts */
        .alert{margin:.5rem 1.25rem;padding:.65rem 1rem;border-radius:var(--r-sm);font-size:.78rem;line-height:1.4;animation:slideDown .3s ease}
        .alert ul{padding-left:1rem;list-style:disc}
        .alert-danger{background:#FEF2F2;color:var(--red);border:1px solid rgba(239,68,68,.15)}
        .alert-success{background:#ECFDF5;color:var(--green-dark);border:1px solid rgba(0,200,83,.15)}
        .alert-info{background:#EEF2FF;color:var(--indigo);border:1px solid rgba(99,102,241,.15)}
        .alert-warning{background:#FFF7ED;color:var(--amber);border:1px solid rgba(245,158,11,.15)}
        @keyframes slideDown{from{opacity:0;transform:translateY(-8px)}to{opacity:1;transform:translateY(0)}}

        /* Section */
        .section{margin:0 1.25rem 1.5rem}
        .section-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:.85rem}
        .section-title{font-size:.95rem;font-weight:700;color:var(--text);letter-spacing:-.01em}
        .section-link{font-size:.75rem;font-weight:600;color:var(--green-dark);text-decoration:none}

        /* Info Strip */
        .info-strip{margin:0 1.25rem 1rem;background:var(--card);border-radius:var(--r-sm);padding:.85rem 1rem;display:flex;align-items:center;justify-content:space-between;box-shadow:var(--shadow);border:1px solid var(--border)}
        .info-strip-left{display:flex;align-items:center;gap:.6rem}
        .info-strip-icon{width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
        .info-strip-icon svg{width:18px;height:18px;stroke:currentColor;fill:none;stroke-width:2}
        .info-strip-icon.green{background:#ECFDF5;color:var(--green-dark)}
        .info-strip-icon.blue{background:#EEF2FF;color:var(--blue)}
        .info-strip-icon.amber{background:#FFF7ED;color:var(--amber)}
        .info-lbl{font-size:.68rem;color:var(--text-m);font-weight:500}
        .info-val{font-size:.88rem;font-weight:700;color:var(--text)}

        /* Form Card */
        .form-card{margin:0 1.25rem 1.5rem;background:var(--card);border-radius:var(--r);padding:1.25rem;box-shadow:var(--shadow);border:1px solid var(--border)}
        .form-group{margin-bottom:1rem}
        .form-label{display:block;font-size:.75rem;font-weight:600;color:var(--text);margin-bottom:.3rem}
        .form-input,.form-select{width:100%;padding:.7rem .9rem;background:var(--bg);border:1.5px solid var(--border);border-radius:var(--r-sm);color:var(--text);font-size:.85rem;font-family:var(--font);transition:all .2s;outline:none;-webkit-appearance:none}
        .form-select{background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%239CA3AF' stroke-width='2.5' stroke-linecap='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right .85rem center;padding-right:2.25rem}
        .form-input:focus,.form-select:focus{border-color:var(--green);background:var(--card);box-shadow:0 0 0 3px rgba(0,200,83,.1)}
        .form-input::placeholder{color:var(--text-m)}
        textarea.form-input{resize:vertical;min-height:80px}
        .input-wrap{position:relative}
        .eye-toggle{position:absolute;right:.7rem;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--text-m);padding:2px;display:flex}
        .eye-toggle svg{width:16px;height:16px}

        /* Submit Button */
        .btn-submit{width:100%;padding:.8rem;background:var(--green-grad);color:#fff;border:none;border-radius:var(--r-sm);font-size:.85rem;font-weight:700;font-family:var(--font);cursor:pointer;transition:all .2s;box-shadow:0 4px 16px rgba(0,200,83,.25)}
        .btn-submit:hover{transform:translateY(-1px);box-shadow:0 6px 24px rgba(0,200,83,.3)}
        .btn-submit:disabled{opacity:.6;transform:none;cursor:not-allowed}
        .btn-sm{padding:.45rem .85rem;font-size:.72rem;border-radius:8px;font-weight:600;font-family:var(--font);cursor:pointer;border:none;text-decoration:none;display:inline-flex;align-items:center;gap:.3rem;transition:all .2s}
        .btn-green{background:var(--green-grad);color:#fff;box-shadow:0 2px 8px rgba(0,200,83,.2)}

        /* Transaction Cards */
        .txn-list{display:flex;flex-direction:column;gap:.5rem}
        .txn-card{background:var(--card);border-radius:var(--r-sm);padding:.85rem 1rem;display:flex;align-items:center;gap:.75rem;box-shadow:var(--shadow);border:1px solid var(--border);transition:all .2s}
        .txn-card:hover{box-shadow:var(--shadow-lg);transform:translateY(-1px)}
        .txn-icon{width:40px;height:40px;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
        .txn-icon svg{width:18px;height:18px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
        .txn-icon.blue{background:#EEF2FF;color:var(--blue)}
        .txn-icon.green{background:#ECFDF5;color:var(--green-dark)}
        .txn-icon.amber{background:#FFF7ED;color:var(--amber)}
        .txn-icon.red{background:#FEF2F2;color:var(--red)}
        .txn-icon.purple{background:#F3E8FF;color:var(--purple)}
        .txn-info{flex:1;min-width:0}
        .txn-ref{font-size:.78rem;font-weight:600;color:var(--text);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .txn-meta{font-size:.65rem;color:var(--text-m);margin-top:.15rem;display:flex;align-items:center;gap:.35rem;flex-wrap:wrap}
        .txn-badge{font-size:.58rem;font-weight:700;padding:.12rem .35rem;border-radius:4px;text-transform:uppercase;white-space:nowrap}
        .txn-badge.pending,.txn-badge.processing{background:#FFF7ED;color:var(--amber)}
        .txn-badge.done,.txn-badge.success,.txn-badge.credit{background:#ECFDF5;color:var(--green-dark)}
        .txn-badge.failed{background:#FEF2F2;color:var(--red)}
        .txn-badge.info{background:#EEF2FF;color:var(--indigo)}
        .txn-badge.debit{background:#FEF2F2;color:var(--red)}
        .txn-right{text-align:right;flex-shrink:0}
        .txn-amount{font-size:.8rem;font-weight:700;color:var(--text)}
        .txn-amount.credit{color:var(--green-dark)}
        .txn-amount.debit{color:var(--red)}
        .txn-date{font-size:.6rem;color:var(--text-m);margin-top:.15rem}
        .txn-sub{font-size:.65rem;color:var(--text-m);margin-top:.1rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}

        .empty-state{text-align:center;padding:2.5rem 1rem;color:var(--text-m);font-size:.82rem}
        .empty-icon{width:56px;height:56px;margin:0 auto .85rem;border-radius:50%;background:var(--bg);display:flex;align-items:center;justify-content:center;color:var(--text-m)}
        .empty-icon svg{width:24px;height:24px;stroke:currentColor;fill:none;stroke-width:1.5}

        /* VA Card */
        .va-card{margin:0 1.25rem 1rem;background:linear-gradient(135deg,var(--navy) 0%,#1E2356 100%);border-radius:var(--r);padding:1.25rem;position:relative;overflow:hidden;box-shadow:0 4px 16px rgba(11,15,59,.2)}
        .va-card::before{content:'';position:absolute;top:-30%;right:-10%;width:120px;height:120px;border-radius:50%;background:rgba(99,102,241,.1)}
        .va-title{font-size:.78rem;color:rgba(255,255,255,.6);font-weight:500;margin-bottom:.85rem;position:relative;z-index:1}
        .va-row{display:flex;align-items:center;justify-content:space-between;padding:.5rem 0;border-bottom:1px solid rgba(255,255,255,.06);position:relative;z-index:1}
        .va-row:last-child{border-bottom:none}
        .va-lbl{font-size:.68rem;color:rgba(255,255,255,.45);font-weight:500}
        .va-val{font-size:.82rem;font-weight:600;color:#fff}
        .va-badge{font-size:.6rem;font-weight:700;padding:.15rem .4rem;border-radius:4px;background:rgba(0,200,83,.2);color:#69F0AE}
        .va-note{margin-top:.75rem;padding:.6rem .75rem;background:rgba(255,255,255,.05);border-radius:8px;font-size:.7rem;color:rgba(255,255,255,.55);line-height:1.4;position:relative;z-index:1}
        .va-copy-btn{background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.15);border-radius:6px;padding:.25rem .55rem;font-size:.62rem;font-weight:600;color:rgba(255,255,255,.7);cursor:pointer;font-family:var(--font);transition:all .2s;display:flex;align-items:center;gap:.25rem}
        .va-copy-btn:hover{background:rgba(255,255,255,.2);color:#fff}
        .va-copy-btn svg{width:12px;height:12px}

        /* Pricing Grid */
        .price-grid{display:grid;grid-template-columns:1fr 1fr;gap:.5rem;margin:0 1.25rem 1.5rem}
        .price-card{background:var(--card);border-radius:var(--r-sm);padding:.85rem;box-shadow:var(--shadow);border:1px solid var(--border);text-align:center;transition:all .2s}
        .price-card:hover{box-shadow:var(--shadow-lg);transform:translateY(-1px)}
        .price-label{font-size:.68rem;color:var(--text-m);font-weight:500;margin-bottom:.2rem}
        .price-method{font-size:.55rem;font-weight:600;padding:.1rem .3rem;border-radius:3px;background:#EEF2FF;color:var(--indigo);display:inline-block;margin-bottom:.3rem}
        .price-val{font-size:.95rem;font-weight:800;color:var(--text)}

        /* Wallet Balance Card (green gradient) */
        .bal-card{margin:.5rem 1.25rem 1rem;background:var(--green-grad);border-radius:var(--r-lg);padding:1.35rem;position:relative;overflow:hidden;box-shadow:0 8px 32px rgba(0,200,83,.25)}
        .bal-card::before{content:'';position:absolute;top:-40%;right:-20%;width:180px;height:180px;border-radius:50%;background:rgba(255,255,255,.1);pointer-events:none}
        .bal-label{font-size:.72rem;color:rgba(255,255,255,.8);font-weight:500;position:relative;z-index:1}
        .bal-amount{font-size:1.75rem;font-weight:900;color:#fff;letter-spacing:-.03em;position:relative;z-index:1;margin:.2rem 0;text-shadow:0 2px 8px rgba(0,0,0,.1)}
        .bal-sub{font-size:.68rem;color:rgba(255,255,255,.6);font-weight:500;position:relative;z-index:1}
        .bal-btn{display:inline-flex;align-items:center;gap:.35rem;margin-top:.85rem;padding:.55rem 1rem;background:#fff;color:var(--green-dark);border-radius:8px;font-size:.75rem;font-weight:700;text-decoration:none;position:relative;z-index:1;box-shadow:0 2px 8px rgba(0,0,0,.1);transition:all .2s;border:none;font-family:var(--font);cursor:pointer}
        .bal-btn:hover{transform:translateY(-1px);box-shadow:0 4px 16px rgba(0,0,0,.15)}
        .bal-btn svg{width:14px;height:14px}

        /* Result Card */
        .result-card{background:var(--card);border-radius:var(--r-sm);padding:1rem;box-shadow:var(--shadow);border:1px solid var(--border);margin-bottom:.5rem;transition:all .2s}
        .result-card:hover{box-shadow:var(--shadow-lg)}
        .result-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:.5rem}
        .result-ref{font-size:.8rem;font-weight:700;color:var(--text)}
        .result-type{font-size:.6rem;font-weight:700;padding:.12rem .35rem;border-radius:4px;background:#EEF2FF;color:var(--indigo);text-transform:uppercase}
        .result-body{font-size:.75rem;color:var(--text-sec);line-height:1.5;margin-bottom:.5rem}
        .result-foot{display:flex;align-items:center;justify-content:space-between}
        .result-date{font-size:.62rem;color:var(--text-m)}
        .result-dl{font-size:.68rem;font-weight:600;color:var(--green-dark);text-decoration:none;display:flex;align-items:center;gap:.2rem}
        .result-dl svg{width:14px;height:14px}

        /* Bottom Navigation */
        .bottom-nav{position:fixed;bottom:0;left:50%;transform:translateX(-50%);width:100%;max-width:480px;background:var(--card);border-top:1px solid var(--border);display:flex;align-items:center;justify-content:space-around;padding:.5rem 0 calc(.5rem + env(safe-area-inset-bottom));z-index:100;box-shadow:0 -4px 20px rgba(0,0,0,.05)}
        .nav-item{display:flex;flex-direction:column;align-items:center;gap:.2rem;text-decoration:none;color:var(--text-m);padding:.35rem .75rem;border-radius:var(--r-sm);transition:all .2s}
        .nav-item svg{width:22px;height:22px;stroke:currentColor;fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;transition:all .2s}
        .nav-item span{font-size:.6rem;font-weight:600}
        .nav-item.active{color:var(--green-dark)}
        .nav-item.active svg{stroke:var(--green-dark);stroke-width:2.2}
        .nav-item:hover{color:var(--text)}
        .nav-center{width:48px;height:48px;border-radius:50%;background:var(--green-grad);display:flex;align-items:center;justify-content:center;color:#fff;box-shadow:0 4px 16px rgba(0,200,83,.3);margin-top:-20px;border:3px solid var(--card);transition:transform .2s;text-decoration:none}
        .nav-center:hover{transform:scale(1.08)}
        .nav-center svg{width:22px;height:22px;stroke:#fff;fill:none;stroke-width:2.5}

        /* Desktop Sidebar */
        .desk-sidebar{display:none}

        /* Copy Toast */
        .copy-toast{position:fixed;top:1.5rem;left:50%;transform:translateX(-50%) translateY(-60px);background:var(--navy);color:#fff;padding:.55rem 1.25rem;border-radius:20px;font-size:.78rem;font-weight:600;z-index:9999;transition:transform .3s ease;pointer-events:none;box-shadow:var(--shadow-lg)}
        .copy-toast.show{transform:translateX(-50%) translateY(0)}

        /* Separator */
        .sep{height:1px;background:var(--border);margin:0 1.25rem 1rem}

        /* Tablet */
        @media(min-width:481px) and (max-width:899px){
            body{background:#ECEDF3}
            .app{margin-top:1rem;margin-bottom:1rem;background:var(--bg);border-radius:var(--r-lg);box-shadow:var(--shadow-lg);min-height:calc(100vh - 2rem);padding-bottom:80px;max-width:600px}
            .bottom-nav{max-width:600px;border-radius:0 0 var(--r-lg) var(--r-lg)}
        }

        /* Desktop: sidebar + wide layout */
        @media(min-width:900px){
            body{background:#ECEDF3}
            .desk-wrapper{display:flex;min-height:100vh}
            .desk-sidebar{display:flex;flex-direction:column;width:240px;background:var(--navy);color:#fff;position:fixed;top:0;left:0;bottom:0;z-index:200;padding:1.5rem 0}
            .desk-sidebar .ds-logo{padding:0 1.25rem .75rem;font-size:1.25rem;font-weight:800;color:#fff;letter-spacing:-.02em;border-bottom:1px solid rgba(255,255,255,.08);margin-bottom:.75rem;display:block;text-decoration:none}
            .desk-sidebar .ds-logo em{font-style:normal;color:var(--green)}
            .desk-sidebar .ds-nav{flex:1;padding:0 .75rem;display:flex;flex-direction:column;gap:2px}
            .desk-sidebar .ds-link{display:flex;align-items:center;gap:.6rem;padding:.65rem 1rem;border-radius:var(--r-sm);color:rgba(255,255,255,.55);font-size:.85rem;font-weight:500;text-decoration:none;transition:all .2s}
            .desk-sidebar .ds-link:hover{background:rgba(255,255,255,.06);color:#fff}
            .desk-sidebar .ds-link.active{background:rgba(0,200,83,.15);color:var(--green)}
            .desk-sidebar .ds-link svg{width:18px;height:18px;stroke:currentColor;fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;flex-shrink:0}
            .desk-sidebar .ds-spacer{flex:1}
            .desk-sidebar .ds-logout{color:rgba(255,255,255,.4)}
            .desk-sidebar .ds-logout:hover{background:rgba(239,68,68,.1);color:#EF4444}

            .app{max-width:none;margin:0;margin-left:240px;border-radius:0;box-shadow:none;min-height:100vh;padding-bottom:2rem;background:var(--bg)}
            .app-header{padding:1.25rem 2rem .75rem}
            .section{margin:0 2rem 1.5rem}
            .form-card{margin:0 2rem 1.5rem}
            .alert{margin:.5rem 2rem}
            .info-strip{margin:0 2rem 1rem}
            .va-card{margin:0 2rem 1rem}
            .bal-card{margin:.5rem 2rem 1rem}
            .txn-list{margin:0}
            .sep{margin:0 2rem 1rem}
            .price-grid{margin:0 2rem 1.5rem}

            .bottom-nav{display:none}
        }

        @keyframes fadeUp{from{opacity:0;transform:translateY(12px)}to{opacity:1;transform:translateY(0)}}
        .animate{animation:fadeUp .4s ease forwards;opacity:0}
        .d1{animation-delay:.05s}.d2{animation-delay:.1s}.d3{animation-delay:.15s}.d4{animation-delay:.2s}.d5{animation-delay:.25s}
    </style>
<?php
}

function dashboardHeader($title, $user) {
    $firstName = explode(' ', $user['full_name'])[0];
?>
    <header class="app-header animate d1">
        <div class="header-left">
            <a href="/dashboard/index.php" class="back-btn" aria-label="Back">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
            </a>
            <span class="page-title"><?= sanitize($title) ?></span>
        </div>
        <div class="header-right">
            <a href="/dashboard/profile.php" class="hdr-btn" aria-label="Profile">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            </a>
        </div>
    </header>
<?php
}

function dashboardBottomNav($active = '') {
?>
    <!-- Desktop Sidebar -->
    <aside class="desk-sidebar">
        <a href="/dashboard/index.php" class="ds-logo">Instant<em>IPE</em></a>
        <nav class="ds-nav">
            <a href="/dashboard/index.php" class="ds-link <?= $active === 'home' ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                Dashboard
            </a>
            <a href="/dashboard/wallet.php" class="ds-link <?= $active === 'wallet' ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                Wallet
            </a>
            <a href="/dashboard/nin-submission.php" class="ds-link <?= $active === 'nin' ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                NIN Slips
            </a>
            <a href="/dashboard/ipe-submission.php" class="ds-link <?= $active === 'ipe' ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                IPE Clearance
            </a>
            <a href="/dashboard/validation-submission.php" class="ds-link <?= $active === 'validation' ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                Validation
            </a>
            <a href="/dashboard/results.php" class="ds-link <?= $active === 'results' ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                Results
            </a>
            <a href="/dashboard/transactions.php" class="ds-link <?= $active === 'history' ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                Transactions
            </a>
            <a href="/dashboard/profile.php" class="ds-link <?= $active === 'profile' ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                Profile
            </a>
            <div class="ds-spacer"></div>
            <a href="/logout.php" class="ds-link ds-logout">
                <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Logout
            </a>
        </nav>
    </aside>

    <!-- Mobile Bottom Nav -->
    <nav class="bottom-nav">
        <a href="/dashboard/index.php" class="nav-item <?= $active === 'home' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
            <span>Home</span>
        </a>
        <a href="/dashboard/transactions.php" class="nav-item <?= $active === 'history' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
            <span>History</span>
        </a>
        <a href="/dashboard/wallet.php" class="nav-center" aria-label="Add Money">
            <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        </a>
        <a href="/dashboard/results.php" class="nav-item <?= $active === 'results' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
            <span>Results</span>
        </a>
        <a href="/dashboard/profile.php" class="nav-item <?= $active === 'profile' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            <span>Profile</span>
        </a>
    </nav>
<?php
}

function dashboardAlerts($flash, $errors = []) {
    if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : sanitize($flash['type']) ?>"><?= sanitize($flash['message']) ?></div>
    <?php endif;
    if (!empty($errors)): ?>
        <div class="alert alert-danger"><ul><?php foreach ($errors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?></ul></div>
    <?php endif;
}

function dashboardFooterJS() {
?>
<script>
(function(){
    document.querySelectorAll('.alert').forEach(function(a){
        setTimeout(function(){a.style.transition='opacity .3s ease,transform .3s ease';a.style.opacity='0';a.style.transform='translateY(-6px)';setTimeout(function(){a.remove()},300)},5000);
    });
})();
</script>
<?php
}
