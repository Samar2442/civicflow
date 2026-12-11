document.addEventListener('DOMContentLoaded', () => {
    // 1. Animated number counters on scroll
    const counters = document.querySelectorAll('[data-countup]');
    if ('IntersectionObserver' in window) {
        const obs = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                const el = entry.target;
                const target = parseFloat(el.dataset.countup || '0');
                const suffix = el.dataset.suffix || '';
                const decimals = el.dataset.decimals ? parseInt(el.dataset.decimals, 10) : 0;
                const duration = 650;
                const start = performance.now();
                const step = (now) => {
                    const p = Math.min(1, (now - start) / duration);
                    const val = target * (1 - Math.pow(1 - p, 3));
                    el.textContent = val.toLocaleString(undefined, {
                        minimumFractionDigits: decimals,
                        maximumFractionDigits: decimals,
                    }) + suffix;
                    if (p < 1) requestAnimationFrame(step);
                };
                requestAnimationFrame(step);
                obs.unobserve(el);
            });
        }, { threshold: 0.2 });
        counters.forEach((c) => obs.observe(c));
    }

    // 2. Kolkata Metropolitan GIS Explorer (Leaflet)
    const mapEl = document.getElementById('kma-gis-map');
    if (mapEl && typeof L !== 'undefined') {
        const map = L.map('kma-gis-map').setView([22.64, 88.36], 10);
        L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
            attribution: '&copy; OpenStreetMap &copy; CARTO',
            maxZoom: 19,
        }).addTo(map);

        const assetLayer = L.layerGroup().addTo(map);
        const incidentLayer = L.layerGroup().addTo(map);
        const riskLayer = L.layerGroup().addTo(map);
        const alertLayer = L.layerGroup().addTo(map);
        const ulbLayer = L.layerGroup().addTo(map);

        const detailPanel = document.getElementById('kma-gis-detail');
        const showDetail = (badge, title, meta) => {
            if (!detailPanel) return;
            detailPanel.innerHTML = `
                <span class="badge bg-primary-subtle text-primary mb-2">${badge}</span>
                <h6 class="fw-bold mb-1">${title}</h6>
                <p class="small text-secondary mb-0">${meta}</p>
            `;
        };

        const loadGis = async () => {
            const params = new URLSearchParams();
            const dist = document.getElementById('gis-district')?.value || '';
            const cat = document.getElementById('gis-category')?.value || '';
            const sev = document.getElementById('gis-severity')?.value || '';
            if (dist) params.set('district', dist);
            if (cat) params.set('category_id', cat);
            if (sev) params.set('severity', sev);

            const res = await fetch(`/api/public/metropolitan/gis?${params.toString()}`);
            if (!res.ok) return;
            const data = await res.json();

            assetLayer.clearLayers();
            incidentLayer.clearLayers();
            riskLayer.clearLayers();
            alertLayer.clearLayers();
            ulbLayer.clearLayers();

            (data.municipalities || []).forEach((m) => {
                if (!m.center_latitude || !m.center_longitude) return;
                const isVerified = m.verification_status === 'official_verified';
                L.circle([m.center_latitude, m.center_longitude], {
                    radius: 1400,
                    color: isVerified ? '#087F5B' : '#94A3B8',
                    fillColor: isVerified ? '#087F5B' : '#CBD5E1',
                    fillOpacity: 0.09,
                    weight: 1.5,
                    dashArray: isVerified ? null : '4 4',
                }).on('click', () => {
                    showDetail(
                        isVerified ? 'Official KMA Local Body' : 'Synthetic Demo Zone',
                        m.name,
                        `District: ${m.district} · Type: ${m.local_body_type} · Assets: ${m.assets_count} · Incidents: ${m.incidents_count} (Approximate coverage node)`
                    );
                }).addTo(ulbLayer);
            });

            (data.assets || []).forEach((a) => {
                L.circleMarker([a.latitude, a.longitude], {
                    radius: 4.5,
                    color: '#087F5B',
                    fillColor: '#159B83',
                    fillOpacity: 0.85,
                    weight: 1,
                }).on('click', () => {
                    showDetail(
                        a.asset_code,
                        a.name,
                        `${a.category?.name || 'Infrastructure'} · ${a.municipality?.name || ''} · Condition: ${a.condition} (Synthetic demo coordinate)`
                    );
                }).addTo(assetLayer);
            });

            (data.incidents || []).forEach((inc) => {
                const isCritical = inc.priority_level === 'critical' || inc.priority_level === 'very_high';
                L.circleMarker([inc.latitude, inc.longitude], {
                    radius: isCritical ? 6 : 4.5,
                    color: isCritical ? '#DC4444' : '#2563EB',
                    fillColor: isCritical ? '#DC4444' : '#3B82F6',
                    fillOpacity: 0.85,
                    weight: 1,
                }).on('click', () => {
                    showDetail(
                        inc.reference_code,
                        inc.title,
                        `${inc.municipality?.name || ''} · Priority: ${inc.priority_level} · Risk Score: ${inc.risk_score ?? 'N/A'}`
                    );
                }).addTo(incidentLayer);

                if (isCritical) {
                    L.circle([inc.latitude, inc.longitude], {
                        radius: 450,
                        color: '#DC4444',
                        fillColor: '#DC4444',
                        fillOpacity: 0.14,
                        weight: 1,
                    }).addTo(riskLayer);
                }
            });

            (data.alerts || []).forEach((al) => {
                const lat = al.municipality?.center_latitude;
                const lng = al.municipality?.center_longitude;
                if (!lat || !lng) return;
                L.circleMarker([lat, lng], {
                    radius: 8,
                    color: '#FFFFFF',
                    fillColor: '#DC4444',
                    fillOpacity: 0.95,
                    weight: 2,
                }).on('click', () => {
                    showDetail(`ALERT · ${al.reference_code}`, al.title, `${al.municipality?.name || ''} · ${al.instructions}`);
                }).addTo(alertLayer);
            });
        };

        document.querySelectorAll('.kma-layer-toggle').forEach((cb) => {
            cb.addEventListener('change', () => {
                const target = {
                    assets: assetLayer,
                    incidents: incidentLayer,
                    risk: riskLayer,
                    alerts: alertLayer,
                    ulbs: ulbLayer,
                }[cb.dataset.layer];
                if (!target) return;
                if (cb.checked) map.addLayer(target); else map.removeLayer(target);
            });
        });

        ['gis-district', 'gis-category', 'gis-severity'].forEach((id) => {
            document.getElementById(id)?.addEventListener('change', loadGis);
        });

        loadGis();
    }

    // 3. Metropolitan Performance Analytics (Chart.js)
    let trendChart = null;
    let riskChart = null;
    let deptChart = null;

    const loadAnalytics = async (range = '90d') => {
        if (typeof Chart === 'undefined') return;
        const res = await fetch(`/api/public/metropolitan/analytics?range=${encodeURIComponent(range)}`);
        if (!res.ok) return;
        const data = await res.json();

        const trendCtx = document.getElementById('kma-trend-chart');
        if (trendCtx) {
            const labels = (data.trend || []).map((r) => r.day);
            const reported = (data.trend || []).map((r) => Number(r.reported));
            const resolved = (data.trend || []).map((r) => Number(r.resolved));
            if (trendChart) trendChart.destroy();
            trendChart = new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels,
                    datasets: [
                        { label: 'Reported', data: reported, borderColor: '#2563EB', backgroundColor: 'rgba(37,99,235,0.1)', fill: true, tension: 0.35 },
                        { label: 'Resolved', data: resolved, borderColor: '#087F5B', backgroundColor: 'rgba(8,127,91,0.12)', fill: true, tension: 0.35 },
                    ],
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } },
            });
        }

        const riskCtx = document.getElementById('kma-risk-chart');
        if (riskCtx) {
            const rd = data.risk_distribution || {};
            if (riskChart) riskChart.destroy();
            riskChart = new Chart(riskCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Critical', 'Very High', 'High', 'Moderate', 'Low'],
                    datasets: [{
                        data: [rd.critical || 0, rd.very_high || 0, rd.high || 0, rd.moderate || 0, rd.low || 0],
                        backgroundColor: ['#DC4444', '#EA8A35', '#D5A72E', '#2563EB', '#087F5B'],
                        borderWidth: 0,
                    }],
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } },
            });
        }

        const deptCtx = document.getElementById('kma-dept-chart');
        if (deptCtx) {
            const depts = data.department_performance || [];
            if (deptChart) deptChart.destroy();
            deptChart = new Chart(deptCtx, {
                type: 'bar',
                data: {
                    labels: depts.map((d) => d.code),
                    datasets: [
                        { label: 'Total Incidents', data: depts.map((d) => d.total_incidents), backgroundColor: '#2563EB', borderRadius: 6 },
                        { label: 'Resolved', data: depts.map((d) => d.resolved_incidents), backgroundColor: '#087F5B', borderRadius: 6 },
                    ],
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } },
            });
        }
    };

    document.querySelectorAll('.kma-range-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.kma-range-btn').forEach((b) => b.classList.remove('active', 'btn-primary'));
            btn.classList.add('active', 'btn-primary');
            loadAnalytics(btn.dataset.range);
        });
    });
    loadAnalytics('90d');

    // 4. Live Municipal Network Directory Filter
    const dirGrid = document.getElementById('kma-directory-grid');
    const dirSearch = document.getElementById('dir-search');
    const dirDistrict = document.getElementById('dir-district');
    const dirType = document.getElementById('dir-type');

    const loadDirectory = async () => {
        if (!dirGrid) return;
        const params = new URLSearchParams({ per_page: '12' });
        if (dirSearch?.value.trim()) params.set('search', dirSearch.value.trim());
        if (dirDistrict?.value) params.set('district', dirDistrict.value);
        if (dirType?.value) params.set('local_body_type', dirType.value);

        const res = await fetch(`/api/public/metropolitan/municipalities?${params.toString()}`);
        if (!res.ok) return;
        const payload = await res.json();
        const items = payload.data || [];

        if (items.length === 0) {
            dirGrid.innerHTML = '<div class="col-12"><div class="cf-analytics-card text-center py-4 text-secondary">No urban local bodies match your filters.</div></div>';
            return;
        }

        dirGrid.innerHTML = items.map((m) => {
            const isVerified = m.verification_status === 'official_verified';
            const badge = isVerified
                ? '<span class="badge bg-success-subtle text-success border border-success-subtle">Official Verified</span>'
                : '<span class="badge bg-secondary-subtle text-secondary border">Synthetic Demo</span>';
            const health = m.assets_count > 0 ? Math.round((m.healthy_assets_count / m.assets_count) * 100) : 0;
            return `
                <div class="col-md-6 col-lg-4">
                    <div class="cf-analytics-card h-100">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <span class="small fw-semibold text-primary">${m.district || 'KMA'}</span>
                            ${badge}
                        </div>
                        <h6 class="fw-bold mb-1">${m.name}</h6>
                        <div class="small text-secondary mb-3">${m.local_body_type || 'ULB'} · ${m.verified_ward_count || '—'} Wards</div>
                        <div class="row g-2 text-center border-top pt-2 small">
                            <div class="col-3"><div class="fw-bold">${m.assets_count}</div><div class="text-secondary">Assets</div></div>
                            <div class="col-3"><div class="fw-bold text-warning">${m.active_incidents_count}</div><div class="text-secondary">Active</div></div>
                            <div class="col-3"><div class="fw-bold text-success">${m.resolved_incidents_count}</div><div class="text-secondary">Resolved</div></div>
                            <div class="col-3"><div class="fw-bold text-primary">${health}%</div><div class="text-secondary">Health</div></div>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    };

    dirSearch?.addEventListener('input', () => { clearTimeout(window._dirTimer); window._dirTimer = setTimeout(loadDirectory, 250); });
    dirDistrict?.addEventListener('change', loadDirectory);
    dirType?.addEventListener('change', loadDirectory);
});
