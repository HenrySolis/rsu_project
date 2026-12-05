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

    function normalizeRing(points) {
        var ring = [];
        (points || []).forEach(function (point) {
            var lat = Array.isArray(point) ? Number(point[0]) : Number(point && point.latitude);
            var lng = Array.isArray(point) ? Number(point[1]) : Number(point && point.longitude);
            if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
                return;
            }
            var last = ring[ring.length - 1];
            if (!last || Math.abs(last[0] - lng) > 1e-11 || Math.abs(last[1] - lat) > 1e-11) {
                ring.push([lng, lat]);
            }
        });
        if (ring.length > 1) {
            var first = ring[0];
            var tail = ring[ring.length - 1];
            if (Math.abs(first[0] - tail[0]) <= 1e-11 && Math.abs(first[1] - tail[1]) <= 1e-11) {
                ring.pop();
            }
        }
        return ring;
    }

    function ringBounds(ring) {
        var minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
        ring.forEach(function (p) {
            if (p[0] < minX) minX = p[0];
            if (p[0] > maxX) maxX = p[0];
            if (p[1] < minY) minY = p[1];
            if (p[1] > maxY) maxY = p[1];
        });
        return { minX: minX, minY: minY, maxX: maxX, maxY: maxY };
    }

    function orient(p, q, r) {
        return (q[0] - p[0]) * (r[1] - p[1]) - (q[1] - p[1]) * (r[0] - p[0]);
    }

    function segmentsProperlyIntersect(p1, p2, q1, q2) {
        var eps = 1e-11;
        var o1 = orient(p1, p2, q1);
        var o2 = orient(p1, p2, q2);
        var o3 = orient(q1, q2, p1);
        var o4 = orient(q1, q2, p2);

        return ((o1 > eps && o2 < -eps) || (o1 < -eps && o2 > eps)) &&
            ((o3 > eps && o4 < -eps) || (o3 < -eps && o4 > eps));
    }

    function pointOnSegment(p, a, b) {
        var eps = 1e-10;
        if (Math.abs(orient(a, b, p)) > eps) {
            return false;
        }
        return p[0] >= Math.min(a[0], b[0]) - eps &&
            p[0] <= Math.max(a[0], b[0]) + eps &&
            p[1] >= Math.min(a[1], b[1]) - eps &&
            p[1] <= Math.max(a[1], b[1]) + eps;
    }

    function pointStrictlyInPolygon(p, ring) {
        var inside = false;
        for (var i = 0, j = ring.length - 1; i < ring.length; j = i++) {
            var a = ring[j];
            var b = ring[i];
            if (pointOnSegment(p, a, b)) {
                return false;
            }
            var crosses = (a[1] > p[1]) !== (b[1] > p[1]);
            if (crosses) {
                var intersectX = a[0] + ((p[1] - a[1]) * (b[0] - a[0])) / (b[1] - a[1]);
                if (p[0] < intersectX) {
                    inside = !inside;
                }
            }
        }
        return inside;
    }

    function interiorSamplePoint(ring) {
        var ys = ring.map(function (p) { return p[1]; }).sort(function (a, b) { return a - b; });
        var uniqueYs = [];
        ys.forEach(function (y) {
            if (!uniqueYs.length || Math.abs(y - uniqueYs[uniqueYs.length - 1]) > 1e-11) {
                uniqueYs.push(y);
            }
        });
        if (uniqueYs.length < 2) {
            return null;
        }
        var yMid = (uniqueYs[0] + uniqueYs[1]) / 2;
        var xs = [];
        for (var i = 0, j = ring.length - 1; i < ring.length; j = i++) {
            var a = ring[j];
            var b = ring[i];
            if ((a[1] <= yMid && b[1] > yMid) || (b[1] <= yMid && a[1] > yMid)) {
                xs.push(a[0] + ((yMid - a[1]) * (b[0] - a[0])) / (b[1] - a[1]));
            }
        }
        xs.sort(function (a, b) { return a - b; });
        if (xs.length < 2) {
            return null;
        }
        return [(xs[0] + xs[1]) / 2, yMid];
    }

    function polygonsOverlap(pointsA, pointsB) {
        var ringA = normalizeRing(pointsA);
        var ringB = normalizeRing(pointsB);
        if (ringA.length < 3 || ringB.length < 3) {
            return false;
        }

        var bA = ringBounds(ringA);
        var bB = ringBounds(ringB);
        if (bA.maxX < bB.minX || bB.maxX < bA.minX || bA.maxY < bB.minY || bB.maxY < bA.minY) {
            return false;
        }

        for (var i = 0; i < ringA.length; i++) {
            var a1 = ringA[i];
            var a2 = ringA[(i + 1) % ringA.length];
            for (var j = 0; j < ringB.length; j++) {
                var b1 = ringB[j];
                var b2 = ringB[(j + 1) % ringB.length];
                if (segmentsProperlyIntersect(a1, a2, b1, b2)) {
                    return true;
                }
            }
        }

        for (var k = 0; k < ringA.length; k++) {
            var va1 = ringA[k];
            var va2 = ringA[(k + 1) % ringA.length];
            var midA = [(va1[0] + va2[0]) / 2, (va1[1] + va2[1]) / 2];
            if (pointStrictlyInPolygon(va1, ringB) || pointStrictlyInPolygon(midA, ringB)) {
                return true;
            }
        }

        for (var m = 0; m < ringB.length; m++) {
            var vb1 = ringB[m];
            var vb2 = ringB[(m + 1) % ringB.length];
            var midB = [(vb1[0] + vb2[0]) / 2, (vb1[1] + vb2[1]) / 2];
            if (pointStrictlyInPolygon(vb1, ringA) || pointStrictlyInPolygon(midB, ringA)) {
                return true;
            }
        }

        var sampleA = interiorSamplePoint(ringA);
        if (sampleA && pointStrictlyInPolygon(sampleA, ringB)) {
            return true;
        }

        var sampleB = interiorSamplePoint(ringB);
        if (sampleB && pointStrictlyInPolygon(sampleB, ringA)) {
            return true;
        }

        return false;
    }

    function findOverlappingZones(points, referenceZones) {
        if (!points || points.length < 3 || !referenceZones || !referenceZones.length) {
            return [];
        }

        return referenceZones.filter(function (zone) {
            return polygonsOverlap(points, zone.coordinates || []);
        });
    }

    global.RsuZoneMapLayers = {
        palette: palette,
        colorForIndex: colorForIndex,
        polygonStyle: polygonStyle,
        addUsedZoneLayers: addUsedZoneLayers,
        legendHtml: legendHtml,
        polygonsOverlap: polygonsOverlap,
        findOverlappingZones: findOverlappingZones
    };
})(window);
