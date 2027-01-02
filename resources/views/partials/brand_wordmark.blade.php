<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@600;700;800;900&display=swap" rel="stylesheet">

<style>
    .jv-wordmark-box {
        width: 100%;
        text-align: center;
        margin-bottom: 14px;
        padding: 2px 0 6px;
        font-family: 'Noto Sans Devanagari', sans-serif;
        overflow: visible;
    }

    .jv-wordmark-row {
        display: inline-flex;
        align-items: flex-start;
        justify-content: center;
        gap: clamp(6px, 1.5vw, 12px);
        max-width: 100%;
        overflow: visible;
    }

    .jv-janki,
    .jv-villa {
        font-size: clamp(2rem, 7.5vw, 2.85rem);
        font-weight: 900;
        letter-spacing: -0.5px;
        line-height: 1.35;
        padding: 0.12em 2px 0;
        display: inline-block;
    }

    .jv-janki {
        color: #0b132b;
    }

    .jv-villa-col {
        display: inline-flex;
        flex-direction: column;
        align-items: flex-start;
    }

    .jv-villa {
        background: linear-gradient(135deg, #b45309 0%, #d4af37 55%, #92400e 100%);
        -webkit-background-clip: text;
        background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    /* H2O ke '2' ki tarah 'विला' ke start se bilkul niche */
    .jv-sub-tagline {
        font-size: clamp(0.62rem, 2.2vw, 0.78rem);
        font-weight: 700;
        color: #475569;
        margin-top: -0.35em;
        letter-spacing: 0.2px;
        white-space: nowrap;
    }
</style>

<div class="jv-wordmark-box">
    <div class="jv-wordmark-row">
        <span class="jv-janki">जानकी</span>
        <span class="jv-villa-col">
            <span class="jv-villa">विला</span>
            <span class="jv-sub-tagline">विला मतलब जानकी विला</span>
        </span>
    </div>
</div>
