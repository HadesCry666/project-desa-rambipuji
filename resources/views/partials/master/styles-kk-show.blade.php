<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<style>
    .kk-breadcrumb { font-size: .8rem; }
    .kk-breadcrumb a { color: #64748b; text-decoration: none; font-weight: 600; }
    .kk-breadcrumb a:hover { color: #0057A6; }
    .kk-breadcrumb .active { color: #0f172a; font-weight: 700; }
    .kk-breadcrumb .sep { color: #cbd5e1; margin: 0 6px; }

    .card-modern {
        border: 1px solid #e2e8f0;
        border-radius: 16px !important;
        box-shadow: 0 8px 24px rgba(0,0,0,.04) !important;
        background: #fff;
    }
    .btn-rounded { border-radius: 30px !important; }
    .btn { transition: all .18s ease; }
    .btn:hover { transform: translateY(-1px); }

    /* Hero */
    .hero-kk {
        background: linear-gradient(120deg, #0b3d6e 0%, #0057A6 55%, #0284c7 100%);
        border-radius: 18px;
        padding: 26px 26px;
        color: #fff;
        position: relative;
        overflow: hidden;
        box-shadow: 0 12px 30px rgba(0,87,166,.25);
    }
    .hero-kk::before {
        content: ""; position: absolute; width: 280px; height: 280px; right: -70px; top: -90px;
        background: radial-gradient(circle, rgba(255,255,255,.16) 0%, rgba(255,255,255,0) 65%);
        border-radius: 50%; pointer-events: none;
    }
    .hero-kk::after {
        content: ""; position: absolute; width: 180px; height: 180px; right: 120px; bottom: -90px;
        background: radial-gradient(circle, rgba(255,255,255,.10) 0%, rgba(255,255,255,0) 65%);
        border-radius: 50%; pointer-events: none;
    }
    .hero-kk-icon {
        width: 62px; height: 62px; border-radius: 16px;
        background: rgba(255,255,255,.16); border: 1px solid rgba(255,255,255,.28);
        backdrop-filter: blur(6px);
        display: inline-flex; align-items: center; justify-content: center;
        font-size: 30px; color: #fff; flex-shrink: 0;
    }
    .hero-kk-eyebrow { font-size: .74rem; letter-spacing: 1.4px; font-weight: 700; color: #bfdbfe; text-transform: uppercase; }
    .hero-kk-number { font-size: 1.7rem; font-weight: 800; letter-spacing: 1px; font-family: 'SFMono-Regular', Consolas, Menlo, monospace; }
    .hero-pill {
        display: inline-flex; align-items: center; gap: 6px;
        background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.25);
        color: #fff; border-radius: 30px; padding: 7px 13px; font-size: .8rem; font-weight: 600;
        backdrop-filter: blur(6px); transition: background .18s ease;
    }
    .hero-pill:hover { background: rgba(255,255,255,.22); }
    .btn-copy-light {
        background: rgba(255,255,255,.16); border: 1px solid rgba(255,255,255,.3);
        color: #fff; border-radius: 30px; font-size: .75rem; font-weight: 600; padding: 3px 10px;
    }
    .btn-copy-light:hover { background: rgba(255,255,255,.28); color: #fff; }

    /* Summary mini cards */
    .sum-card {
        border: 1px solid #e2e8f0; border-radius: 14px; background: #fff;
        padding: 14px 16px; display: flex; align-items: center; gap: 12px; height: 100%;
        box-shadow: 0 4px 12px rgba(0,0,0,.03); transition: all .18s ease;
    }
    .sum-card:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(0,0,0,.06); border-color: #cbd5e1; }
    .sum-icon { width: 44px; height: 44px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; }
    .sum-label { font-size: .7rem; text-transform: uppercase; letter-spacing: .6px; color: #64748b; font-weight: 700; }
    .sum-value { font-size: 1.02rem; font-weight: 800; color: #0f172a; line-height: 1.2; }
    .sum-sub { font-size: .76rem; color: #64748b; font-weight: 500; }

    /* Info grid */
    .section-title-wrap { display: flex; align-items: center; gap: 10px; margin-bottom: 16px; padding-bottom: 10px; border-bottom: 1px solid #f1f5f9; }
    .section-title-wrap h6 { font-size: .95rem; font-weight: 700; color: #1e293b; margin-bottom: 0; }
    .section-icon { width: 34px; height: 34px; border-radius: 10px; background: #eff6ff; color: #0057A6; display: inline-flex; align-items: center; justify-content: center; font-size: 17px; }
    .info-box { display: flex; align-items: flex-start; gap: 12px; padding: 14px; border: 1px solid #f1f5f9; border-radius: 12px; background: #fbfdff; height: 100%; transition: all .18s ease; }
    .info-box:hover { background: #fff; border-color: #cbd5e1; box-shadow: 0 4px 12px rgba(0,0,0,.04); transform: translateY(-1px); }
    .info-box-icon { width: 36px; height: 36px; border-radius: 10px; background: #eff6ff; color: #0057A6; display: inline-flex; align-items: center; justify-content: center; font-size: 17px; flex-shrink: 0; }
    .info-box-label { font-size: .7rem; text-transform: uppercase; letter-spacing: .5px; color: #64748b; font-weight: 700; margin-bottom: 2px; }
    .info-box-val { font-size: .92rem; color: #0f172a; font-weight: 600; word-break: break-word; }

    /* Member cards */
    .member-card {
        border: 1px solid #eef2f7; border-radius: 14px; background: #fff;
        padding: 14px 16px; display: flex; align-items: center; gap: 14px;
        transition: all .18s ease;
    }
    .member-card:hover { border-color: #bfdbfe; background: #f8fbff; box-shadow: 0 6px 18px rgba(0,87,166,.08); transform: translateY(-1px); }
    .member-avatar { width: 48px; height: 48px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1rem; flex-shrink: 0; border: 2px solid #fff; box-shadow: 0 4px 10px rgba(0,0,0,.08); }
    .member-avatar-l { background: #e0f2fe; color: #0369a1; }
    .member-avatar-p { background: #fce7f3; color: #be185d; }
    .member-avatar-d { background: #f1f5f9; color: #475569; }
    .member-name { font-weight: 700; color: #0f172a; font-size: .95rem; }
    .member-meta { font-size: .78rem; color: #64748b; }
    .member-meta code { color: #0057A6; font-weight: 700; }

    .badge-status-kepala { background: #0057A6; color: #fff; font-weight: 600; padding: 5px 11px; border-radius: 20px; font-size: .74rem; }
    .badge-status-istri { background: #fce7f3; color: #9d174d; font-weight: 600; padding: 5px 11px; border-radius: 20px; border: 1px solid #fbcfe8; font-size: .74rem; }
    .badge-status-anak { background: #dcfce7; color: #15803d; font-weight: 600; padding: 5px 11px; border-radius: 20px; border: 1px solid #bbf7d0; font-size: .74rem; }
    .badge-status-lain { background: #f1f5f9; color: #475569; font-weight: 600; padding: 5px 11px; border-radius: 20px; border: 1px solid #e2e8f0; font-size: .74rem; }

    .btn-action-pill { border-radius: 20px !important; font-size: .78rem; font-weight: 600; padding: 5px 12px; display: inline-flex; align-items: center; gap: 4px; }
    .icon-btn { width: 32px; height: 32px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; transition: all .18s ease; }
    .icon-btn:hover { transform: translateY(-1px); }

    .empty-state { text-align: center; padding: 44px 20px; }
    .empty-icon { width: 76px; height: 76px; border-radius: 22px; background: #f1f5f9; color: #94a3b8; display: inline-flex; align-items: center; justify-content: center; font-size: 34px; margin-bottom: 14px; }

    @media (max-width: 576px) {
        .hero-kk { padding: 20px 18px; }
        .hero-kk-number { font-size: 1.25rem; }
        .member-card { flex-direction: column; align-items: flex-start; }
        .member-card .member-actions { width: 100%; justify-content: flex-start !important; }
    }
</style>
