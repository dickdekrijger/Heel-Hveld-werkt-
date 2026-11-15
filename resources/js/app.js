import L from 'leaflet';

window.L = L;

// Kaart met vacatures. Wordt aangestuurd vanuit Alpine (zie livewire/vacancy-search.blade.php).
window.vacancyMap = (initialMarkers) => ({
    map: null,
    layer: null,
    init() {
        this.map = L.map(this.$refs.canvas, { scrollWheelZoom: false }).setView([51.8255, 4.865], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; OpenStreetMap',
        }).addTo(this.map);
        this.layer = L.layerGroup().addTo(this.map);
        this.render(initialMarkers);
        setTimeout(() => this.map.invalidateSize(), 50);
    },
    render(markers) {
        if (!this.layer) return;
        this.layer.clearLayers();
        const bounds = [];
        const escape = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
        markers.forEach((m) => {
            const marker = L.circleMarker([m.lat, m.lng], {
                radius: 9,
                color: '#ffffff',
                weight: 2,
                fillColor: '#d20929',
                fillOpacity: 0.95,
            });
            marker.bindPopup(`<a href="${escape(m.url)}" style="font-weight:700;color:#18181b">${escape(m.title)}</a><br><span style="color:#6b6b6b">${escape(m.company)}</span>`);
            marker.addTo(this.layer);
            bounds.push([m.lat, m.lng]);
        });
        if (bounds.length > 1) {
            this.map.fitBounds(bounds, { padding: [30, 30], maxZoom: 15 });
        } else if (bounds.length === 1) {
            this.map.setView(bounds[0], 15);
        }
    },
});
