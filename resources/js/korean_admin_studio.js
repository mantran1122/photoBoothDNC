/**
 * Commercial Admin Dashboard JS for Photobooth VN Korean Edition.
 */
(function () {
    'use strict';

    const $ = (id) => document.getElementById(id);
    let currentCfg = null;
    let allLayouts = [];
    let allFilters = {};
    let cachedFrames = [];
    let activeFrameGroup = 'all_items';
    let testStream = null;

    function esc(val) {
        return String(val == null ? '' : val)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    const TAB_META = {
        dashboard: ['Tổng quan & Thống kê', 'Theo dõi số lượt chụp, doanh thu ước tính và trạng thái hệ thống'],
        branding: ['Thương hiệu & Màu sắc', 'Tùy chỉnh logo, tên cửa hàng, phụ đề và bảng màu giao diện'],
        devices: ['Camera & Máy in', 'Kiểm tra kết nối USB/HDMI (Cam Link 4K), máy in Windows và QR Wi-Fi'],
        frames: ['Quản lý khung ảnh', 'Tải lên, bật/tắt hoặc xóa khung ảnh PNG trong suốt'],
        capture: ['Chụp ảnh & Bộ lọc', 'Cấu hình đếm ngược, số ảnh, bố cục và bộ lọc màu'],
        pricing: ['Giá & Lưu trữ tự động', 'Thiết lập bảng giá VNĐ, quyền riêng tư và tự động xóa ảnh'],
        gallery: ['Thư viện ảnh', 'Quản lý toàn bộ ảnh nội bộ (được bảo vệ bởi đăng nhập quản trị)'],
        security: ['Bảo mật & Tài khoản', 'Bật xác thực mật khẩu bảo vệ trang quản trị và thông tin giấy phép']
    };

    function fmtVnd(n) {
        return Number(n || 0).toLocaleString('vi-VN') + '₫';
    }

    function toast(msg, ms = 3000) {
        const el = $('admToast');
        el.textContent = msg;
        el.hidden = false;
        clearTimeout(toast._t);
        toast._t = setTimeout(() => { el.hidden = true; }, ms);
    }

    function switchTab(tab) {
        document.querySelectorAll('.adm-nav-btn').forEach((b) => b.classList.toggle('active', b.dataset.tab === tab));
        document.querySelectorAll('.adm-tab').forEach((t) => t.classList.toggle('active', t.id === `tab-${tab}`));
        const meta = TAB_META[tab] || ['Quản trị', ''];
        $('admPageTitle').textContent = meta[0];
        $('admPageSub').textContent = meta[1];
        if (tab === 'dashboard') loadStats();
        if (tab === 'devices') { loadPrinters(); scanCameras(); }
        if (tab === 'frames') loadFrames();
        if (tab === 'gallery') loadGallery();
    }

    async function loadStats() {
        const res = await fetch('../api/studio.php?action=admin_stats', { cache: 'no-store' });
        const json = await res.json();
        if (!json.ok) return;
        const s = json.stats;
        const h = json.health || null;
        const healthStrip = $('healthStrip');
        if (healthStrip && h) {
            const pills = [
                { ok: true, icon: 'fa-code', text: `PHP ${h.php_version}` },
                { ok: h.gd_ok, icon: 'fa-image', text: h.gd_ok ? 'GD + FreeType OK' : 'Thiếu GD/FreeType' },
                { ok: h.sqlite_ok, icon: 'fa-database', text: h.sqlite_ok ? 'SQLite OK' : 'Thiếu SQLite' },
                { ok: true, icon: 'fa-wifi', text: `LAN: ${h.lan_ip}` },
                { ok: h.printer_dry_run || h.printer_ready, icon: 'fa-print', text: h.printer_dry_run ? 'In: Chế độ Test (Dry-Run)' : `In: ${h.printer_name || 'Chưa chọn'} (${h.printer_status_vi})` },
                { ok: true, icon: 'fa-clock-o', text: `Dọn ảnh tự động: ${h.retention_hours > 0 ? h.retention_hours + 'h' : 'Tắt'} · Lần cuối: ${h.last_purge}` }
            ];
            if (h.demo_mode) {
                pills.push({ ok: true, icon: 'fa-flask', text: 'Đang bật chế độ Demo' });
            }
            healthStrip.innerHTML = pills.map((p) =>
                `<span class="adm-health-pill ${p.ok ? 'is-ok' : 'is-warn'}"><i class="fa ${p.icon}"></i> ${esc(p.text)}</span>`
            ).join('');
        }
        $('kpiToday').textContent = s.today_sessions;
        $('kpiTodayRev').textContent = fmtVnd(s.today_revenue);
        $('kpiTotal').textContent = s.total_sessions;
        $('kpiPrints').textContent = s.total_prints;
        $('kpiTotalRev').textContent = fmtVnd(s.total_revenue);
        $('kpiDisk').textContent = `${s.active_photos} / ${s.disk_mb} MB`;

        const chart = $('chart7Days');
        const maxCnt = Math.max(1, ...s.daily_last_7.map((d) => d.cnt));
        chart.innerHTML = s.daily_last_7.map((d) => {
            const h = Math.round((d.cnt / maxCnt) * 100);
            return `<div class="adm-bar-col">
                <div class="adm-bar-val">${Number(d.cnt)}</div>
                <div class="adm-bar" style="height:${Math.max(4, h)}%" title="${esc(d.day)}: ${Number(d.cnt)} lượt (${fmtVnd(d.revenue)})"></div>
                <div class="adm-bar-lbl">${esc(d.label)}</div>
            </div>`;
        }).join('');

        const brk = $('layoutBreakdown');
        if (!s.by_layout.length) {
            brk.innerHTML = '<p class="adm-muted">Chưa có dữ liệu phiên chụp nào.</p>';
        } else {
            brk.innerHTML = s.by_layout.map((r) => `
                <div class="adm-breakdown-row">
                    <strong>${esc(r.layout_code)}</strong>
                    <span>${Number(r.cnt)} lượt · <strong>${fmtVnd(r.revenue)}</strong></span>
                </div>
            `).join('');
        }

        const tbody = $('recentEventsBody');
        if (!s.recent_events.length) {
            tbody.innerHTML = '<tr><td colspan="4" class="adm-muted">Chưa có nhật ký hoạt động.</td></tr>';
        } else {
            tbody.innerHTML = s.recent_events.map((e) => `
                <tr>
                    <td>${esc(e.created_at)}</td>
                    <td>${esc(e.category)}</td>
                    <td><span class="adm-badge ${e.level === 'error' ? 'adm-badge--err' : 'adm-badge--ok'}">${esc(e.level)}</span></td>
                    <td>${esc(e.message)}</td>
                </tr>
            `).join('');
        }
    }

    async function loadConfig() {
        const res = await fetch('../api/studio.php?action=admin_get_config', { cache: 'no-store' });
        const json = await res.json();
        if (!json.ok) throw new Error(json.error || 'Lỗi tải cấu hình');
        currentCfg = json.config;
        allLayouts = json.layouts;
        allFilters = json.all_filters;

        // Branding
        $('bName').value = currentCfg.branding.name || '';
        $('bSubtitle').value = currentCfg.branding.subtitle || '';
        $('bPrintFooter').value = currentCfg.branding.print_footer || '';
        $('bAccent').value = currentCfg.branding.accent_color || '#E86B85';
        $('bBg').value = currentCfg.branding.bg_color || '#FAF7F2';
        $('bCard').value = currentCfg.branding.card_color || '#FFFFFF';
        $('bText').value = currentCfg.branding.text_color || '#1E1E24';
        renderLogoPreview(currentCfg.branding.logo_path);

        // Devices
        $('dFlip').value = currentCfg.devices.flip || 'flip-horizontal';
        $('dRes').value = `${currentCfg.devices.video_width}x${currentCfg.devices.video_height}`;
        $('dDemoMode').checked = Boolean(currentCfg.devices.demo_mode);
        $('dDryRun').checked = Boolean(currentCfg.devices.printer_dry_run);
        $('dAutoPrint').checked = Boolean(currentCfg.devices.auto_print);
        $('dPaperPreset').value = currentCfg.devices.paper_preset || '4x6';
        $('dDoubleStrip').checked = Boolean(currentCfg.devices.double_strip_print);
        $('dMaxCopies').value = currentCfg.devices.max_copies || 5;
        $('dLanIp').textContent = currentCfg.devices.lan_ip || '-';
        $('dServerIp').value = currentCfg.devices.webserver_ip || '';
        $('dWifiSsid').value = currentCfg.devices.wifi_ssid || '';
        $('dWifiPass').value = currentCfg.devices.wifi_password_hint || '';

        // Capture
        $('cCountdown').value = currentCfg.capture.countdown_seconds || 3;
        $('cContinuous').value = currentCfg.capture.continuous_time || 2;
        $('cAutoReset').value = currentCfg.capture.auto_reset_seconds || 60;
        $('cQuality').value = currentCfg.capture.jpeg_quality || 96;
        $('cAllowRetake').checked = Boolean(currentCfg.capture.allow_retake);
        $('cKioskMode').checked = Boolean(currentCfg.capture.kiosk_mode);

        $('cDefaultLayout').innerHTML = allLayouts.map((l) => `<option value="${esc(l.code)}">${esc(l.name)}</option>`).join('');
        $('cDefaultLayout').value = currentCfg.capture.default_layout;

        $('cEnabledLayouts').innerHTML = allLayouts.map((l) => {
            const chk = currentCfg.capture.enabled_layouts.includes(l.code) ? 'checked' : '';
            return `<label class="adm-chip-check"><input type="checkbox" name="enLayout" value="${esc(l.code)}" ${chk} /> ${esc(l.name)}</label>`;
        }).join('');

        $('cDefaultFilter').innerHTML = Object.entries(allFilters).map(([k, v]) => `<option value="${esc(k)}">${esc(v)}</option>`).join('');
        $('cDefaultFilter').value = currentCfg.capture.default_filter;

        const disabledFilters = currentCfg.capture.disabled_filters || [];
        $('cFiltersToggle').innerHTML = Object.entries(allFilters).map(([k, v]) => {
            const chk = !disabledFilters.includes(k) ? 'checked' : '';
            return `<label class="adm-chip-check"><input type="checkbox" name="enFilter" value="${esc(k)}" ${chk} /> ${esc(v)}</label>`;
        }).join('');

        // Pricing & Retention
        const p = currentCfg.pricing;
        $('pFreeMode').checked = Boolean(p.free_mode);
        $('pStrip2').value = p.price_strip_2 ?? 0;
        $('pStrip3').value = p.price_strip_3 ?? 0;
        $('pStrip4').value = p.price_strip_4 ?? 0;
        $('p4x62').value = p.price_4x6_2 ?? 0;
        $('p4x63').value = p.price_4x6_3 ?? 0;
        $('p4x64').value = p.price_4x6_4 ?? 0;
        $('p4x66').value = p.price_4x6_6 ?? 0;
        $('pExtraPrint').value = p.extra_print ?? 0;
        $('pRetention').value = p.retention_hours ?? 72;
        $('pPrivacyNotice').value = p.privacy_notice || '';
        $('pPublicGallery').checked = Boolean(p.public_gallery);

        // Security
        $('sLoginEnabled').checked = Boolean(currentCfg.security.login_enabled);
        $('sProtectLocalhost').checked = Boolean(currentCfg.security.protect_localhost_admin);
        $('sUsername').value = currentCfg.security.username || 'admin';
    }

    function renderLogoPreview(path) {
        const box = $('bLogoPreview');
        if (path) {
            box.innerHTML = `<img src="../${path}?t=${Date.now()}" alt="Logo" />`;
        } else {
            box.innerHTML = '<span class="adm-muted">Chưa có logo</span>';
        }
    }

    async function saveAllConfig() {
        const [vw, vh] = ($('dRes').value || '1280x720').split('x').map(Number);
        const enLayouts = Array.from(document.querySelectorAll('input[name="enLayout"]:checked')).map((i) => i.value);
        const disabledFilters = Array.from(document.querySelectorAll('input[name="enFilter"]:not(:checked)')).map((i) => i.value);

        const payload = {
            branding: {
                name: $('bName').value,
                subtitle: $('bSubtitle').value,
                print_footer: $('bPrintFooter').value,
                logo_path: currentCfg.branding.logo_path || '',
                accent_color: $('bAccent').value,
                bg_color: $('bBg').value,
                card_color: $('bCard').value,
                text_color: $('bText').value
            },
            devices: {
                camera_device_id: $('dCameraSelect').value || '',
                flip: $('dFlip').value,
                video_width: vw || 1280,
                video_height: vh || 720,
                demo_mode: $('dDemoMode').checked,
                printer_name: $('dPrinterSelect').value || '',
                printer_dry_run: $('dDryRun').checked,
                auto_print: $('dAutoPrint').checked,
                paper_preset: $('dPaperPreset').value,
                double_strip_print: $('dDoubleStrip').checked,
                max_copies: Number($('dMaxCopies').value || 5),
                webserver_ip: $('dServerIp').value,
                wifi_ssid: $('dWifiSsid').value,
                wifi_password_hint: $('dWifiPass').value
            },
            capture: {
                countdown_seconds: Number($('cCountdown').value || 3),
                continuous_time: Number($('cContinuous').value || 2),
                auto_reset_seconds: Number($('cAutoReset').value || 60),
                jpeg_quality: Number($('cQuality').value || 96),
                allow_retake: $('cAllowRetake').checked,
                kiosk_mode: $('cKioskMode').checked,
                default_layout: $('cDefaultLayout').value,
                enabled_layouts: enLayouts.length ? enLayouts : ['strip-4'],
                default_filter: $('cDefaultFilter').value,
                disabled_filters: disabledFilters
            },
            pricing: {
                free_mode: $('pFreeMode').checked,
                price_strip_2: Number($('pStrip2').value || 0),
                price_strip_3: Number($('pStrip3').value || 0),
                price_strip_4: Number($('pStrip4').value || 0),
                price_4x6_2: Number($('p4x62').value || 0),
                price_4x6_3: Number($('p4x63').value || 0),
                price_4x6_4: Number($('p4x64').value || 0),
                price_4x6_6: Number($('p4x66').value || 0),
                extra_print: Number($('pExtraPrint').value || 0),
                retention_hours: Number($('pRetention').value || 0),
                privacy_notice: $('pPrivacyNotice').value,
                public_gallery: $('pPublicGallery').checked
            },
            security: {
                login_enabled: $('sLoginEnabled').checked,
                protect_localhost_admin: $('sProtectLocalhost').checked,
                username: $('sUsername').value || 'admin',
                new_password: $('sNewPassword').value || ''
            }
        };

        const res = await fetch('../api/studio.php?action=admin_save_settings', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const json = await res.json();
        if (json.ok) {
            document.documentElement.style.setProperty('--accent', payload.branding.accent_color);
            $('sNewPassword').value = '';
            currentCfg = {
                ...currentCfg,
                branding: payload.branding,
                devices: { ...currentCfg.devices, ...payload.devices },
                capture: payload.capture,
                pricing: payload.pricing,
                security: {
                    ...currentCfg.security,
                    login_enabled: payload.security.login_enabled,
                    protect_localhost_admin: payload.security.protect_localhost_admin,
                    username: payload.security.username
                }
            };
            toast('✓ Đã lưu toàn bộ cấu hình Studio!');
        } else {
            toast('⚠ ' + (json.error || 'Lưu thất bại.'));
        }
    }

    async function scanCameras() {
        const sel = $('dCameraSelect');
        if (!navigator.mediaDevices || !navigator.mediaDevices.enumerateDevices) {
            return;
        }
        try {
            const devs = await navigator.mediaDevices.enumerateDevices();
            const cams = devs.filter((d) => d.kind === 'videoinput');
            sel.innerHTML = '<option value="">Tự động (mặc định)</option>' + cams.map((c, idx) => {
                const label = c.label || `Camera USB #${idx + 1}`;
                return `<option value="${esc(c.deviceId)}">${esc(label)}</option>`;
            }).join('');
            if (currentCfg && currentCfg.devices.camera_device_id) {
                sel.value = currentCfg.devices.camera_device_id;
            }
        } catch (err) {
            // Non-fatal
        }
    }

    async function testCamera() {
        if (testStream) {
            testStream.getTracks().forEach((t) => t.stop());
            testStream = null;
        }
        const ph = $('adminCamPlaceholder');
        const video = $('adminTestVideo');
        try {
            const id = $('dCameraSelect').value;
            const c = { audio: false, video: id ? { deviceId: { ideal: id } } : true };
            testStream = await navigator.mediaDevices.getUserMedia(c);
            video.srcObject = testStream;
            ph.hidden = true;
            await scanCameras();
            toast('Camera kết nối thành công!');
        } catch (err) {
            ph.hidden = false;
            ph.textContent = 'Không mở được camera: ' + (err.message || err.name);
        }
    }

    async function loadPrinters() {
        const res = await fetch('../api/studio.php?action=admin_printers', { cache: 'no-store' });
        const json = await res.json();
        if (!json.ok) return;
        const sel = $('dPrinterSelect');
        const list = $('printerStatusList');
        const selected = currentCfg ? (currentCfg.devices.printer_name || json.selected) : json.selected;

        sel.innerHTML = '<option value="">-- Chưa chọn máy in --</option>' + json.printers.map((p) => `<option value="${esc(p.name)}">${esc(p.name)} (${esc(p.status_vi)})</option>`).join('');
        sel.value = selected || '';

        if (!json.printers.length) {
            list.innerHTML = '<div class="adm-muted">Không phát hiện máy in Windows nào.</div>';
        } else {
            list.innerHTML = json.printers.map((p) => `
                <div class="adm-printer-item">
                    <div><strong>${esc(p.name)}</strong><div class="adm-muted">${esc(p.driver)} · ${esc(p.port)}</div></div>
                    <span class="adm-badge ${p.ready ? 'adm-badge--ok' : 'adm-badge--err'}">${esc(p.status_vi)}</span>
                </div>
            `).join('');
        }
    }

    async function runTestPrint() {
        const msgEl = $('testPrintMsg');
        msgEl.hidden = false;
        msgEl.classList.remove('is-error');
        msgEl.textContent = 'Đang gửi trang kiểm tra...';
        const fd = new FormData();
        fd.append('action', 'admin_test_print');
        fd.append('printer_name', $('dPrinterSelect').value);
        fd.append('dry_run', $('dDryRun').checked ? '1' : '0');
        const res = await fetch('../api/studio.php', { method: 'POST', body: fd });
        const json = await res.json();
        msgEl.textContent = json.message || (json.ok ? 'In thử thành công.' : 'In thử thất bại.');
        if (!json.ok) msgEl.classList.add('is-error');
    }

    async function loadFrames() {
        const res = await fetch('../api/studio.php?action=admin_frames', { cache: 'no-store' });
        const json = await res.json();
        if (!json.ok) return;
        cachedFrames = json.frames;
        renderFramesGrid();
    }

    function renderFramesGrid() {
        const filtered = activeFrameGroup === 'all_items'
            ? cachedFrames
            : cachedFrames.filter((f) => f.layout_group === activeFrameGroup || f.layout_group === 'all');
        $('framesCount').textContent = filtered.length;
        const grid = $('adminFramesGrid');
        if (!filtered.length) {
            grid.innerHTML = '<p class="adm-muted">Chưa có khung ảnh nào trong nhóm này.</p>';
            return;
        }
        grid.innerHTML = filtered.map((f) => `
            <div class="adm-frame-card">
                <div class="adm-frame-card-img"><img src="../${esc(f.url)}" alt="${esc(f.label)}" loading="lazy" /></div>
                <div class="adm-frame-meta">
                    <strong title="${esc(f.label)}">${esc(f.label)}</strong>
                    <span class="adm-muted">${esc(f.layout_group)}</span>
                </div>
                <div class="adm-frame-actions">
                    <label class="adm-check" style="font-size:12px">
                        <input type="checkbox" ${f.enabled ? 'checked' : ''} data-toggle-frame="${esc(f.filename)}" /> Hiện
                    </label>
                    <button type="button" class="adm-btn adm-btn--danger-soft adm-btn--sm" data-del-frame="${esc(f.filename)}"><i class="fa fa-trash"></i></button>
                </div>
            </div>
        `).join('');

        grid.querySelectorAll('[data-toggle-frame]').forEach((cb) => {
            cb.addEventListener('change', async () => {
                const fd = new FormData();
                fd.append('action', 'admin_toggle_frame');
                fd.append('filename', cb.dataset.toggleFrame);
                fd.append('enabled', cb.checked ? '1' : '0');
                await fetch('../api/studio.php', { method: 'POST', body: fd });
                toast('Đã cập nhật trạng thái khung.');
            });
        });

        grid.querySelectorAll('[data-del-frame]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                if (!confirm('Xóa vĩnh viễn khung ảnh này?')) return;
                const fd = new FormData();
                fd.append('action', 'admin_delete_frame');
                fd.append('filename', btn.dataset.delFrame);
                await fetch('../api/studio.php', { method: 'POST', body: fd });
                loadFrames();
                toast('Đã xóa khung ảnh.');
            });
        });
    }

    async function loadGallery() {
        const res = await fetch('../api/studio.php?action=admin_gallery', { cache: 'no-store' });
        const json = await res.json();
        if (!json.ok) return;
        $('galCount').textContent = json.items.length;
        const grid = $('adminGalleryGrid');
        if (!json.items.length) {
            grid.innerHTML = '<p class="adm-muted">Chưa có ảnh nào trong thư viện.</p>';
            return;
        }
        grid.innerHTML = json.items.map((it) => `
            <div class="adm-gal-card">
                <img src="${esc(it.thumb_url)}" class="adm-gal-thumb" data-preview="${esc(it.url)}" alt="${esc(it.filename)}" loading="lazy" />
                <div class="adm-gal-info">
                    <strong>${esc(it.layout_code)} · ${Number(it.size_kb)} KB</strong>
                    <span class="adm-muted">${esc(it.created_at)}</span>
                    <div>
                        <span class="adm-badge ${it.printed ? 'adm-badge--ok' : 'adm-badge--err'}">${it.printed ? 'Đã in x' + Number(it.print_count) : 'Chưa in'}</span>
                        ${it.consent_gallery ? '<span class="adm-badge adm-badge--ok">Đã đồng ý</span>' : ''}
                    </div>
                    <div class="adm-gal-btns">
                        <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" data-qr="${esc(it.qr_url)}" data-fn="${esc(it.filename)}">QR</button>
                        <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" data-print="${esc(it.filename)}">In</button>
                        <a class="adm-btn adm-btn--ghost adm-btn--sm" href="${esc(it.download_url)}">Tải</a>
                        <button type="button" class="adm-btn adm-btn--danger-soft adm-btn--sm" data-del="${esc(it.filename)}">Xóa</button>
                    </div>
                </div>
            </div>
        `).join('');

        grid.querySelectorAll('[data-preview]').forEach((img) => {
            img.addEventListener('click', () => openModal(`<img src="${esc(img.dataset.preview)}" style="max-width:100%;max-height:78vh;border-radius:12px" />`));
        });
        grid.querySelectorAll('[data-qr]').forEach((btn) => {
            btn.addEventListener('click', () => openModal(`<h3>QR tải ảnh</h3><p class="adm-muted">${esc(btn.dataset.fn)}</p><img src="${esc(btn.dataset.qr)}" style="width:240px;height:240px" />`));
        });
        grid.querySelectorAll('[data-print]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const res = await fetch(`../api/print.php?filename=${encodeURIComponent(btn.dataset.print)}&copies=1`);
                const j = await res.json();
                toast(j.msg || (j.ok ? 'Đã in' : 'Lỗi in'));
                loadGallery();
            });
        });
        grid.querySelectorAll('[data-del]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                if (!confirm(`Xóa ảnh ${btn.dataset.del}?`)) return;
                const fd = new FormData();
                fd.append('file', btn.dataset.del);
                await fetch('../api/deletePhoto.php', { method: 'POST', body: fd });
                loadGallery();
                toast('Đã xóa ảnh.');
            });
        });
    }

    function openModal(html) {
        $('admModalBody').innerHTML = html;
        $('admModal').hidden = false;
    }

    function bindEvents() {
        document.querySelectorAll('.adm-nav-btn').forEach((b) => b.addEventListener('click', () => switchTab(b.dataset.tab)));
        $('btnSaveAll').addEventListener('click', saveAllConfig);

        document.querySelectorAll('.adm-palette').forEach((p) => {
            p.addEventListener('click', () => {
                $('bAccent').value = p.dataset.accent;
                $('bBg').value = p.dataset.bg;
                $('bCard').value = p.dataset.card;
                $('bText').value = p.dataset.text;
            });
        });

        $('btnUploadLogo').addEventListener('click', async () => {
            const file = $('bLogoFile').files[0];
            if (!file) return toast('Hãy chọn tệp logo trước.');
            const fd = new FormData();
            fd.append('action', 'admin_upload_logo');
            fd.append('logo_file', file);
            const res = await fetch('../api/studio.php', { method: 'POST', body: fd });
            const j = await res.json();
            if (j.ok) {
                currentCfg.branding.logo_path = j.logo_path;
                renderLogoPreview(j.logo_path);
                toast('Đã tải logo lên!');
            } else toast('⚠ ' + j.error);
        });

        $('btnClearLogo').addEventListener('click', () => {
            currentCfg.branding.logo_path = '';
            renderLogoPreview('');
            toast('Đã gỡ logo (nhớ bấm Lưu cấu hình).');
        });

        $('btnRefreshCameras').addEventListener('click', scanCameras);
        $('btnTestCamera').addEventListener('click', testCamera);
        $('btnRefreshPrinters').addEventListener('click', loadPrinters);
        $('btnTestPrint').addEventListener('click', runTestPrint);

        document.querySelectorAll('#adminFrameFilters .adm-filter-pill').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('#adminFrameFilters .adm-filter-pill').forEach((b) => b.classList.remove('active'));
                btn.classList.add('active');
                activeFrameGroup = btn.dataset.fg || 'all_items';
                renderFramesGrid();
            });
        });

        $('btnUploadFrame').addEventListener('click', async () => {
            const file = $('fFile').files[0];
            if (!file) return toast('Hãy chọn tệp PNG trong suốt.');
            const fd = new FormData();
            fd.append('action', 'admin_upload_frame');
            fd.append('label', $('fLabel').value);
            fd.append('layout_group', $('fLayoutGroup').value);
            fd.append('frame_file', file);
            const res = await fetch('../api/studio.php', { method: 'POST', body: fd });
            const j = await res.json();
            if (j.ok) {
                $('fFile').value = '';
                $('fLabel').value = '';
                loadFrames();
                toast('Đã thêm khung PNG mới!');
            } else toast('⚠ ' + j.error);
        });

        $('btnPurgeNow').addEventListener('click', async () => {
            if (!confirm('Xóa toàn bộ ảnh vượt quá thời hạn lưu trữ đã cấu hình?')) return;
            const res = await fetch('../api/studio.php?action=admin_purge', { method: 'POST' });
            const j = await res.json();
            const msg = $('purgeMsg');
            msg.hidden = false;
            msg.textContent = `Đã dọn ${j.deleted} tệp quá hạn (thời hạn: ${j.retention_hours} giờ).`;
            loadStats();
        });

        $('btnReloadGallery').addEventListener('click', loadGallery);
        $('admModalClose').addEventListener('click', () => { $('admModal').hidden = true; });
        $('admModalBackdrop').addEventListener('click', () => { $('admModal').hidden = true; });
    }

    document.addEventListener('DOMContentLoaded', async () => {
        bindEvents();
        try {
            await loadConfig();
            await loadStats();
        } catch (err) {
            toast(err.message || 'Lỗi tải dữ liệu quản trị.');
        }
    });
})();
