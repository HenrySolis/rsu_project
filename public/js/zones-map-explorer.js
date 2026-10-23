(function () {
    'use strict';

    var root = document.getElementById('zonesMapExplorer');
    if (!root || !window.L) {
        return;
    }

    var config = {};
    try {
        config = JSON.parse(root.dataset.config || '{}');
    } catch (error) {
        config = {};
    }

    var zones = config.zones || [];
    var districtBoundaries = config.districtBoundaries || {};
    var defaultMapView = config.defaultMapView || { latitude: -6.7535, longitude: -79.8435, zoom: 14 };
    var zonePalette = ['#8b5cf6', '#22c55e', '#ef4444', '#f59e0b', '#38bdf8', '#ec4899', '#14b8a6', '#f97316'];

    var departmentSelect = document.getElementById('explorerDepartment');
    var provinceSelect = document.getElementById('explorerProvince');
    var districtSelect = document.getElementById('explorerDistrict');
    var locationLabel = document.getElementById('explorerLocationLabel');
    var statFound = document.getElementById('statZonesFound');
    var statActive = document.getElementById('statZonesActive');
    var statPoints = document.getElementById('statTotalPoints');
    var footerCount = document.getElementById('explorerFooterCount');
    var mapElement = document.getElementById('explorerMap');

    var map = L.map(mapElement, { zoomControl: true }).setView(
        [defaultMapView.latitude, defaultMapView.longitude],
        defaultMapView.zoom
    );

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    var districtLayer = null;
    var zoneLayerGroup = L.layerGroup().addTo(map);

    function escapeHtml(value) {
        return $('<div>').text(value == null ? '' : String(value)).html();
    }

    function titleCase(value) {
        return String(value || '')
            .toLowerCase()
            .replace(/\b([\p{L}\p{N}])/gu, function (match) {
                return match.toUpperCase();
            });
    }

    function selectedDistrictId() {
        return Number(districtSelect.value || 0);
    }

    function filteredZones() {
        var districtId = selectedDistrictId();
        if (!districtId) {
            return [];
        }

        return zones.filter(function (zone) {
            return Number(zone.ubigeo_district_id) === districtId;
        });
    }

    function districtBoundaryForSelection() {
        var option = districtSelect.options[districtSelect.selectedIndex];
        var code = option ? option.getAttribute('data-code') : '';
        if (!code || !districtBoundaries[code]) {
            return null;
        }

        return districtBoundaries[code];
    }

    function updateLocationLabel() {
        var district = districtSelect.options[districtSelect.selectedIndex];
        var province = provinceSelect.options[provinceSelect.selectedIndex];
        var department = departmentSelect.options[departmentSelect.selectedIndex];

        if (!district || !district.value) {
            locationLabel.textContent = 'Seleccione departamento, provincia y distrito';
            return;
        }

        locationLabel.textContent = [
            titleCase(district.textContent),
            titleCase(province.textContent),
            titleCase(department.textContent)
        ].join(', ');
    }

    function updateStats(list) {
        var active = list.filter(function (zone) { return zone.status === 'Activo'; });
        var points = list.reduce(function (total, zone) {
            return total + (zone.coordinate_count || (zone.coordinates || []).length);
        }, 0);

        statFound.textContent = String(list.length);
        statActive.textContent = String(active.length);
        statPoints.textContent = String(points);
        footerCount.textContent = list.length + ' ZONAS ENCONTRADAS EN ESTA UBICACIÓN';
    }

    function popupContent(zone) {
        var points = zone.coordinate_count || (zone.coordinates || []).length;
        var statusClass = zone.status === 'Activo' ? 'badge-active' : 'badge-inactive';
        var description = zone.description ? '<p class="zone-popup-desc">' + escapeHtml(zone.description) + '</p>' : '';

        return (
            '<div class="zone-popup">' +
            '<h6 class="zone-popup-title">' + escapeHtml(zone.name) + '</h6>' +
            '<div class="zone-popup-badges">' +
            '<span class="zone-popup-badge ' + statusClass + '">' + escapeHtml(zone.status) + '</span>' +
            '<span class="zone-popup-badge badge-points">' + points + ' PUNTOS</span>' +
            '</div>' +
            description +
            '</div>'
        );
    }

    function drawDistrictBoundary() {
        if (districtLayer) {
            map.removeLayer(districtLayer);
            districtLayer = null;
        }

        var boundary = districtBoundaryForSelection();
        if (!boundary || boundary.length < 3) {
            return null;
        }

        var points = boundary.map(function (point) { return [point.latitude, point.longitude]; });
        districtLayer = L.polygon(points, {
            color: '#0f3557',
            weight: 3,
            fillColor: '#0f3557',
            fillOpacity: 0.06,
            dashArray: null
        }).addTo(map);

        return districtLayer.getBounds();
    }

    function drawZones(list) {
        zoneLayerGroup.clearLayers();
        var bounds = [];

        list.forEach(function (zone, index) {
            var points = (zone.coordinates || []).map(function (point) {
                return [point.latitude, point.longitude];
            });

            if (points.length < 3) {
                return;
            }

            var active = zone.status === 'Activo';
            var color = zonePalette[index % zonePalette.length];
            var polygon = L.polygon(points, {
                color: color,
                weight: 2,
                fillColor: color,
                fillOpacity: active ? 0.38 : 0.16,
                dashArray: active ? null : '6 5'
            });

            polygon.bindPopup(popupContent(zone), { maxWidth: 280, className: 'zone-explorer-popup' });
            polygon.bindTooltip(escapeHtml(zone.name), { sticky: true });
            zoneLayerGroup.addLayer(polygon);
            bounds.push(polygon.getBounds());
        });

        return bounds;
    }

    function fitMapToContent(zoneBounds, districtBounds) {
        var layers = [];

        if (districtBounds) {
            layers.push(districtBounds);
        }

        zoneBounds.forEach(function (bound) {
            layers.push(bound);
        });

        if (!layers.length) {
            map.setView([defaultMapView.latitude, defaultMapView.longitude], defaultMapView.zoom);
            return;
        }

        map.fitBounds(L.latLngBounds(layers), { padding: [28, 28], maxZoom: 15 });
    }

    function refreshMap() {
        updateLocationLabel();
        var list = filteredZones();
        updateStats(list);
        var districtBounds = drawDistrictBoundary();
        var zoneBounds = drawZones(list);
        fitMapToContent(zoneBounds, districtBounds);
        window.setTimeout(function () { map.invalidateSize(); }, 120);
    }

    function setSelectOptions(select, items, placeholder, selectedId) {
        select.innerHTML = '';
        var placeholderOption = document.createElement('option');
        placeholderOption.value = '';
        placeholderOption.textContent = placeholder;
        select.appendChild(placeholderOption);

        items.forEach(function (item) {
            var option = document.createElement('option');
            option.value = String(item.id);
            option.textContent = titleCase(item.name);
            if (item.code) {
                option.setAttribute('data-code', item.code);
            }
            if (Number(selectedId) === Number(item.id)) {
                option.selected = true;
            }
            select.appendChild(option);
        });

        select.disabled = items.length === 0;
        select.classList.toggle('has-value', Boolean(select.value));
    }

    function loadProvinces(departmentId, selectedProvinceId, selectedDistrictId) {
        if (!departmentId) {
            setSelectOptions(provinceSelect, [], 'Seleccione provincia...', '');
            setSelectOptions(districtSelect, [], 'Seleccione distrito...', '');
            refreshMap();
            return;
        }

        fetch(config.routes.provinces.replace('__ID__', departmentId), {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(function (response) { return response.json(); })
            .then(function (payload) {
                setSelectOptions(provinceSelect, payload.data || [], 'Seleccione provincia...', selectedProvinceId);
                loadDistricts(provinceSelect.value, selectedDistrictId);
            })
            .catch(function () {
                setSelectOptions(provinceSelect, [], 'Seleccione provincia...', '');
                setSelectOptions(districtSelect, [], 'Seleccione distrito...', '');
                refreshMap();
            });
    }

    function loadDistricts(provinceId, selectedDistrictId) {
        if (!provinceId) {
            setSelectOptions(districtSelect, [], 'Seleccione distrito...', '');
            refreshMap();
            return;
        }

        fetch(config.routes.districts.replace('__ID__', provinceId), {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(function (response) { return response.json(); })
            .then(function (payload) {
                setSelectOptions(districtSelect, payload.data || [], 'Seleccione distrito...', selectedDistrictId);
                refreshMap();
            })
            .catch(function () {
                setSelectOptions(districtSelect, [], 'Seleccione distrito...', '');
                refreshMap();
            });
    }

    departmentSelect.addEventListener('change', function () {
        loadProvinces(departmentSelect.value, '', '');
    });

    provinceSelect.addEventListener('change', function () {
        loadDistricts(provinceSelect.value, '');
    });

    districtSelect.addEventListener('change', refreshMap);

    document.getElementById('btnExplorerFitDistrict').addEventListener('click', function () {
        var districtBounds = drawDistrictBoundary();
        if (districtBounds) {
            map.fitBounds(districtBounds, { padding: [28, 28], maxZoom: 15 });
        }
    });

    document.getElementById('btnExplorerFitZones').addEventListener('click', function () {
        var list = filteredZones();
        var zoneBounds = [];
        list.forEach(function (zone) {
            var points = (zone.coordinates || []).map(function (point) {
                return [point.latitude, point.longitude];
            });
            if (points.length >= 3) {
                zoneBounds.push(L.polygon(points).getBounds());
            }
        });
        if (zoneBounds.length) {
            map.fitBounds(L.latLngBounds(zoneBounds), { padding: [28, 28], maxZoom: 16 });
        }
    });

    loadProvinces(
        config.defaultDepartmentId || departmentSelect.value,
        config.defaultProvinceId || '',
        config.defaultDistrictId || ''
    );

    window.setTimeout(function () { map.invalidateSize(); }, 200);
})();
