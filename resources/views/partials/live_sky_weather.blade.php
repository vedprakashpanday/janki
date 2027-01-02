<style>
    /* Fog / Mist Layer */
    .fog-layer {
        position: fixed;
        inset: 0;
        z-index: 3;
        pointer-events: none;
        opacity: 0;
        transition: opacity 1.5s ease;
        background:
            radial-gradient(ellipse at 20% 80%, rgba(226, 232, 240, 0.45) 0%, transparent 60%),
            radial-gradient(ellipse at 80% 70%, rgba(203, 213, 225, 0.40) 0%, transparent 65%),
            linear-gradient(to top, rgba(226, 232, 240, 0.55) 0%, rgba(226, 232, 240, 0.15) 45%, transparent 100%);
        animation: fogDrift 18s ease-in-out infinite alternate;
    }

    body.weather-fog .fog-layer {
        opacity: 1;
    }

    @keyframes fogDrift {
        0% { transform: translateX(-3%) scale(1.02); }
        100% { transform: translateX(3%) scale(1.06); }
    }

    /* Rain Layer */
    .rain-layer {
        position: fixed;
        inset: 0;
        z-index: 3;
        pointer-events: none;
        opacity: 0;
        transition: opacity 1.2s ease;
        background-image: repeating-linear-gradient(
            105deg,
            transparent 0px,
            transparent 18px,
            rgba(255, 255, 255, 0.16) 19px,
            transparent 20px
        );
        background-size: 40px 120px;
        animation: rainFall 0.65s linear infinite;
    }

    body.weather-rain .rain-layer {
        opacity: 0.75;
    }

    @keyframes rainFall {
        0% { background-position: 0 0; }
        100% { background-position: -25px 120px; }
    }

    /* Real SVG Moon Container */
    .celestial-moon {
        background: none !important;
        box-shadow: none !important;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .celestial-moon::after {
        display: none !important;
    }

    .celestial-moon svg {
        width: 100%;
        height: 100%;
        filter: drop-shadow(0 0 18px rgba(226, 232, 240, 0.65));
    }

        /* ==========================================
       ENHANCED MOON GLOW & GLASSMORPHISM CARDS
    ========================================== */
    .celestial-moon {
        width: 120px !important;
        height: 120px !important;
        z-index: 1;
    }

    .celestial-moon svg {
        width: 100%;
        height: 100%;
        filter: drop-shadow(0 0 28px rgba(255, 255, 255, 1))
                drop-shadow(0 0 65px rgba(226, 232, 240, 0.8)) !important;
    }

    .auth-wrapper {
        background: rgba(11, 19, 43, 0.10) !important;
        backdrop-filter: blur(4px) !important;
        -webkit-backdrop-filter: blur(4px) !important;
        border: 1px solid rgba(255, 255, 255, 0.32) !important;
    }

    .brand-panel {
        background: linear-gradient(155deg, rgba(11, 19, 43, 0.36), rgba(22, 33, 62, 0.26)) !important;
        backdrop-filter: blur(3px) !important;
        -webkit-backdrop-filter: blur(3px) !important;
    }

    .form-panel {
        background: rgba(255, 255, 255, 0.60) !important;
        backdrop-filter: blur(5px) !important;
        -webkit-backdrop-filter: blur(5px) !important;
    }


    /* Inputs, OTP boxes & Tracker ko bilkul crisp aur readable rakhein */
    .form-panel .clean-input,
    .form-panel .input-group-custom,
    .form-panel .otp-digit-box,
    .form-panel .step-tracker,
    .form-panel .device-option-card {
        background: rgba(255, 255, 255, 0.95) !important;
        border-color: rgba(15, 23, 42, 0.2) !important;
    }

    .form-panel .clean-input:focus,
    .form-panel .input-group-custom:focus-within,
    .form-panel .otp-digit-box:focus {
        background: #ffffff !important;
    }

    .form-panel .field-label,
    .form-panel .form-label,
    .form-panel .auth-title,
    .form-panel .section-title {
        color: #0b132b !important;
    }

    .form-panel .auth-subtitle,
    .form-panel .section-subtitle,
    .form-panel .helper-caption {
        color: #1e293b !important;
    }

    /* ==========================================
       PHOTO ADJUST CONTROLS: DEFAULT HIDDEN + TOP-RIGHT EYE TOGGLE
    ========================================== */
    .photo-adjust-bar,
    .photo-save-status {
        display: none !important;
    }

    .photo-controls-open .photo-adjust-bar {
        display: flex !important;
    }

    .photo-controls-open .photo-save-status {
        display: block !important;
    }

        .profile-spotlight-card,
    .mobile-profile-card {
        position: relative !important;
    }

    .photo-eye-toggle-btn {
        position: absolute;
        top: 10px;
        right: 10px;
        z-index: 20;
        width: 30px;
        height: 30px;
        border-radius: 50%;
        border: 1px solid rgba(212, 175, 55, 0.75);
        background: rgba(11, 19, 43, 0.78);
        color: #f5d76e;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        cursor: pointer;
        backdrop-filter: blur(4px);
        transition: all 0.2s ease;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.35);
    }


    .photo-eye-toggle-btn:hover {
        background: rgba(11, 19, 43, 0.95);
        color: #ffffff;
        transform: scale(1.06);
    }




</style>

<!-- Weather Effect Layers -->
<div class="fog-layer"></div>
<div class="rain-layer"></div>

<script>
(function initLiveWeatherSky() {
    const DEFAULT_LAT = 25.5941;
    const DEFAULT_LON = 85.1376;
    const CACHE_KEY   = 'jv_live_weather_cache_v2';
    const GPS_KEY     = 'jv_last_gps_coords_v1';
    const CACHE_TTL   = 15 * 60 * 1000; // 15 minutes

    let activeWeatherData = null;
    let isUpdatingFromWeather = false;

    // 1. Exact Moon Phase Calculator (0 = New Moon, 0.5 = Full Moon)
    function getMoonPhaseInfo(date = new Date()) {
        const synodicMonth = 29.53058867;
        const knownNewMoon = new Date(Date.UTC(2000, 0, 6, 18, 14, 0));
        const diffDays = (date.getTime() - knownNewMoon.getTime()) / 86400000;
        const phase = ((diffDays % synodicMonth) + synodicMonth) % synodicMonth / synodicMonth;

        let name = 'New Moon';
        let visible = true;
        if (phase < 0.03 || phase > 0.97) { name = 'New Moon'; visible = false; }
        else if (phase < 0.22) name = 'Waxing Crescent';
        else if (phase < 0.28) name = 'First Quarter';
        else if (phase < 0.47) name = 'Waxing Gibbous';
        else if (phase < 0.53) name = 'Full Moon';
        else if (phase < 0.72) name = 'Waning Gibbous';
        else if (phase < 0.78) name = 'Last Quarter';
        else name = 'Waning Crescent';

        return { phase, name, visible };
    }

    // 2. Render Exact Moon Shape as SVG
    function renderMoonSvg(phase) {
        const r = 40, cx = 44, cy = 44;
        const cosP = Math.cos(phase * 2 * Math.PI);
        const rx = Math.abs(cosP) * r;
        const isWaxing = phase <= 0.5;
        const sweepOuter = isWaxing ? 1 : 0;
        const sweepInner = (phase < 0.25 || (phase > 0.5 && phase < 0.75)) ? (isWaxing ? 0 : 1) : (isWaxing ? 1 : 0);

        const litPath = `M ${cx} ${cy - r} A ${r} ${r} 0 0 ${sweepOuter} ${cx} ${cy + r} A ${rx} ${r} 0 0 ${sweepInner} ${cx} ${cy - r} Z`;

        return `
            <svg viewBox="0 0 88 88" xmlns="http://www.w3.org/2000/svg">
                <circle cx="${cx}" cy="${cy}" r="${r}" fill="#1e293b" opacity="0.45" />
                <path d="${litPath}" fill="#f8fafc" />
            </svg>
        `;
    }

    // 3. Apply Weather + Exact Sunrise/Sunset + Moon Phase to Sky
    function applyWeatherToSky(weather) {
        if (!weather) return;
        activeWeatherData = weather;
        isUpdatingFromWeather = true;

        try {
            const now = new Date();
            const body = document.body;
            const sun = document.getElementById('celestialSun');
            const moon = document.getElementById('celestialMoon');
            const cloudsLayer = document.querySelector('.clouds-layer');
            const clockText = document.getElementById('liveClockText');
            const skyIcon = document.getElementById('skyIcon');

            if (!sun || !moon) return;

            const sunrise = weather?.daily?.sunrise?.[0] ? new Date(weather.daily.sunrise[0]) : null;
            const sunset  = weather?.daily?.sunset?.[0]  ? new Date(weather.daily.sunset[0])  : null;

            const nowMs = now.getTime();
            const srMs  = sunrise ? sunrise.getTime() : new Date(now).setHours(6, 15, 0, 0);
            const ssMs  = sunset  ? sunset.getTime()  : new Date(now).setHours(17, 45, 0, 0);
            const windowMs = 45 * 60 * 1000;

            const temp = weather?.current?.temperature_2m !== undefined ? Math.round(weather.current.temperature_2m) + '°C' : '';
            const cloudCover = weather?.current?.cloud_cover ?? 20;
            const wCode = weather?.current?.weather_code ?? 0;

            const isFog  = (wCode === 45 || wCode === 48);
            const isRain = (wCode >= 51 && wCode <= 67) || (wCode >= 80 && wCode <= 82) || (wCode >= 95);

            body.classList.toggle('weather-fog', isFog);
            body.classList.toggle('weather-rain', isRain);

            if (cloudsLayer) {
                const cloudOpacity = Math.min(0.92, Math.max(0.05, cloudCover / 100));
                cloudsLayer.style.opacity = cloudCover < 15 ? '0.05' : cloudOpacity.toFixed(2);
            }

            let weatherLabel = 'Clear';
            if (isRain) weatherLabel = 'Rainy';
            else if (isFog) weatherLabel = 'Foggy';
            else if (cloudCover >= 70) weatherLabel = 'Cloudy';
            else if (cloudCover >= 30) weatherLabel = 'Partly Cloudy';

            body.classList.remove('theme-sunrise', 'theme-day', 'theme-sunset', 'theme-night');
            const formattedTime = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

            if (nowMs >= (srMs - windowMs) && nowMs <= (srMs + windowMs)) {
                body.classList.add('theme-sunrise');
                const p = (nowMs - (srMs - windowMs)) / (2 * windowMs);
                sun.style.left = (12 + p * 14) + '%';
                sun.style.top  = (76 - p * 32) + '%';
                if (skyIcon) skyIcon.className = 'fas fa-cloud-sun text-warning';
                if (clockText) clockText.textContent = `${formattedTime} • ${temp} ${weatherLabel}`;
            } else if (nowMs > (srMs + windowMs) && nowMs < (ssMs - windowMs)) {
                body.classList.add('theme-day');
                const p = (nowMs - srMs) / Math.max(1, (ssMs - srMs));
                const arcY = 44 - Math.sin(p * Math.PI) * 30;
                sun.style.left = (20 + p * 60) + '%';
                sun.style.top  = arcY + '%';
                if (skyIcon) skyIcon.className = isFog ? 'fas fa-smog text-light' : (isRain ? 'fas fa-cloud-rain text-info' : 'fas fa-sun text-warning');
                if (clockText) clockText.textContent = `${formattedTime} • ${temp} ${weatherLabel}`;
            } else if (nowMs >= (ssMs - windowMs) && nowMs <= (ssMs + windowMs)) {
                body.classList.add('theme-sunset');
                const p = (nowMs - (ssMs - windowMs)) / (2 * windowMs);
                sun.style.left = (74 + p * 14) + '%';
                sun.style.top  = (44 + p * 32) + '%';
                if (skyIcon) skyIcon.className = 'fas fa-sun text-danger';
                if (clockText) clockText.textContent = `${formattedTime} • ${temp} ${weatherLabel}`;
            } else {
                body.classList.add('theme-night');
                const moonInfo = getMoonPhaseInfo(now);

                if (moonInfo.visible) {
                    moon.innerHTML = renderMoonSvg(moonInfo.phase);
                    moon.style.opacity = isFog ? '0.35' : '1';
                    const hr = now.getHours() + now.getMinutes() / 60;
                    const nightHr = hr >= 18 ? (hr - 18) : (hr + 6);
                    const p = Math.min(1, Math.max(0, nightHr / 12));
                    moon.style.left = (16 + p * 68) + '%';
                    moon.style.top  = (40 - Math.sin(p * Math.PI) * 24) + '%';
                } else {
                    moon.innerHTML = '';
                    moon.style.opacity = '0';
                }

                if (skyIcon) skyIcon.className = isFog ? 'fas fa-smog text-light' : (isRain ? 'fas fa-cloud-moon-rain text-info' : 'fas fa-moon text-info');
                if (clockText) clockText.textContent = `${formattedTime} • ${temp} ${weatherLabel} • ${moonInfo.name}`;
            }
        } finally {
            setTimeout(() => { isUpdatingFromWeather = false; }, 50);
        }
    }

    // 4. Guard: Agar purana fallback interval clockText ko overwrite kare toh turant live weather wapas lagaye
    const clockEl = document.getElementById('liveClockText');
    if (clockEl && window.MutationObserver) {
        const observer = new MutationObserver(() => {
            if (!isUpdatingFromWeather && activeWeatherData) {
                applyWeatherToSky(activeWeatherData);
            }
        });
        observer.observe(clockEl, { childList: true, characterData: true, subtree: true });
    }

    // 5. Fetch Live Weather (Location-aware cache, bina refresh ke turant update)
    async function fetchLiveWeather(lat, lon, forceFetch = false) {
        const numLat = parseFloat(lat);
        const numLon = parseFloat(lon);

        try {
            if (!forceFetch) {
                const cachedRaw = localStorage.getItem(CACHE_KEY);
                if (cachedRaw) {
                    const cached = JSON.parse(cachedRaw);
                    const sameArea = cached &&
                        Math.abs((cached.lat ?? 0) - numLat) < 0.05 &&
                        Math.abs((cached.lon ?? 0) - numLon) < 0.05;

                    if (sameArea && (Date.now() - cached.ts) < CACHE_TTL && cached.data) {
                        applyWeatherToSky(cached.data);
                        return;
                    }
                }
            }

            const url = `https://api.open-meteo.com/v1/forecast?latitude=${numLat.toFixed(4)}&longitude=${numLon.toFixed(4)}&current=temperature_2m,cloud_cover,weather_code,is_day&daily=sunrise,sunset&timezone=auto&forecast_days=1`;
            const res = await fetch(url, { cache: 'no-store' });
            if (!res.ok) return;
            const data = await res.json();

            localStorage.setItem(CACHE_KEY, JSON.stringify({
                ts: Date.now(),
                lat: numLat,
                lon: numLon,
                data
            }));
            applyWeatherToSky(data);
        } catch (e) {
            // Network fail hone par agar purana cache hai toh wahi dikhaye
            try {
                const fallbackCache = JSON.parse(localStorage.getItem(CACHE_KEY) || 'null');
                if (fallbackCache && fallbackCache.data) applyWeatherToSky(fallbackCache.data);
            } catch (_) {}
        }
    }

    // 6. Boot Sequence: Instant cached/last-GPS render -> Live GPS fetch -> Auto-refresh every 15s
    let initialLat = DEFAULT_LAT;
    let initialLon = DEFAULT_LON;
    try {
        const savedGps = JSON.parse(localStorage.getItem(GPS_KEY) || 'null');
        if (savedGps && savedGps.lat && savedGps.lon) {
            initialLat = savedGps.lat;
            initialLon = savedGps.lon;
        }
        const instantCache = JSON.parse(localStorage.getItem(CACHE_KEY) || 'null');
        if (instantCache && instantCache.data) {
            applyWeatherToSky(instantCache.data);
        }
    } catch (_) {}

    // Live fetch with saved/default coords immediately
    fetchLiveWeather(initialLat, initialLon, false);

    // Get real browser GPS (when allowed) and update live without refresh
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                const lat = pos.coords.latitude;
                const lon = pos.coords.longitude;
                localStorage.setItem(GPS_KEY, JSON.stringify({ lat, lon }));
                fetchLiveWeather(lat, lon, false);
            },
            () => {},
            { enableHighAccuracy: false, timeout: 8000, maximumAge: 300000 }
        );
    }

    // Keep time + sun/moon position updated every 15s using live weather data
    setInterval(() => {
        if (activeWeatherData) applyWeatherToSky(activeWeatherData);
    }, 15000);
})();

        // ==========================================
    // TOP-RIGHT EYE BUTTON ON OUTER PROFILE CARD
    // ==========================================
    function initPhotoEyeToggle() {
        document.querySelectorAll('.profile-spotlight-card, .mobile-profile-card').forEach((card) => {
            if (card.querySelector('.photo-eye-toggle-btn')) return;

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'photo-eye-toggle-btn';
            btn.title = 'Show / Hide Photo Adjust Controls';
            btn.innerHTML = '<i class="fas fa-eye"></i>';

            ['mousedown', 'touchstart'].forEach((evt) => {
                btn.addEventListener(evt, (e) => e.stopPropagation());
            });

            btn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();

                const isOpen = card.classList.toggle('photo-controls-open');
                const icon = btn.querySelector('i');
                if (icon) {
                    icon.className = isOpen ? 'fas fa-eye-slash' : 'fas fa-eye';
                }
            });

            card.appendChild(btn);
        });
    }


    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPhotoEyeToggle);
    } else {
        initPhotoEyeToggle();
    }

</script>
