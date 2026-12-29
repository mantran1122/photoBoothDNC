/**
 * Korean Minimalist Photobooth Kiosk Logic (Vietnamese Edition)
 * Zero external dependencies — 100% offline-capable.
 */
(function () {
    'use strict';

    const CSS_FILTERS = {
        plain: 'none',
        'soft-cream': 'brightness(1.07) contrast(0.95) sepia(0.08) saturate(0.96)',
        'korean-warm': 'brightness(1.06) contrast(0.97) sepia(0.14) saturate(1.05)',
        'peach-glow': 'brightness(1.08) contrast(0.95) hue-rotate(-8deg) saturate(1.08)',
        'mono-film': 'grayscale(1) contrast(1.12) brightness(1.03)',
        'cool-mist': 'brightness(1.05) contrast(0.98) hue-rotate(8deg) saturate(0.88)',
        'vintage-cafe': 'sepia(0.28) contrast(0.95) brightness(1.02) saturate(0.9)',
        grayscale: 'grayscale(1)',
        antique: 'sepia(0.35) contrast(1.08)',
        retro: 'sepia(0.25) saturate(1.15)',
        pink: 'hue-rotate(-20deg) saturate(1.18)',
        summer: 'brightness(1.08) saturate(1.22)',
        vintage: 'sepia(0.32) contrast(0.92)',
        washed: 'brightness(1.12) contrast(0.84) saturate(0.8)',
        'sepia-light': 'sepia(0.45)',
        'sepia-dark': 'sepia(0.8) brightness(0.88)',
        negate: 'invert(1)'
    };

    const state = {
        boot: null,
        selectedCategory: 'all',
        selectedLayout: 'strip-4',
        selectedFrame: '',
        selectedFilter: 'plain',
        copies: 1,
        sessionId: '',
        shotIndex: 0,
        capturedThumbs: [],
        demoMode: false,
        stream: null,
        busy: false,
        composing: false,
        countdownTimer: null,
        autoAdvanceTimer: null,
        autoResetTimer: null,
        autoResetLeft: 60,
        autoResetPaused: false,
        soundEnabled: localStorage.getItem('pb_sound') !== '0',
        autoShoot: localStorage.getItem('pb_auto_shoot') !== '0',
        audioCtx: null,
        resultFilename: '',
        resultDownloadUrl: '',
        resultQrUrl: ''
    };

    const $ = (id) => document.getElementById(id);

    function escapeHtml(val) {
        return String(val == null ? '' : val)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function getDemoImageUrl(index) {
        const list = (state.boot && Array.isArray(state.boot.demo_images) && state.boot.demo_images.length)
            ? state.boot.demo_images
            : ['resources/img/demo/seal-station-norddeich-01.jpg'];
        return list[Math.abs(index) % list.length];
    }

    function playTone(freq, durationMs, volume = 0.08, type = 'sine') {
        if (!state.soundEnabled) return;
        try {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;
            if (!state.audioCtx) state.audioCtx = new Ctx();
            if (state.audioCtx.state === 'suspended') state.audioCtx.resume().catch(() => {});
            const osc = state.audioCtx.createOscillator();
            const gain = state.audioCtx.createGain();
            osc.type = type;
            osc.frequency.value = freq;
            gain.gain.setValueAtTime(volume, state.audioCtx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, state.audioCtx.currentTime + durationMs / 1000);
            osc.connect(gain);
            gain.connect(state.audioCtx.destination);
            osc.start();
            osc.stop(state.audioCtx.currentTime + durationMs / 1000);
        } catch (err) {
            // Audio optional on locked kiosks
        }
    }

    function playShutterSound() {
        playTone(880, 55, 0.09, 'triangle');
        setTimeout(() => playTone(320, 90, 0.08, 'sine'), 40);
    }

    function updateToggleButtonsUI() {
        const icon = $('soundIcon');
        const btnSound = $('btnSoundToggle');
        if (icon && btnSound) {
            icon.className = state.soundEnabled ? 'fa fa-volume-up' : 'fa fa-volume-off';
            btnSound.classList.toggle('is-muted', !state.soundEnabled);
        }
        const btnAuto = $('btnAutoShootToggle');
        const lblAuto = $('autoShootLabel');
        if (btnAuto && lblAuto) {
            btnAuto.classList.toggle('is-active', state.autoShoot);
            lblAuto.textContent = state.autoShoot ? 'Tự chụp: Bật' : 'Tự chụp: Tắt';
        }
    }

    function clearAutoAdvance() {
        if (state.autoAdvanceTimer) {
            clearInterval(state.autoAdvanceTimer);
            state.autoAdvanceTimer = null;
        }
    }

    function getActiveStageId() {
        const active = document.querySelector('.k-stage.k-stage--active');
        return active ? active.id : '';
    }

    function formatVnd(n) {
        return Number(n || 0).toLocaleString('vi-VN') + '₫';
    }

    function showToast(msg, ms = 3200) {
        const el = $('kToast');
        el.textContent = msg;
        el.hidden = false;
        clearTimeout(showToast._t);
        showToast._t = setTimeout(() => { el.hidden = true; }, ms);
    }

    function logClientEvent(category, message, level = 'info') {
        const fd = new FormData();
        fd.append('action', 'log_event');
        fd.append('category', category);
        fd.append('message', message);
        fd.append('level', level);
        fetch('api/studio.php', { method: 'POST', body: fd }).catch(() => {});
    }

    function switchStage(stageId) {
        document.querySelectorAll('.k-stage').forEach((s) => s.classList.remove('k-stage--active'));
        const target = $(stageId);
        if (target) target.classList.add('k-stage--active');
        if (stageId !== 'stageResult') stopAutoReset();
    }

    function updateOnlineStatus() {
        $('offlineBadge').hidden = navigator.onLine !== false;
    }

    function getCurrentLayout() {
        if (!state.boot) return null;
        return state.boot.layouts.find((l) => l.code === state.selectedLayout) || state.boot.layouts[0] || null;
    }

    function getFramesForLayout(layoutCode) {
        if (!state.boot) return [];
        return state.boot.frames.filter((f) => f.layout_group === 'all' || f.layout_group === layoutCode);
    }

    function isFreeMode() {
        return Boolean(state.boot && state.boot.settings && state.boot.settings.free_mode);
    }

    function updatePriceUI() {
        const layout = getCurrentLayout();
        if (!layout) return;
        const free = isFreeMode();
        const extra = free ? 0 : (state.boot.settings.extra_print_price || 0);
        const total = free ? 0 : (layout.price + Math.max(0, state.copies - 1) * extra);
        $('setupTotalPrice').textContent = (free || total === 0) ? 'Miễn phí' : formatVnd(total);
        $('copiesValue').textContent = state.copies;
        const rcv = $('resultCopiesVal');
        if (rcv) rcv.textContent = state.copies;
        $('copiesPriceHint').textContent = free
            ? 'Chọn số bản muốn in (miễn phí)'
            : (extra > 0 ? `+${formatVnd(extra)} / bản thêm` : 'Miễn phí bản thêm');
        $('btnCaptureShotCount').textContent = layout.shots;
        const printerName = (state.boot.settings && state.boot.settings.printer_name) ? state.boot.settings.printer_name : '';
        const dryTag = (state.boot.settings && state.boot.settings.printer_dry_run) ? ' · Test' : '';
        const lbl = $('btnPrintLabel');
        if (lbl) {
            const priceTag = (!free && total > 0) ? ` · ${formatVnd(total)}` : '';
            lbl.textContent = printerName
                ? `In ảnh (${state.copies} bản · ${printerName}${dryTag})`
                : `In ảnh (${state.copies} bản${priceTag})`;
        }
    }

    function renderLayouts() {
        const grid = $('layoutGrid');
        grid.innerHTML = '';
        const list = state.boot.layouts.filter((l) => state.selectedCategory === 'all' || l.category === state.selectedCategory);
        list.forEach((l) => {
            const card = document.createElement('button');
            card.type = 'button';
            card.className = 'k-layout-card' + (l.code === state.selectedLayout ? ' selected' : '');
            const previewCls = l.category === 'strip'
                ? 'k-layout-preview--strip'
                : (l.canvas_w > l.canvas_h ? 'k-layout-preview--4x6-l' : 'k-layout-preview--4x6-p');
            const slotsHtml = (l.preview_slots || [])
                .map(([x, y, w, h]) => `<span class="k-slot-mini" style="left:${x * 100}%;top:${y * 100}%;width:${w * 100}%;height:${h * 100}%"></span>`)
                .join('');
            card.innerHTML = `
                <div class="k-layout-preview ${previewCls}">${slotsHtml}</div>
                <div class="k-layout-name">${escapeHtml(l.name)}</div>
                <div class="k-layout-price">${(isFreeMode() || l.price === 0) ? 'Miễn phí' : formatVnd(l.price)}</div>
            `;
            card.addEventListener('click', () => {
                state.selectedLayout = l.code;
                const frames = getFramesForLayout(l.code);
                if (!frames.some((f) => f.filename === state.selectedFrame)) {
                    state.selectedFrame = frames.length ? frames[0].filename : '';
                }
                renderLayouts();
                renderFrames('frameStrip', false);
                updatePriceUI();
            });
            grid.appendChild(card);
        });
    }

    function renderFrames(containerId, isResult) {
        const wrap = $(containerId);
        wrap.innerHTML = '';
        const frames = getFramesForLayout(state.selectedLayout);

        // Option: No custom PNG frame (clean minimal brand border)
        const noneItem = document.createElement('div');
        noneItem.className = 'k-frame-item' + (state.selectedFrame === '' ? ' selected' : '');
        noneItem.innerHTML = `<div class="k-frame-thumb"><span style="font-size:11px;color:#777;font-weight:600">Tối giản</span></div><div class="k-frame-label">Mặc định</div>`;
        noneItem.addEventListener('click', () => {
            state.selectedFrame = '';
            renderFrames(containerId, isResult);
            if (isResult) recomposeResult();
        });
        wrap.appendChild(noneItem);

        frames.forEach((f) => {
            const item = document.createElement('div');
            item.className = 'k-frame-item' + (state.selectedFrame === f.filename ? ' selected' : '');
            item.innerHTML = `
                <div class="k-frame-thumb"><img src="${escapeHtml(f.url)}" alt="${escapeHtml(f.label)}" loading="lazy" /></div>
                <div class="k-frame-label" title="${escapeHtml(f.label)}">${escapeHtml(f.label)}</div>
            `;
            item.addEventListener('click', () => {
                state.selectedFrame = f.filename;
                renderFrames(containerId, isResult);
                if (isResult) recomposeResult();
            });
            wrap.appendChild(item);
        });
    }

    function renderFilters(containerId, isResult) {
        const wrap = $(containerId);
        wrap.innerHTML = '';
        state.boot.filters.forEach((fl) => {
            const chip = document.createElement('button');
            chip.type = 'button';
            chip.className = 'k-filter-chip' + (state.selectedFilter === fl.id ? ' selected' : '');
            chip.textContent = fl.label;
            chip.addEventListener('click', () => {
                state.selectedFilter = fl.id;
                renderFilters('setupFilterChips', false);
                renderFilters('resultFilterChips', true);
                applyLiveVideoFilter();
                if (isResult) recomposeResult();
            });
            wrap.appendChild(chip);
        });
    }

    function applyLiveVideoFilter() {
        const css = CSS_FILTERS[state.selectedFilter] || 'none';
        $('kVideo').style.filter = css;
        $('kDemoImg').style.filter = css;
        const flObj = state.boot && state.boot.filters.find((f) => f.id === state.selectedFilter);
        $('activeFilterLabel').textContent = flObj ? flObj.label : 'Gốc';
    }

    async function loadBootstrap() {
        const res = await fetch('api/studio.php?action=bootstrap', { cache: 'no-store' });
        const data = await res.json();
        if (!data.ok) throw new Error('Không thể tải cấu hình Photobooth.');
        state.boot = data;

        // Apply branding
        const b = data.branding;
        document.documentElement.style.setProperty('--accent', b.accent_color || '#E86B85');
        document.documentElement.style.setProperty('--bg', b.bg_color || '#FAF7F2');
        document.documentElement.style.setProperty('--card', b.card_color || '#FFFFFF');
        document.documentElement.style.setProperty('--text', b.text_color || '#1E1E24');
        document.title = `${b.name} — Photobooth`;
        $('topBrandName').textContent = b.name;
        $('heroBrandName').textContent = b.name;
        $('heroBrandSub').textContent = b.subtitle || 'Tự động chụp · In lấy liền';
        $('mockBrandFooter').textContent = b.name;
        if (data.settings.privacy_notice) {
            $('heroPrivacyLine').innerHTML = `<i class="fa fa-shield"></i> ${escapeHtml(data.settings.privacy_notice)}`;
            $('qrPrivacyNote').textContent = data.settings.privacy_notice;
        }

        const minPrice = Math.min(...data.layouts.map((l) => l.price));
        $('heroPriceHint').textContent = (data.settings.free_mode || !isFinite(minPrice) || minPrice <= 0)
            ? 'Miễn phí · Chụp & in lấy liền'
            : `Từ ${formatVnd(minPrice)} / lượt`;

        state.selectedLayout = data.layouts.some((l) => l.code === data.settings.default_layout)
            ? data.settings.default_layout
            : (data.layouts[0] ? data.layouts[0].code : 'strip-4');
        state.selectedFilter = data.settings.default_filter || 'plain';
        state.demoMode = Boolean(data.settings.demo_mode);
        $('demoBadge').hidden = !state.demoMode;

        const frames = getFramesForLayout(state.selectedLayout);
        state.selectedFrame = frames.length ? frames[0].filename : '';

        renderLayouts();
        renderFrames('frameStrip', false);
        renderFilters('setupFilterChips', false);
        renderFilters('resultFilterChips', true);
        updatePriceUI();
        applyLiveVideoFilter();
    }

    function stopCameraStream() {
        if (state.stream) {
            state.stream.getTracks().forEach((t) => {
                t.onended = null;
                t.stop();
            });
            state.stream = null;
        }
        $('kVideo').srcObject = null;
    }

    async function startCamera() {
        $('kCamError').hidden = true;
        if (state.demoMode) {
            stopCameraStream();
            $('kVideo').hidden = true;
            $('kDemoPreview').hidden = false;
            $('kDemoImg').src = getDemoImageUrl(state.shotIndex);
            $('camStatusBadge').hidden = true;
            $('demoBadge').hidden = false;
            return true;
        }

        $('kDemoPreview').hidden = true;
        $('kVideo').hidden = false;
        $('demoBadge').hidden = true;

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            showCamError('Trình duyệt hiện tại không hỗ trợ truy cập camera (cần chạy qua localhost hoặc HTTPS).');
            return false;
        }

        const s = state.boot.settings;
        const videoConstraints = {
            width: { ideal: s.video_width || 1280 },
            height: { ideal: s.video_height || 720 }
        };
        if (s.camera_device_id) {
            videoConstraints.deviceId = { ideal: s.camera_device_id };
        }

        try {
            stopCameraStream();
            const stream = await navigator.mediaDevices.getUserMedia({ audio: false, video: videoConstraints });
            state.stream = stream;
            const video = $('kVideo');
            video.srcObject = stream;
            video.classList.remove('flip-horizontal', 'flip-vertical');
            if (s.flip === 'flip-horizontal' || s.flip === 'flip-vertical') {
                video.classList.add(s.flip);
            }
            const track = stream.getVideoTracks()[0];
            if (track) {
                $('camStatusBadge').hidden = false;
                $('camStatusText').textContent = track.label ? track.label.slice(0, 26) : 'Camera sẵn sàng';
                track.onended = () => {
                    showCamError('Camera bị ngắt kết nối đột ngột. Vui lòng kiểm tra cáp USB / HDMI và thử lại.');
                    logClientEvent('camera', 'Camera bị ngắt kết nối trong phiên chụp.', 'error');
                };
            }
            applyLiveVideoFilter();
            return true;
        } catch (err) {
            let msg = 'Không tìm thấy camera hoặc chưa được cấp quyền truy cập.';
            if (err && err.name === 'NotAllowedError') {
                msg = 'Trình duyệt đã chặn quyền truy cập camera. Hãy cấp quyền trong thanh địa chỉ rồi nhấn Thử lại.';
            } else if (err && err.name === 'NotReadableError') {
                msg = 'Camera đang bị ứng dụng khác chiếm dụng (ví dụ OBS, Zoom, Camera app). Hãy đóng ứng dụng đó rồi thử lại.';
            }
            showCamError(msg);
            logClientEvent('camera', 'Lỗi mở camera: ' + (err ? err.message : 'unknown'), 'error');
            return false;
        }
    }

    function showCamError(msg) {
        $('kCamErrorMsg').textContent = msg;
        $('kCamError').hidden = false;
        $('camStatusBadge').hidden = true;
    }

    function renderCaptureProgress() {
        const layout = getCurrentLayout();
        const total = layout ? layout.shots : 4;
        $('shotProgressPill').textContent = `Ảnh ${Math.min(state.shotIndex + 1, total)} / ${total}`;
        $('activeLayoutLabel').textContent = layout ? layout.short_name : '';

        const dots = $('shotDots');
        dots.innerHTML = '';
        for (let i = 0; i < total; i++) {
            const d = document.createElement('span');
            d.className = 'k-dot' + (i < state.shotIndex ? ' done' : (i === state.shotIndex ? ' active' : ''));
            dots.appendChild(d);
        }

        const rail = $('kThumbRail');
        rail.innerHTML = '';
        for (let i = 0; i < total; i++) {
            const slot = document.createElement('div');
            slot.className = 'k-thumb-slot';
            if (state.capturedThumbs[i]) {
                slot.innerHTML = `<img src="${state.capturedThumbs[i]}" alt="Ảnh ${i + 1}" />`;
            } else {
                slot.textContent = i + 1;
            }
            rail.appendChild(slot);
        }
    }

    async function beginCaptureSession() {
        const layout = getCurrentLayout();
        if (!layout) return;
        state.sessionId = Date.now().toString(36) + Math.random().toString(36).slice(2, 7);
        state.shotIndex = 0;
        state.capturedThumbs = [];
        state.resultFilename = '';
        $('kShotPreview').hidden = true;
        $('kCountdownOverlay').hidden = true;
        $('printFeedback').hidden = true;
        renderCaptureProgress();
        switchStage('stageCapture');
        await startCamera();
    }

    function triggerCountdownShot() {
        if (state.busy) return;
        if (!state.demoMode && !state.stream) {
            showToast('Vui lòng kết nối camera hoặc chuyển sang Chế độ Demo.');
            return;
        }
        state.busy = true;
        $('kShotPreview').hidden = true;
        const overlay = $('kCountdownOverlay');
        const numEl = $('kCountdownNum');
        const hintEl = $('kCountdownHint');
        const hints = ['Giữ nguyên nụ cười nhé!', 'Tạo dáng thật tự nhiên!', '3 giây nữa thôi!', 'Chuẩn bị tỏa sáng!'];
        hintEl.textContent = hints[state.shotIndex % hints.length];

        let left = Math.max(2, state.boot.settings.countdown_seconds || 3);
        numEl.textContent = left;
        overlay.hidden = false;
        playTone(620, 90, 0.06);

        clearAutoAdvance();
        clearInterval(state.countdownTimer);
        state.countdownTimer = setInterval(() => {
            left -= 1;
            if (left > 0) {
                numEl.textContent = left;
                playTone(left === 1 ? 820 : 620, 90, 0.07);
            } else {
                clearInterval(state.countdownTimer);
                overlay.hidden = true;
                captureSingleFrame();
            }
        }, 1000);
    }

    async function captureSingleFrame() {
        const flash = $('kFlash');
        flash.classList.add('fire');
        playShutterSound();
        setTimeout(() => flash.classList.remove('fire'), 260);

        const fd = new FormData();
        fd.append('action', 'upload_shot');
        fd.append('session_id', state.sessionId);
        fd.append('shot_index', state.shotIndex);

        let localThumb = '';
        if (state.demoMode) {
            fd.append('demo_mode', '1');
            localThumb = getDemoImageUrl(state.shotIndex);
        } else {
            const video = $('kVideo');
            const canvas = $('kCanvas');
            const w = video.videoWidth || 1280;
            const h = video.videoHeight || 720;
            canvas.width = w;
            canvas.height = h;
            const ctx = canvas.getContext('2d');
            ctx.save();
            const flip = state.boot.settings.flip;
            if (flip === 'flip-horizontal') {
                ctx.translate(w, 0);
                ctx.scale(-1, 1);
            } else if (flip === 'flip-vertical') {
                ctx.translate(0, h);
                ctx.scale(1, -1);
            }
            ctx.drawImage(video, 0, 0, w, h);
            ctx.restore();
            const dataUrl = canvas.toDataURL('image/jpeg', 0.94);
            fd.append('image_data', dataUrl);
            localThumb = dataUrl;
        }

        try {
            const res = await fetch('api/studio.php', { method: 'POST', body: fd });
            const json = await res.json();
            if (!json.ok) {
                throw new Error(json.error || 'Lỗi lưu ảnh chụp.');
            }
            state.capturedThumbs[state.shotIndex] = localThumb;
            renderCaptureProgress();

            const layout = getCurrentLayout();
            const isLast = state.shotIndex + 1 >= layout.shots;
            const baseAcceptText = isLast ? 'Hoàn thiện & Ghép ảnh' : 'Chụp ảnh tiếp';
            $('kShotPreviewImg').src = localThumb;
            $('btnAcceptShotText').textContent = baseAcceptText;
            $('btnRetakeSingle').hidden = !state.boot.settings.allow_retake;
            $('kShotPreview').hidden = false;
            if (state.demoMode) {
                $('kDemoImg').src = getDemoImageUrl(state.shotIndex + 1);
            }

            if (state.autoShoot) {
                clearAutoAdvance();
                let waitSec = Math.max(1, Number(state.boot.settings.continuous_time) || 2);
                $('btnAcceptShotText').textContent = `${baseAcceptText} (${waitSec}s)`;
                state.autoAdvanceTimer = setInterval(() => {
                    waitSec -= 1;
                    if (waitSec > 0) {
                        $('btnAcceptShotText').textContent = `${baseAcceptText} (${waitSec}s)`;
                    } else {
                        clearAutoAdvance();
                        acceptCurrentShot();
                    }
                }, 1000);
            }
        } catch (err) {
            showToast(err.message || 'Không thể lưu ảnh chụp.');
        } finally {
            state.busy = false;
        }
    }

    function acceptCurrentShot() {
        clearAutoAdvance();
        $('kShotPreview').hidden = true;
        const layout = getCurrentLayout();
        if (!layout) return;
        if (state.shotIndex + 1 >= layout.shots) {
            composeSession();
        } else {
            state.shotIndex += 1;
            renderCaptureProgress();
            triggerCountdownShot();
        }
    }

    async function composeSession(existingFile = '') {
        if (state.composing) return;
        state.composing = true;
        if (!existingFile) {
            switchStage('stageProcessing');
        } else {
            $('recomposeOverlay').hidden = false;
        }

        const fd = new FormData();
        fd.append('action', 'compose');
        fd.append('session_id', state.sessionId);
        fd.append('layout_code', state.selectedLayout);
        fd.append('filter', state.selectedFilter);
        fd.append('frame', state.selectedFrame);
        fd.append('copies', state.copies);
        if (existingFile) fd.append('existing_file', existingFile);

        try {
            const res = await fetch('api/studio.php', { method: 'POST', body: fd });
            const json = await res.json();
            if (!json.ok) throw new Error(json.error || 'Không thể ghép ảnh.');

            state.resultFilename = json.filename;
            state.resultDownloadUrl = json.download_url;
            state.resultQrUrl = json.qr_url;

            $('resultImg').src = json.image_url;
            $('btnDownloadDirect').href = `api/download.php?image=${encodeURIComponent(json.filename)}`;
            $('btnShowQr').hidden = !state.boot.settings.qr_enabled;

            if (!existingFile) {
                stopCameraStream();
                $('chkConsentGallery').checked = false;
                renderFrames('resultFrameStrip', true);
                renderFilters('resultFilterChips', true);
                updatePriceUI();
                switchStage('stageResult');
                startAutoReset();

                if (state.boot.settings.auto_print) {
                    setTimeout(() => executePrint(true), state.boot.settings.auto_print_delay || 800);
                }
            }
        } catch (err) {
            showToast(err.message || 'Ghép ảnh thất bại.');
            if (!existingFile) switchStage('stageSetup');
        } finally {
            state.composing = false;
            $('recomposeOverlay').hidden = true;
        }
    }

    function recomposeResult() {
        if (!state.resultFilename) return;
        composeSession(state.resultFilename);
    }

    async function executePrint(isAuto = false) {
        if (!state.resultFilename) return;
        const fb = $('printFeedback');
        const btnPrint = $('btnPrintNow');
        btnPrint.disabled = true;
        fb.classList.remove('is-error');
        fb.textContent = isAuto ? 'Đang tự động gửi lệnh in tới máy in...' : 'Đang kiểm tra máy in và gửi lệnh in thật...';
        fb.hidden = false;

        try {
            const url = `api/print.php?filename=${encodeURIComponent(state.resultFilename)}&copies=${encodeURIComponent(state.copies)}`;
            const res = await fetch(url);
            const json = await res.json();
            if (json.ok) {
                fb.textContent = `✓ ${json.msg}`;
                showToast(json.dry_run ? 'Đã mô phỏng lệnh in (Dry-Run)' : `Đã gửi lệnh in tới ${json.printer || 'máy in'}!`);
            } else {
                fb.classList.add('is-error');
                fb.textContent = `⚠ ${json.msg || 'Không thể in ảnh. Bạn vẫn có thể quét mã QR để tải ảnh về điện thoại.'}`;
                showToast('Máy in chưa sẵn sàng — hãy quét QR tải ảnh.');
            }
        } catch (err) {
            fb.classList.add('is-error');
            fb.textContent = '⚠ Không thể kết nối dịch vụ in. Vui lòng quét mã QR để tải ảnh.';
        } finally {
            btnPrint.disabled = false;
        }
    }

    function openQrModal() {
        if (!state.resultFilename) return;
        state.autoResetPaused = true;
        $('qrModalImg').src = state.resultQrUrl + '&t=' + Date.now();
        const ssid = state.boot.settings.wifi_ssid || 'Wi-Fi cửa hàng';
        const pass = state.boot.settings.wifi_password_hint ? ` · Mật khẩu: ${state.boot.settings.wifi_password_hint}` : '';
        $('qrWifiInfo').textContent = `Wi-Fi: ${ssid}${pass}`;
        $('qrLinkText').textContent = state.resultDownloadUrl;
        $('qrModal').hidden = false;
    }

    function closeQrModal() {
        $('qrModal').hidden = true;
        state.autoResetPaused = false;
    }

    function startAutoReset() {
        stopAutoReset();
        state.autoResetPaused = false;
        state.autoResetLeft = state.boot.settings.auto_reset_seconds || 60;
        $('autoResetSec').textContent = state.autoResetLeft;
        state.autoResetTimer = setInterval(() => {
            if (state.autoResetPaused) return;
            state.autoResetLeft -= 1;
            $('autoResetSec').textContent = Math.max(0, state.autoResetLeft);
            if (state.autoResetLeft <= 0) {
                resetToWelcome();
            }
        }, 1000);
    }

    function stopAutoReset() {
        if (state.autoResetTimer) {
            clearInterval(state.autoResetTimer);
            state.autoResetTimer = null;
        }
    }

    function cleanupCurrentSessionTmp() {
        if (!state.sessionId) return;
        const fd = new FormData();
        fd.append('action', 'cleanup_session');
        fd.append('session_id', state.sessionId);
        fetch('api/studio.php', { method: 'POST', body: fd }).catch(() => {});
    }

    function resetToWelcome() {
        stopAutoReset();
        clearAutoAdvance();
        clearInterval(state.countdownTimer);
        stopCameraStream();
        cleanupCurrentSessionTmp();
        $('qrModal').hidden = true;
        state.autoResetPaused = false;
        state.sessionId = '';
        state.resultFilename = '';
        state.capturedThumbs = [];
        state.shotIndex = 0;
        state.copies = 1;
        state.busy = false;
        state.composing = false;
        updatePriceUI();
        switchStage('stageWelcome');
    }

    function toggleFullscreen() {
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen?.().catch(() => {});
        } else {
            document.exitFullscreen?.().catch(() => {});
        }
    }

    function bindEvents() {
        window.addEventListener('online', updateOnlineStatus);
        window.addEventListener('offline', updateOnlineStatus);

        $('btnSoundToggle').addEventListener('click', () => {
            state.soundEnabled = !state.soundEnabled;
            localStorage.setItem('pb_sound', state.soundEnabled ? '1' : '0');
            updateToggleButtonsUI();
            if (state.soundEnabled) playTone(660, 70, 0.06);
            showToast(state.soundEnabled ? 'Đã bật âm thanh đếm ngược.' : 'Đã tắt âm thanh.');
        });
        $('btnAutoShootToggle').addEventListener('click', () => {
            state.autoShoot = !state.autoShoot;
            localStorage.setItem('pb_auto_shoot', state.autoShoot ? '1' : '0');
            updateToggleButtonsUI();
            if (!state.autoShoot) clearAutoAdvance();
            showToast(state.autoShoot ? 'Đã bật tự động chụp ảnh tiếp theo.' : 'Đã chuyển sang chế độ xác nhận từng tấm.');
        });
        $('btnFullscreen').addEventListener('click', toggleFullscreen);
        $('btnBrandHome').addEventListener('click', resetToWelcome);
        $('btnAdminEntry').addEventListener('click', () => {
            window.location.href = 'admin/studio.php';
        });

        $('btnStartSession').addEventListener('click', () => {
            if (state.boot && state.boot.settings.kiosk_mode && !document.fullscreenElement) {
                document.documentElement.requestFullscreen?.().catch(() => {});
            }
            switchStage('stageSetup');
        });
        $('btnBackToWelcome').addEventListener('click', resetToWelcome);

        document.querySelectorAll('#layoutFilterTabs .k-seg-tab').forEach((tab) => {
            tab.addEventListener('click', () => {
                document.querySelectorAll('#layoutFilterTabs .k-seg-tab').forEach((t) => t.classList.remove('active'));
                tab.classList.add('active');
                state.selectedCategory = tab.dataset.cat;
                renderLayouts();
            });
        });

        const adjustCopies = (delta) => {
            const max = state.boot ? state.boot.settings.max_copies : 5;
            const next = state.copies + delta;
            if (next >= 1 && next <= max) {
                state.copies = next;
                updatePriceUI();
            }
        };
        $('btnCopiesMinus').addEventListener('click', () => adjustCopies(-1));
        $('btnCopiesPlus').addEventListener('click', () => adjustCopies(1));
        $('btnResultCopiesMinus').addEventListener('click', () => adjustCopies(-1));
        $('btnResultCopiesPlus').addEventListener('click', () => adjustCopies(1));

        $('btnGoCapture').addEventListener('click', beginCaptureSession);
        $('btnCancelCapture').addEventListener('click', () => {
            clearAutoAdvance();
            clearInterval(state.countdownTimer);
            stopCameraStream();
            state.busy = false;
            switchStage('stageSetup');
        });

        $('btnStartCountdownShot').addEventListener('click', triggerCountdownShot);
        $('btnRetakeSingle').addEventListener('click', () => {
            clearAutoAdvance();
            $('kShotPreview').hidden = true;
            triggerCountdownShot();
        });
        $('btnAcceptShot').addEventListener('click', acceptCurrentShot);

        $('btnRetryCamera').addEventListener('click', startCamera);
        $('btnSwitchDemo').addEventListener('click', () => {
            state.demoMode = true;
            startCamera();
        });

        $('btnRetakeAll').addEventListener('click', beginCaptureSession);
        $('btnPrintNow').addEventListener('click', () => executePrint(false));
        $('btnShowQr').addEventListener('click', openQrModal);
        $('btnCloseQrModal').addEventListener('click', closeQrModal);
        $('qrModalBackdrop').addEventListener('click', closeQrModal);
        $('btnCopyQrLink').addEventListener('click', async () => {
            if (!state.resultDownloadUrl) return;
            try {
                await navigator.clipboard.writeText(state.resultDownloadUrl);
                showToast('✓ Đã sao chép liên kết tải ảnh!');
            } catch (err) {
                showToast('Không thể sao chép tự động — hãy chọn liên kết ở trên.');
            }
        });
        $('btnFinishSession').addEventListener('click', resetToWelcome);

        document.addEventListener('keydown', (e) => {
            if (e.target && (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA' || e.target.tagName === 'SELECT')) {
                return;
            }
            const stage = getActiveStageId();
            if (e.key === 'Escape') {
                if (!$('qrModal').hidden) {
                    closeQrModal();
                } else if (stage === 'stageCapture') {
                    $('btnCancelCapture').click();
                }
                return;
            }
            if (e.key === ' ' || e.key === 'Enter') {
                if (stage === 'stageWelcome') {
                    e.preventDefault();
                    $('btnStartSession').click();
                } else if (stage === 'stageCapture') {
                    e.preventDefault();
                    if (!$('kShotPreview').hidden) {
                        acceptCurrentShot();
                    } else if (!state.busy) {
                        triggerCountdownShot();
                    }
                }
                return;
            }
            if ((e.key === 'r' || e.key === 'R') && stage === 'stageCapture' && !$('kShotPreview').hidden && !$('btnRetakeSingle').hidden) {
                clearAutoAdvance();
                $('kShotPreview').hidden = true;
                triggerCountdownShot();
            }
        });

        $('chkConsentGallery').addEventListener('change', (e) => {
            if (!state.resultFilename) return;
            const fd = new FormData();
            fd.append('action', 'consent');
            fd.append('filename', state.resultFilename);
            fd.append('consent', e.target.checked ? '1' : '0');
            fetch('api/studio.php', { method: 'POST', body: fd })
                .then(() => showToast(e.target.checked ? 'Đã ghi nhận sự đồng ý lưu thư viện nội bộ.' : 'Ảnh sẽ không được lưu vào thư viện chung.'))
                .catch(() => {});
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        updateOnlineStatus();
        updateToggleButtonsUI();
        bindEvents();
        loadBootstrap().catch((err) => {
            showToast(err.message || 'Lỗi khởi động hệ thống.');
        });
    });
})();
