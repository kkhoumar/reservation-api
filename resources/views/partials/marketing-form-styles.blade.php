{{-- Styles communs : demande de démo et essai gratuit (classe .demo) --}}
<style>
    .demo { display: grid; grid-template-columns: 0.95fr 1.05fr; gap: 48px; align-items: start; padding: 48px 0 72px; }
    .demo .eyebrow { display: inline-block; background: rgba(193,84,30,0.1); color: var(--color-accent); font-size: 12px; font-weight: 700; padding: 6px 14px; border-radius: 999px; }
    .demo h1 { font-size: 36px; font-weight: 900; line-height: 1.1; margin: 16px 0 14px; letter-spacing: -0.03em; }
    .demo .intro { font-size: 16px; color: var(--color-text-secondary); line-height: 1.6; margin: 0 0 28px; }
    .demo .steps { display: flex; flex-direction: column; gap: 18px; margin-bottom: 28px; }
    .demo .step { display: flex; gap: 14px; align-items: flex-start; }
    .demo .step .n { flex-shrink: 0; width: 34px; height: 34px; border-radius: 50%; background: var(--color-primary); color: white; display: flex; align-items: center; justify-content: center; font-weight: 800; }
    .demo .step strong { display: block; font-size: 15px; }
    .demo .step span { font-size: 14px; color: var(--color-text-secondary); line-height: 1.5; }
    .demo .reassure { background: white; border: 1px solid var(--color-border); border-radius: 14px; padding: 16px 18px; font-size: 14px; line-height: 1.9; }
    .demo .reassure div::before { content: ''; display: inline-block; width: 15px; height: 15px; margin-right: 8px; vertical-align: -2px; background: no-repeat center/15px url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%235EBFA0' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M20 6 9 17l-5-5'/%3E%3C/svg%3E"); color: var(--color-primary-300); font-weight: 800; }

    .demo .form-card { background: white; border: 1px solid var(--color-border); border-radius: 20px; padding: 28px; box-shadow: 0 24px 48px rgba(11,77,60,0.10); }
    .demo .form-card h2 { font-size: 22px; margin: 0 0 4px; }
    .demo .field { margin-bottom: 14px; }
    .demo label { display: block; font-size: 13px; font-weight: 700; margin-bottom: 6px; }
    .demo label .opt { font-weight: 500; color: var(--color-text-secondary); }
    .demo input, .demo select, .demo textarea {
        width: 100%; font-family: inherit; font-size: 15px; padding: 12px 14px;
        border: 1px solid var(--color-border); border-radius: 10px; background: #fff; color: var(--color-text);
    }
    .demo textarea { resize: vertical; min-height: 70px; }
    .demo input:focus, .demo select:focus, .demo textarea:focus { outline: none; border-color: var(--color-accent); box-shadow: 0 0 0 3px rgba(193,84,30,0.12); }
    .demo .row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    /* Prénom et nom : courts, ils restent côte à côte même sur téléphone */
    .demo .row-2.names { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
    @media (max-width: 330px) { .demo .row-2.names { grid-template-columns: minmax(0, 1fr); } }
    .demo .chips { display: flex; flex-wrap: wrap; gap: 8px; }
    .demo .chip { border: 1px solid var(--color-border); background: white; border-radius: 999px; padding: 8px 14px; font-size: 14px; font-weight: 600; cursor: pointer; font-family: inherit; color: var(--color-text); }
    .demo .chip.on { background: var(--color-primary); border-color: var(--color-primary); color: white; }
    .demo .error { color: var(--color-danger); font-size: 13px; margin-top: 5px; }
    .demo .submit { width: 100%; background: var(--color-accent); color: white; border: none; border-radius: 12px; padding: 15px; font-size: 16px; font-weight: 800; font-family: inherit; cursor: pointer; margin-top: 6px; }
    .demo .submit:disabled { opacity: .6; }
    .demo .small { font-size: 12px; color: var(--color-text-secondary); line-height: 1.5; margin: 12px 0 0; }

    .demo .done { text-align: center; padding: 12px 4px; }
    .demo .done .ok { width: 64px; height: 64px; border-radius: 50%; background: rgba(94,191,160,0.18); color: var(--color-primary); font-size: 30px; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; }

    @media (max-width: 900px) {
        .demo { grid-template-columns: 1fr; gap: 28px; padding-top: 28px; }
        .demo .form-card { order: -1; }
        .demo h1 { font-size: 28px; }
    }
    @media (max-width: 520px) {
        .demo .row-2 { grid-template-columns: 1fr; }
        .demo .form-card { padding: 20px; }
    }
</style>
