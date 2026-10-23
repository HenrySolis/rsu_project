(function (global) {
    'use strict';

    var palette = ['#8b5cf6', '#22c55e', '#ef4444', '#f59e0b', '#38bdf8', '#ec4899', '#14b8a6', '#f97316'];

    function colorForIndex(index) {
        return palette[index % palette.length];
    }

    function polygonStyle(zone, index) {
        var active = zone.status === 'Activo';
        var color = active ? colorForIndex(index) : '#64748b';

        return {
            color: color,
            weight: active ? 3 : 2,
            fillColor: color,
            fillOpacity: active ? 0.46 : 0.24,
            dashArray: active ? null : '8 6',
            interactive: true
        };
    }

    function popupHtml(zone, escapeHtml) {
        var escape = escapeHtml || function (value) {
            return String(value == null ? '' : value);
        };

        var statusClass = zone.status === 'Activo' ? 'text-success' : 'text-muted';

        return (
            '<div class="zone-used-popup">' +
            '<strong>' + escape(zone.name) + '</strong><br>' +
            '<span class="badge bg-dark">Zona en uso</span> ' +
            '<span class="' + statusClass + ' fw-semibold">' + escape(zone.status) + '</span>' +
            '</div>'
        );
    }

    function addUsedZoneLayers(map, zones, escapeHtml) {
        var bounds = [];

        (zones || []).forEach(function (zone, index) {
            var points = (zone.coordinates || []).map(function (point) {
                return [point.latitude, point.longitude];
            });

            if (points.length < 3) {
                return;
            }

            var polygon = L.polygon(points, polygonStyle(zone, index)).addTo(map);
            polygon.bindPopup(popupHtml(zone, escapeHtml), { className: 'zone-used-leaflet-popup' });
            polygon.bindTooltip((zone.name || 'Zona') + ' · en uso', { sticky: true, direction: 'top' });
            bounds.push(polygon.getBounds());
        });

        return bounds;
    }

    function legendHtml(zones, escapeHtml) {
        var escape = escapeHtml || function (value) {
            return String(value == null ? '' : value);
        };

        var items = (zones || []).filter(function (zone) {
            return (zone.coordinates || []).length >= 3;
        });

        if (!items.length) {
            return '';
        }

        return items.map(function (zone, index) {
            var color = zone.status === 'Activo' ? colorForIndex(index) : '#64748b';
            return (
                '<span class="zone-used-legend-item">' +
                '<span class="zone-used-swatch" style="background:' + color + ';"></span>' +
                escape(zone.name) +
                '</span>'
            );
        }).join('');
    }

    global.RsuZoneMapLayers = {
        palette: palette,
        colorForIndex: colorForIndex,
        polygonStyle: polygonStyle,
        addUsedZoneLayers: addUsedZoneLayers,
        legendHtml: legendHtml
    };
})(window);
