<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<style>
    .pd-breadcrumb { font-size: .8rem; }
    .pd-breadcrumb a { color: #64748b; text-decoration: none; font-weight: 600; }
    .pd-breadcrumb a:hover { color: #0057A6; }
    .pd-breadcrumb .active { color: #0f172a; font-weight: 700; }
    .pd-breadcrumb .sep { color: #cbd5e1; margin: 0 6px; }

    .card-modern { border: 1px solid #e2e8f0; border-radius: 16px !important; box-shadow: 0 8px 24px rgba(0,0,0,.04) !important; background: #fff; }
    .btn-rounded { border-radius: 30px !important; }
    .btn { transition: all .18s ease; }
    .btn:hover { transform: translateY(-1px); }

    /* Profile hero */
    .hero-profile {
        background: linear-gradient(120deg, #0b3d6e 0%, #0057A6 55%, #0284c7 100%);
        border-radius: 18px; padding: 26px; color: #fff;
        position: relative; overflow: hidden;
        box-shadow: 0 12px 30px rgba(0,87,166,.25);
    }
    .hero-profile::before {
        content: ""; position: absolute; width: 280px; height: 280px; right: -70px; top: -90px;
        background: radial-gradient(circle, rgba(255,255,255,.16) 0%, rgba(255,255,255,0) 65%);
        border-radius: 50%; pointer-events: none;
    }
    .profile-photo {
        width: 92px; height: 92px; border-radius: 26px; flex-shrink: 0;
        display: inline-flex; align-items: center; justify-content: center;
        font-size: 1.9rem; font-weight: 800; color: #fff;
        background: rgba(255,255,255,.18); border: 2px solid rgba(255,255,255,.45);
        backdrop-filter: blur(6px); box-shadow: 0 8px 20px rgba(0,0,0,.18);
        object-fit: cover; aspect-ratio: 1 / 1;
    }
    .profile-nama { font-size: 1.5rem; font-weight: 800; color: #fff; margin-bottom: 2px; line-height: 1.2; }
    .profile-nik { font-family: 'SFMono-Regular', Consolas, Menlo, monospace; font-weight: 700; color: #dbeafe; font-size: 1rem; letter-spacing: .5px; }
    .hero-pill {
        display: inline-flex; align-items: center; gap: 6px;
        background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.25);
        color: #fff; border-radius: 30px; padding: 7px 13px; font-size: .8rem; font-weight: 600;
        backdrop-filter: blur(6px);
    }
    .badge-active { background: #22c55e; color: #fff; border-radius: 30px; padding: 5px 12px; font-size: .75rem; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; }
    .badge-active .dot { width: 8px; height: 8px; border-radius: 50%; background: #fff; animation: pulse 1.6s infinite; }
    @keyframes pulse { 0%,100% { opacity: 1; } 50% { opacity: .4; } }
    .btn-copy-light { background: rgba(255,255,255,.16); border: 1px solid rgba(255,255,255,.3); color: #fff; border-radius: 30px; font-size: .75rem; font-weight: 600; padding: 3px 10px; }
    .btn-copy-light:hover { background: rgba(255,255,255,.28); color: #fff; }

    /* Quick info */
    .quick-card { border: 1px solid #e2e8f0; border-radius: 14px; background: #fff; padding: 14px 16px; display: flex; align-items: center; gap: 12px; height: 100%; box-shadow: 0 4px 12px rgba(0,0,0,.03); transition: all .18s ease; }
    .quick-card:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(0,0,0,.06); border-color: #cbd5e1; }
    .quick-icon { width: 44px; height: 44px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; }
    .quick-label { font-size: .7rem; text-transform: uppercase; letter-spacing: .6px; color: #64748b; font-weight: 700; }
    .quick-value { font-size: .98rem; font-weight: 800; color: #0f172a; }

    /* Info grid */
    .section-title-wrap { display: flex; align-items: center; gap: 10px; margin-bottom: 16px; padding-bottom: 10px; border-bottom: 1px solid #f1f5f9; }
    .section-title-wrap h6 { font-size: .95rem; font-weight: 700; color: #1e293b; margin-bottom: 0; }
    .section-icon { width: 34px; height: 34px; border-radius: 10px; background: #eff6ff; color: #0057A6; display: inline-flex; align-items: center; justify-content: center; font-size: 17px; flex-shrink: 0; }
    .info-box { display: flex; align-items: flex-start; gap: 12px; padding: 13px 15px; border: 1px solid #f1f5f9; border-radius: 12px; background: #fbfdff; height: 100%; transition: all .18s ease; }
    .info-box:hover { background: #fff; border-color: #cbd5e1; box-shadow: 0 4px 12px rgba(0,0,0,.04); transform: translateY(-1px); }
    .info-box-icon { width: 36px; height: 36px; border-radius: 10px; background: #eff6ff; color: #0057A6; display: inline-flex; align-items: center; justify-content: center; font-size: 17px; flex-shrink: 0; }
    .info-box-icon.danger { background: #fef2f2; color: #dc2626; }
    .info-box-icon.success { background: #f0fdf4; color: #16a34a; }
    .info-box-icon.warning { background: #fffbeb; color: #d97706; }
    .info-box-label { font-size: .7rem; text-transform: uppercase; letter-spacing: .5px; color: #64748b; font-weight: 700; margin-bottom: 2px; }
    .info-box-val { font-size: .92rem; color: #0f172a; font-weight: 600; word-break: break-word; }

    .member-item { padding: 12px 14px; border: 1px solid #f1f5f9; border-radius: 12px; background: #fff; transition: all .18s ease; }
    .member-item:hover { border-color: #bfdbfe; background: #f8fbff; transform: translateY(-1px); box-shadow: 0 6px 16px rgba(0,87,166,.07); }
    .member-item-avatar { width: 38px; height: 38px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 14px; font-weight: 800; background: #eff6ff; color: #0057A6; flex-shrink: 0; }

    @media (max-width: 576px) {
        .hero-profile { padding: 20px 18px; }
        .profile-photo { width: 72px; height: 72px; border-radius: 20px; font-size: 1.5rem; }
        .profile-nama { font-size: 1.2rem; }
    }
</style>
