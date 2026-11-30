@extends('layouts.crm')

@section('title', __('User Access Heatmap') . ' — ' . __('Superadmin'))

@section('content')
    <div class="crm-page-header">
        <div>
            <h1 class="crm-page-title">{{ __('User Access Heatmap & Telemetry') }}</h1>
            <p class="crm-muted" style="margin:0;">
                {{ __('Superadmin-only OpenStreetMap access heatmap across locations, device info, and identifiers.') }}
            </p>
        </div>
        <div class="crm-toolbar">
            <a href="{{ route('superadmin.access-heatmap.export', $filters) }}" id="sa-heatmap-export-btn"
                class="crm-btn crm-btn-primary crm-btn-sm">
                {{ __('Export Filtered CSV') }}
            </a>
        </div>
    </div>

    {{-- Compact Synchronized Filter Bar (controls both OpenStreetMap Heatmap & Listing) --}}
    @php
        $hasAdvanced = !empty($filters['user_id']) || !empty($filters['event_type']) || !empty($filters['city']) || !empty($filters['os']) || !empty($filters['browser']) || !empty($filters['identifier_type']);
    @endphp
    <div class="crm-card crm-mb-2" style="padding:0.75rem 0.9rem;">
        <form id="sa-heatmap-filter-form">
            <div class="sa-compact-filters">
                <input type="search" name="identifier" id="hm-ident" class="crm-input sa-filter-search"
                    value="{{ $filters['identifier'] ?? '' }}" placeholder="{{ __('Search email, IP, identifier...') }}"
                    aria-label="{{ __('Search identifier') }}">

                <select name="organization_id" id="hm-org" class="crm-select" aria-label="{{ __('Organization') }}">
                    <option value="">{{ __('All Orgs') }}</option>
                    @foreach($organizations as $org)
                        <option value="{{ $org->id }}" {{ (string) ($filters['organization_id'] ?? '') === (string) $org->id ? 'selected' : '' }}>
                            {{ $org->name }}
                        </option>
                    @endforeach
                </select>

                <select name="country" id="hm-country" class="crm-select" aria-label="{{ __('Country') }}">
                    <option value="">{{ __('All Countries') }}</option>
                    @foreach($filterOptions['countries'] as $country)
                        <option value="{{ $country }}" {{ ($filters['country'] ?? '') === $country ? 'selected' : '' }}>
                            {{ $country }}
                        </option>
                    @endforeach
                </select>

                <select name="device_type" id="hm-device" class="crm-select" aria-label="{{ __('Device Type') }}">
                    <option value="">{{ __('All Devices') }}</option>
                    @foreach($deviceTypes as $dt)
                        <option value="{{ $dt }}" {{ ($filters['device_type'] ?? '') === $dt ? 'selected' : '' }}>
                            {{ $dt }}
                        </option>
                    @endforeach
                </select>

                <select name="status" id="hm-status" class="crm-select" aria-label="{{ __('Status') }}">
                    <option value="">{{ __('All Status') }}</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st }}" {{ ($filters['status'] ?? '') === $st ? 'selected' : '' }}>
                            {{ ucfirst($st) }}
                        </option>
                    @endforeach
                </select>

                <input type="date" name="date_from" id="hm-from" class="crm-input sa-filter-date"
                    value="{{ $filters['date_from'] ?? '' }}" title="{{ __('Date From') }}" aria-label="{{ __('Date From') }}">
                <input type="date" name="date_to" id="hm-to" class="crm-input sa-filter-date"
                    value="{{ $filters['date_to'] ?? '' }}" title="{{ __('Date To') }}" aria-label="{{ __('Date To') }}">

                <button type="button" id="sa-toggle-adv-filters" class="crm-btn crm-btn-secondary crm-btn-sm">
                    {{ __('+ More') }}
                </button>
                <button type="submit" class="crm-btn crm-btn-primary crm-btn-sm">{{ __('Apply') }}</button>
                <button type="button" id="sa-heatmap-reset-btn" class="crm-btn crm-btn-secondary crm-btn-sm">{{ __('Reset') }}</button>
            </div>

            <div id="sa-advanced-filters" class="sa-advanced-filters" style="{{ $hasAdvanced ? '' : 'display:none;' }}">
                <select name="user_id" id="hm-user" class="crm-select" aria-label="{{ __('User') }}">
                    <option value="">{{ __('All Users') }}</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" {{ (string) ($filters['user_id'] ?? '') === (string) $u->id ? 'selected' : '' }}>
                            {{ $u->name }} ({{ $u->email }})
                        </option>
                    @endforeach
                </select>

                <select name="event_type" id="hm-event" class="crm-select" aria-label="{{ __('Event Type') }}">
                    <option value="">{{ __('All Events') }}</option>
                    @foreach($eventTypes as $et)
                        <option value="{{ $et }}" {{ ($filters['event_type'] ?? '') === $et ? 'selected' : '' }}>
                            {{ ucwords(str_replace('_', ' ', $et)) }}
                        </option>
                    @endforeach
                </select>

                <input type="text" name="city" id="hm-city" class="crm-input"
                    value="{{ $filters['city'] ?? '' }}" placeholder="{{ __('City / Region') }}" aria-label="{{ __('City / Region') }}">

                <select name="os" id="hm-os" class="crm-select" aria-label="{{ __('OS') }}">
                    <option value="">{{ __('All OS') }}</option>
                    @foreach($filterOptions['oses'] as $osName)
                        <option value="{{ $osName }}" {{ ($filters['os'] ?? '') === $osName ? 'selected' : '' }}>
                            {{ $osName }}
                        </option>
                    @endforeach
                </select>

                <select name="browser" id="hm-browser" class="crm-select" aria-label="{{ __('Browser') }}">
                    <option value="">{{ __('All Browsers') }}</option>
                    @foreach($filterOptions['browsers'] as $brName)
                        <option value="{{ $brName }}" {{ ($filters['browser'] ?? '') === $brName ? 'selected' : '' }}>
                            {{ $brName }}
                        </option>
                    @endforeach
                </select>

                <select name="identifier_type" id="hm-ident-type" class="crm-select" aria-label="{{ __('Identifier Type') }}">
                    <option value="">{{ __('All Identifier Types') }}</option>
                    @foreach($identifierTypes as $it)
                        <option value="{{ $it }}" {{ ($filters['identifier_type'] ?? '') === $it ? 'selected' : '' }}>
                            {{ ucwords(str_replace('_', ' ', $it)) }}
                        </option>
                    @endforeach
                </select>
            </div>
        </form>
        <div id="sa-active-chips" class="sa-active-chips"></div>
    </div>

    {{-- KPI Strip --}}
    <div class="crm-kpi-grid crm-mb-2">
        <div class="crm-kpi-card">
            <div class="crm-kpi-label">{{ __('Total Access Events') }}</div>
            <div class="crm-kpi-value" id="hm-kpi-total">{{ $initialPayload['kpis']['total_accesses'] ?? 0 }}</div>
        </div>
        <div class="crm-kpi-card">
            <div class="crm-kpi-label">{{ __('Unique Users') }}</div>
            <div class="crm-kpi-value" id="hm-kpi-users">{{ $initialPayload['kpis']['unique_users'] ?? 0 }}</div>
        </div>
        <div class="crm-kpi-card">
            <div class="crm-kpi-label">{{ __('Unique Locations') }}</div>
            <div class="crm-kpi-value" id="hm-kpi-locations">{{ $initialPayload['kpis']['unique_locations'] ?? 0 }}</div>
        </div>
        <div class="crm-kpi-card">
            <div class="crm-kpi-label">{{ __('Device Fingerprints') }}</div>
            <div class="crm-kpi-value" id="hm-kpi-devices">{{ $initialPayload['kpis']['unique_devices'] ?? 0 }}</div>
        </div>
        <div class="crm-kpi-card">
            <div class="crm-kpi-label">{{ __('Unique Identifiers') }}</div>
            <div class="crm-kpi-value" id="hm-kpi-identifiers">{{ $initialPayload['kpis']['unique_identifiers'] ?? 0 }}</div>
        </div>
        <div class="crm-kpi-card">
            <div class="crm-kpi-label">{{ __('Failed / Blocked') }}</div>
            <div class="crm-kpi-value" id="hm-kpi-failed" style="color:var(--crm-danger);">{{ $initialPayload['kpis']['failed_count'] ?? 0 }}</div>
        </div>
    </div>

    {{-- Heatmaps Row: OpenStreetMap Heat Map + Interactive Matrix --}}
    <div class="sa-heatmap-grid-2">
        <div class="crm-card">
            <div class="crm-page-header" style="margin-bottom:0.65rem;">
                <div>
                    <h2 class="crm-card-title" style="margin:0;">{{ __('OpenStreetMap Access Heat Map') }}</h2>
                    <span class="crm-muted" style="font-size:0.78rem;">{{ __('Interactive OpenStreetMap thermal layer & hotspot markers — click to filter') }}</span>
                </div>
            </div>
            <div class="sa-osm-map-wrap">
                <div id="sa-osm-map" class="sa-osm-map"></div>
            </div>
            <div id="sa-hotspot-pills" class="sa-hotspot-pills"></div>
            <div class="sa-heat-legend">
                <span>{{ __('Low Intensity') }}</span>
                <span class="sa-heat-legend-bar"></span>
                <span>{{ __('High Intensity') }}</span>
            </div>
        </div>

        <div class="crm-card">
            <div class="sa-matrix-tabs">
                <button type="button" class="sa-matrix-tab active" data-matrix="location-device">{{ __('Location × Device') }}</button>
                <button type="button" class="sa-matrix-tab" data-matrix="time-grid">{{ __('Day × Hour') }}</button>
                <button type="button" class="sa-matrix-tab" data-matrix="identifier-status">{{ __('Identifier × Status') }}</button>
            </div>
            <div id="sa-matrix-container" style="overflow-x:auto;"></div>
            <div class="sa-heat-legend">
                <span>{{ __('Cool') }}</span>
                <span class="sa-heat-legend-bar"></span>
                <span>{{ __('Hot') }}</span>
                <span class="crm-muted" style="margin-left:auto;">{{ __('Click any cell to filter') }}</span>
            </div>
        </div>
    </div>

    {{-- Breakdowns Row --}}
    <div class="sa-heatmap-grid-3">
        <div class="crm-card">
            <h2 class="crm-card-title">{{ __('Device & OS Distribution') }}</h2>
            <div id="sa-breakdown-devices" class="sa-bar-list"></div>
            <hr style="border:none;border-top:1px solid var(--crm-border);margin:0.75rem 0;">
            <div id="sa-breakdown-os" class="sa-bar-list"></div>
        </div>
        <div class="crm-card">
            <h2 class="crm-card-title">{{ __('Browser Distribution') }}</h2>
            <div id="sa-breakdown-browsers" class="sa-bar-list"></div>
        </div>
        <div class="crm-card">
            <h2 class="crm-card-title">{{ __('Top Access Identifiers') }}</h2>
            <div class="crm-table-wrap">
                <table class="crm-table">
                    <thead>
                        <tr>
                            <th>{{ __('Type') }}</th>
                            <th>{{ __('Identifier') }}</th>
                            <th>{{ __('Hits') }}</th>
                            <th>{{ __('Failed') }}</th>
                        </tr>
                    </thead>
                    <tbody id="sa-top-identifiers-tbody"></tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Synchronized Listing Table --}}
    <div class="crm-card">
        <div class="crm-page-header" style="margin-bottom:0.75rem;">
            <div>
                <h2 class="crm-card-title" style="margin:0;">{{ __('Filtered User Access Listing') }}</h2>
                <span class="crm-muted" id="sa-listing-meta" style="font-size:0.78rem;"></span>
            </div>
            <div class="crm-toolbar">
                <button type="button" id="sa-page-prev" class="crm-btn crm-btn-secondary crm-btn-sm">{{ __('Previous') }}</button>
                <span id="sa-page-indicator" class="crm-muted" style="font-size:0.82rem;"></span>
                <button type="button" id="sa-page-next" class="crm-btn crm-btn-secondary crm-btn-sm">{{ __('Next') }}</button>
            </div>
        </div>
        <div class="crm-table-wrap">
            <table class="crm-table">
                <thead>
                    <tr>
                        <th>{{ __('Timestamp') }}</th>
                        <th>{{ __('User') }}</th>
                        <th>{{ __('Organization') }}</th>
                        <th>{{ __('Location & IP') }}</th>
                        <th>{{ __('Device Info') }}</th>
                        <th>{{ __('Identifiers') }}</th>
                        <th>{{ __('Event & Status') }}</th>
                        <th>{{ __('Inspect') }}</th>
                    </tr>
                </thead>
                <tbody id="sa-access-listing-tbody">
                    <tr>
                        <td colspan="8" class="crm-muted">{{ __('Loading access telemetry...') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Detail Modal --}}
    <div id="sa-access-detail-modal" class="crm-modal" style="display:none;">
        <div class="crm-modal-backdrop" onclick="CrmUi.closeModal('#sa-access-detail-modal')"></div>
        <div class="crm-modal-dialog" style="max-width:640px;">
            <div class="crm-modal-header">
                <h3>{{ __('Access Telemetry Details') }}</h3>
                <button type="button" class="crm-modal-close" onclick="CrmUi.closeModal('#sa-access-detail-modal')">&times;</button>
            </div>
            <div class="crm-modal-body" id="sa-access-detail-body"></div>
        </div>
    </div>

    @push('styles')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    @endpush

    @push('scripts')
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
        <script src="https://unpkg.com/leaflet.heat@0.2.0/dist/leaflet-heat.js" crossorigin=""></script>
        <script>
            (function ($) {
                const DATA_URL = @json(route('ajax.superadmin.access-heatmap.data'));
                const EXPORT_URL = @json(route('superadmin.access-heatmap.export'));
                let state = {
                    payload: @json($initialPayload),
                    activeMatrix: 'location-device',
                    page: 1,
                    perPage: 50,
                    map: null,
                    heatLayer: null,
                    markerLayer: null
                };

                function esc(val) {
                    return String(val ?? '').replace(/[&<>"']/g, function (c) {
                        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
                    });
                }

                function heatColor(val, max) {
                    if (!val || val <= 0) return { bg: '#f1f5f9', fg: '#64748b' };
                    const ratio = Math.min(1, val / Math.max(1, max));
                    if (ratio < 0.25) return { bg: '#e0e7ff', fg: '#312e81' };
                    if (ratio < 0.5) return { bg: '#a5b4fc', fg: '#1e1b4b' };
                    if (ratio < 0.75) return { bg: '#fbbf24', fg: '#451a03' };
                    return { bg: '#ef4444', fg: '#ffffff' };
                }

                function getFilters() {
                    const params = {};
                    $('#sa-heatmap-filter-form').serializeArray().forEach(function (item) {
                        if (item.value !== '') params[item.name] = item.value;
                    });
                    return params;
                }

                function setFilterAndReload(key, value) {
                    const $el = $('#sa-heatmap-filter-form [name="' + key + '"]');
                    if ($el.length) {
                        $el.val(value);
                    }
                    state.page = 1;
                    fetchHeatmapData();
                }

                function renderChips(filters) {
                    const labels = {
                        organization_id: 'Org',
                        user_id: 'User',
                        event_type: 'Event',
                        status: 'Status',
                        country: 'Country',
                        city: 'City',
                        device_type: 'Device',
                        os: 'OS',
                        browser: 'Browser',
                        identifier_type: 'Identifier Type',
                        identifier: 'Search',
                        date_from: 'From',
                        date_to: 'To'
                    };
                    const $chips = $('#sa-active-chips').empty();
                    Object.keys(filters).forEach(function (k) {
                        const $chip = $('<span class="sa-chip"></span>');
                        $chip.append(esc(labels[k] || k) + ': ' + esc(filters[k]) + ' ');
                        const $btn = $('<button type="button" aria-label="Remove">&times;</button>').on('click', function () {
                            setFilterAndReload(k, '');
                        });
                        $chip.append($btn);
                        $chips.append($chip);
                    });
                }

                function initOsmMap() {
                    if (state.map || typeof L === 'undefined') return;
                    state.map = L.map('sa-osm-map', {
                        center: [22.0, 20.0],
                        zoom: 2,
                        minZoom: 1,
                        maxZoom: 16,
                        worldCopyJump: true
                    });

                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; OpenStreetMap contributors',
                        maxZoom: 18
                    }).addTo(state.map);

                    state.markerLayer = L.layerGroup().addTo(state.map);
                }

                function renderGeoMap(hotspots) {
                    const $pills = $('#sa-hotspot-pills').empty();
                    initOsmMap();

                    if (state.map && state.heatLayer) {
                        state.map.removeLayer(state.heatLayer);
                        state.heatLayer = null;
                    }
                    if (state.markerLayer) {
                        state.markerLayer.clearLayers();
                    }

                    if (!hotspots || hotspots.length === 0) {
                        $pills.append('<span class="crm-muted" style="font-size:0.78rem;">No geographic access data for current filters.</span>');
                        return;
                    }

                    const maxCount = Math.max.apply(null, hotspots.map(h => h.access_count).concat([1]));
                    const heatPoints = [];
                    const bounds = [];

                    hotspots.forEach(function (spot) {
                        const lat = Number(spot.latitude);
                        const lon = Number(spot.longitude);
                        if (Number.isNaN(lat) || Number.isNaN(lon)) return;

                        const intensity = Math.max(0.25, spot.access_count / maxCount);
                        heatPoints.push([lat, lon, intensity]);
                        bounds.push([lat, lon]);

                        if (state.markerLayer) {
                            const isHot = intensity >= 0.5 || spot.failed_count > 0;
                            const marker = L.circleMarker([lat, lon], {
                                radius: 5 + intensity * 8,
                                color: '#ffffff',
                                weight: 1.5,
                                fillColor: isHot ? '#ef4444' : '#4f46e5',
                                fillOpacity: 0.75
                            });

                            marker.bindTooltip(
                                '<strong>' + esc(spot.city) + ', ' + esc(spot.country) + '</strong><br>' +
                                'Accesses: <strong>' + spot.access_count + '</strong><br>' +
                                'Unique Users: ' + spot.unique_users + '<br>' +
                                'Failed/Blocked: ' + spot.failed_count,
                                { direction: 'top' }
                            );

                            marker.on('click', function () {
                                setFilterAndReload('country', spot.country);
                            });

                            marker.addTo(state.markerLayer);
                        }
                    });

                    if (state.map && typeof L.heatLayer === 'function' && heatPoints.length > 0) {
                        state.heatLayer = L.heatLayer(heatPoints, {
                            radius: 28,
                            blur: 20,
                            maxZoom: 10,
                            gradient: { 0.2: '#38bdf8', 0.5: '#6366f1', 0.75: '#f59e0b', 1.0: '#ef4444' }
                        }).addTo(state.map);
                    }

                    if (state.map && bounds.length > 0) {
                        if (bounds.length === 1) {
                            state.map.setView(bounds[0], 5);
                        } else {
                            state.map.fitBounds(bounds, { padding: [28, 28], maxZoom: 6 });
                        }
                    }

                    hotspots.slice(0, 8).forEach(function (spot) {
                        const $pill = $('<button type="button" class="sa-hotspot-pill"></button>')
                            .html('<span>' + esc(spot.city) + ' (' + esc(spot.country_code) + ')</span><strong>' + spot.access_count + '</strong>')
                            .on('click', function () {
                                setFilterAndReload('country', spot.country);
                            });
                        $pills.append($pill);
                    });
                }

                function renderMatrix(heatmap) {
                    const $wrap = $('#sa-matrix-container').empty();

                    if (state.activeMatrix === 'location-device') {
                        const m = heatmap.location_device_matrix;
                        if (!m.rows || m.rows.length === 0) {
                            $wrap.html('<p class="crm-muted">No location/device data for current filters.</p>');
                            return;
                        }
                        let html = '<table class="sa-heat-table"><thead><tr><th class="sa-heat-row-label">Country</th>';
                        m.columns.forEach(c => { html += '<th>' + esc(c) + '</th>'; });
                        html += '</tr></thead><tbody>';
                        m.rows.forEach(row => {
                            html += '<tr><th class="sa-heat-row-label" title="' + esc(row.country) + '">' + esc(row.country) + '</th>';
                            m.columns.forEach(col => {
                                const val = row.cells[col] || 0;
                                const color = heatColor(val, m.max);
                                html += '<td class="sa-heat-cell" data-country="' + esc(row.country) + '" data-device="' + esc(col) + '" style="background:' + color.bg + ';color:' + color.fg + ';">' + val + '</td>';
                            });
                            html += '</tr>';
                        });
                        html += '</tbody></table>';
                        $wrap.html(html);
                        $wrap.find('.sa-heat-cell').on('click', function () {
                            $('#sa-heatmap-filter-form [name="country"]').val($(this).data('country'));
                            $('#sa-heatmap-filter-form [name="device_type"]').val($(this).data('device'));
                            state.page = 1;
                            fetchHeatmapData();
                        });
                        return;
                    }

                    if (state.activeMatrix === 'time-grid') {
                        const t = heatmap.time_matrix;
                        let html = '<div class="sa-time-grid"><div></div>';
                        for (let h = 0; h < 24; h++) {
                            html += '<div style="text-align:center;color:var(--crm-text-muted);">' + (h % 3 === 0 ? String(h).padStart(2, '0') : '') + '</div>';
                        }
                        t.days.forEach((day, dIdx) => {
                            html += '<div style="font-weight:600;color:var(--crm-text-muted);">' + esc(day) + '</div>';
                            for (let h = 0; h < 24; h++) {
                                const val = (t.grid[dIdx] && t.grid[dIdx][h]) ? t.grid[dIdx][h] : 0;
                                const color = heatColor(val, t.max);
                                html += '<div class="sa-time-cell" title="' + esc(day) + ' ' + String(h).padStart(2, '0') + ':00 — ' + val + ' accesses" style="background:' + color.bg + ';color:' + color.fg + ';">' + (val > 0 ? val : '') + '</div>';
                            }
                        });
                        html += '</div>';
                        $wrap.html(html);
                        return;
                    }

                    const im = heatmap.identifier_matrix;
                    const statuses = ['success', 'failed', 'blocked'];
                    let html = '<table class="sa-heat-table"><thead><tr><th class="sa-heat-row-label">Identifier Type</th><th>Success</th><th>Failed</th><th>Blocked</th></tr></thead><tbody>';
                    Object.keys(im.rows).forEach(iType => {
                        const row = im.rows[iType];
                        html += '<tr><th class="sa-heat-row-label">' + esc(iType.replace('_', ' ')) + '</th>';
                        statuses.forEach(st => {
                            const val = row[st] || 0;
                            const color = heatColor(val, im.max);
                            html += '<td class="sa-heat-cell" data-itype="' + esc(iType) + '" data-status="' + esc(st) + '" style="background:' + color.bg + ';color:' + color.fg + ';">' + val + '</td>';
                        });
                        html += '</tr>';
                    });
                    html += '</tbody></table>';
                    $wrap.html(html);
                    $wrap.find('.sa-heat-cell').on('click', function () {
                        $('#sa-heatmap-filter-form [name="identifier_type"]').val($(this).data('itype'));
                        $('#sa-heatmap-filter-form [name="status"]').val($(this).data('status'));
                        state.page = 1;
                        fetchHeatmapData();
                    });
                }

                function renderBarList(selector, items, filterKey) {
                    const $el = $(selector).empty();
                    if (!items || items.length === 0) {
                        $el.html('<span class="crm-muted" style="font-size:0.78rem;">No data</span>');
                        return;
                    }
                    const max = Math.max.apply(null, items.map(i => i.total).concat([1]));
                    items.forEach(item => {
                        const pct = Math.round((item.total / max) * 100);
                        const $row = $('<div style="cursor:pointer;"></div>')
                            .html(
                                '<div class="sa-bar-item-head"><span>' + esc(item.label) + '</span><strong>' + item.total + '</strong></div>' +
                                '<div class="sa-bar-track"><div class="sa-bar-fill" style="width:' + pct + '%;"></div></div>'
                            )
                            .on('click', function () {
                                setFilterAndReload(filterKey, item.label);
                            });
                        $el.append($row);
                    });
                }

                function renderTopIdentifiers(items) {
                    const $tbody = $('#sa-top-identifiers-tbody').empty();
                    if (!items || items.length === 0) {
                        $tbody.html('<tr><td colspan="4" class="crm-muted">No identifiers recorded.</td></tr>');
                        return;
                    }
                    items.forEach(item => {
                        const $tr = $('<tr style="cursor:pointer;"></tr>')
                            .html(
                                '<td><span class="crm-badge">' + esc(item.identifier_type) + '</span></td>' +
                                '<td style="max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="' + esc(item.identifier_value) + '">' + esc(item.identifier_value) + '</td>' +
                                '<td><strong>' + item.total + '</strong></td>' +
                                '<td>' + (item.failed_count > 0 ? '<span style="color:var(--crm-danger);font-weight:600;">' + item.failed_count + '</span>' : '0') + '</td>'
                            )
                            .on('click', function () {
                                setFilterAndReload('identifier', item.identifier_value);
                            });
                        $tbody.append($tr);
                    });
                }

                function renderListing(listing) {
                    const $tbody = $('#sa-access-listing-tbody').empty();
                    $('#sa-listing-meta').text('Showing ' + listing.data.length + ' of ' + listing.total + ' matching access events');
                    $('#sa-page-indicator').text('Page ' + listing.current_page + ' / ' + listing.last_page);
                    $('#sa-page-prev').prop('disabled', listing.current_page <= 1);
                    $('#sa-page-next').prop('disabled', listing.current_page >= listing.last_page);

                    if (!listing.data || listing.data.length === 0) {
                        $tbody.html('<tr><td colspan="8" class="crm-muted">No access records match the selected filters.</td></tr>');
                        return;
                    }

                    listing.data.forEach(row => {
                        const statusClass = row.status === 'success' ? 'crm-badge-success' : 'crm-badge-danger';
                        const $tr = $('<tr></tr>').html(
                            '<td><code>' + esc(row.accessed_at_human) + '</code></td>' +
                            '<td><strong>' + esc(row.user_name) + '</strong><br><span class="crm-muted" style="font-size:0.75rem;">' + esc(row.user_email) + ' · ' + esc(row.user_role) + '</span></td>' +
                            '<td>' + esc(row.organization_name) + '</td>' +
                            '<td><strong>' + esc(row.city) + ', ' + esc(row.country_code) + '</strong><br><span class="crm-muted" style="font-size:0.75rem;">' + esc(row.ip_address || '—') + '</span></td>' +
                            '<td>' + esc(row.device_type) + ' · ' + esc(row.os) + '<br><span class="crm-muted" style="font-size:0.75rem;">' + esc(row.browser) + '</span></td>' +
                            '<td><span class="crm-badge">' + esc(row.identifier_type) + '</span> <code>' + esc(row.identifier_value || '—') + '</code><br><span class="crm-muted" style="font-size:0.72rem;">FP: ' + esc(row.device_fingerprint || '—') + '</span></td>' +
                            '<td><span class="crm-badge">' + esc(row.event_type) + '</span> <span class="crm-badge ' + statusClass + '">' + esc(row.status) + '</span></td>' +
                            '<td><button type="button" class="crm-btn crm-btn-secondary crm-btn-sm sa-inspect-btn">Details</button></td>'
                        );
                        $tr.find('.sa-inspect-btn').on('click', function () {
                            $('#sa-access-detail-body').html(
                                '<table class="crm-table">' +
                                '<tr><th>User</th><td>' + esc(row.user_name) + ' (' + esc(row.user_email) + ')</td></tr>' +
                                '<tr><th>Organization</th><td>' + esc(row.organization_name) + '</td></tr>' +
                                '<tr><th>Location</th><td>' + esc(row.city) + ', ' + esc(row.region || '') + ', ' + esc(row.country) + ' (' + esc(row.latitude) + ', ' + esc(row.longitude) + ')</td></tr>' +
                                '<tr><th>IP Address / Hash</th><td><code>' + esc(row.ip_address) + '</code> / <code>' + esc(row.ip_hash) + '</code></td></tr>' +
                                '<tr><th>Device</th><td>' + esc(row.device_type) + ' · ' + esc(row.os) + ' · ' + esc(row.browser) + '</td></tr>' +
                                '<tr><th>Identifiers</th><td>Type: ' + esc(row.identifier_type) + ' | Value: <code>' + esc(row.identifier_value) + '</code><br>Session: <code>' + esc(row.session_id || '—') + '</code><br>Fingerprint: <code>' + esc(row.device_fingerprint || '—') + '</code></td></tr>' +
                                '<tr><th>Path & Method</th><td><code>' + esc(row.request_path) + '</code> (' + esc(row.auth_method) + ')</td></tr>' +
                                '<tr><th>User-Agent</th><td><code style="word-break:break-all;font-size:0.75rem;">' + esc(row.user_agent || '—') + '</code></td></tr>' +
                                '</table>'
                            );
                            CrmUi.openModal('#sa-access-detail-modal');
                        });
                        $tbody.append($tr);
                    });
                }

                function renderAll(payload) {
                    state.payload = payload;
                    const k = payload.kpis || {};
                    $('#hm-kpi-total').text(k.total_accesses ?? 0);
                    $('#hm-kpi-users').text(k.unique_users ?? 0);
                    $('#hm-kpi-locations').text(k.unique_locations ?? 0);
                    $('#hm-kpi-devices').text(k.unique_devices ?? 0);
                    $('#hm-kpi-identifiers').text(k.unique_identifiers ?? 0);
                    $('#hm-kpi-failed').text(k.failed_count ?? 0);

                    renderGeoMap(payload.heatmap.geo_hotspots || []);
                    renderMatrix(payload.heatmap);
                    renderBarList('#sa-breakdown-devices', payload.breakdowns.by_device, 'device_type');
                    renderBarList('#sa-breakdown-os', payload.breakdowns.by_os, 'os');
                    renderBarList('#sa-breakdown-browsers', payload.breakdowns.by_browser, 'browser');
                    renderTopIdentifiers(payload.breakdowns.top_identifiers || []);
                    renderListing(payload.listing);
                }

                function fetchHeatmapData() {
                    const filters = getFilters();
                    renderChips(filters);
                    const query = $.param(Object.assign({}, filters, { page: state.page, per_page: state.perPage }));
                    $('#sa-heatmap-export-btn').attr('href', EXPORT_URL + '?' + $.param(filters));

                    $.getJSON(DATA_URL + '?' + query, function (res) {
                        renderAll(res);
                    });
                }

                $(function () {
                    const initialFilters = getFilters();
                    renderChips(initialFilters);
                    renderAll(state.payload);

                    $('#sa-toggle-adv-filters').on('click', function () {
                        $('#sa-advanced-filters').slideToggle(120);
                    });

                    $('#sa-heatmap-filter-form').on('submit', function (e) {
                        e.preventDefault();
                        state.page = 1;
                        fetchHeatmapData();
                    });

                    $('#sa-heatmap-reset-btn').on('click', function () {
                        $('#sa-heatmap-filter-form')[0].reset();
                        state.page = 1;
                        fetchHeatmapData();
                    });

                    $('.sa-matrix-tab').on('click', function () {
                        $('.sa-matrix-tab').removeClass('active');
                        $(this).addClass('active');
                        state.activeMatrix = $(this).data('matrix');
                        renderMatrix(state.payload.heatmap);
                    });

                    $('#sa-page-prev').on('click', function () {
                        if (state.page > 1) {
                            state.page--;
                            fetchHeatmapData();
                        }
                    });

                    $('#sa-page-next').on('click', function () {
                        if (state.page < (state.payload.listing.last_page || 1)) {
                            state.page++;
                            fetchHeatmapData();
                        }
                    });
                });
            })(jQuery);
        </script>
    @endpush
@endsection
