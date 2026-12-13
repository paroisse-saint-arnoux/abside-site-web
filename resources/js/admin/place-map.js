// Carte d'un lieu dans l'admin (resources/views/filament/forms/place-map.blade.php) : MapLibre + tuiles OpenFreeMap,
// comme l'agenda. Le repère suit la latitude et la longitude du formulaire ; le déplacer, ou cliquer sur la carte, les met à jour.

const STYLE = 'https://tiles.openfreemap.org/styles/positron';
const NICE = [7.27, 43.7];

window.abPlaceMap = ({ lat, lng }) => {
    // Hors des données Alpine : un objet MapLibre rendu réactif ralentit tout.
    let map = null;
    let marker = null;
    let maplibregl = null;

    return {
        lat,
        lng,

        point() {
            const lat = parseFloat(this.lat);
            const lng = parseFloat(this.lng);
            return Number.isFinite(lat) && Number.isFinite(lng) ? [lng, lat] : null;
        },

        async init() {
            ({ default: maplibregl } = await import('maplibre-gl'));
            await import('maplibre-gl/dist/maplibre-gl.css');

            const point = this.point();
            try {
                map = new maplibregl.Map({
                    container: this.$refs.map,
                    style: STYLE,
                    center: point ?? NICE,
                    zoom: point ? 16 : 9,
                    attributionControl: { compact: true },
                });
            } catch {
                this.$el.remove(); // navigateur sans WebGL : on garde les seuls champs
                return;
            }
            map.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'top-right');
            map.on('click', (e) => this.place(e.lngLat));
            // Carte ouverte dans une fenêtre qui s'anime : on recale sa taille.
            new ResizeObserver(() => map.resize()).observe(this.$refs.map);

            this.sync();
            this.$watch('lat', () => this.sync());
            this.$watch('lng', () => this.sync());
        },

        // Coordonnées changées dans les champs (saisie, recherche par l'adresse) : le repère suit.
        sync() {
            const point = this.point();
            if (!map || !point) return;
            if (!marker) {
                marker = new maplibregl.Marker({ color: '#B4492C', draggable: true }).setLngLat(point).addTo(map);
                marker.on('dragend', () => this.place(marker.getLngLat()));
            } else {
                marker.setLngLat(point);
            }
            if (!map.getBounds().contains(point)) {
                map.flyTo({ center: point, zoom: Math.max(map.getZoom(), 15) });
            }
        },

        place({ lng, lat }) {
            this.lat = Math.round(lat * 1e6) / 1e6;
            this.lng = Math.round(lng * 1e6) / 1e6;
        },
    };
};
