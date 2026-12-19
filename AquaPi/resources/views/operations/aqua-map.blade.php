@extends('layouts.app')
@section('title', 'AquaMap')
@section('content')
<div class="page-heading aqua-map-heading">
    <div><span class="eyebrow">PLAN D’EXPLOITATION</span><h1>AquaMap</h1><p>Carte vivante des bassins · positions enregistrées pour cette exploitation.</p></div>
    <div class="map-heading-actions"><span class="map-save-state" id="map-save-state" role="status">{{ $canManage ? 'Déplacez un bassin pour réorganiser le plan' : 'Consultation seule' }}</span>@if($canManage)<a class="button button-primary" href="{{ route('operations.bassins.create') }}">+ Ajouter un bassin</a>@endif</div>
</div>
<div class="aquamap-summary" aria-label="Résumé du plan"><div><strong>{{ $summary['total'] }}</strong><span>Bassins cartographiés</span></div><div><strong class="tone-green">{{ $summary['normal'] }}</strong><span>Qualité documentée</span></div><div><strong class="tone-orange">{{ $summary['alerts'] }}</strong><span>Alertes actives</span></div><div><strong class="tone-muted">{{ $summary['unavailable'] }}</strong><span>Données indisponibles</span></div></div>
<section class="aquamap-layout" id="aquamap-app" data-can-manage="{{ $canManage ? '1' : '0' }}" data-update-url="{{ $updateUrlTemplate }}" data-detail-url="{{ $detailUrlTemplate }}">
    <div class="map-workspace panel">
        <div class="map-toolbar">
            <label class="map-search"><span aria-hidden="true">⌕</span><span class="sr-only">Rechercher un bassin</span><input id="pond-search" type="search" placeholder="Bassin, espèce, campagne…"></label>
            <label><span class="sr-only">Filtrer par état</span><select id="pond-filter"><option value="all">Tous les états</option><option value="normal">Qualité documentée</option><option value="watch">À surveiller</option><option value="critical">Critique</option><option value="unknown">Données indisponibles</option><option value="inactive">Maintenance</option></select></label>
            <label><span class="sr-only">Couche de carte</span><select id="map-layer"><option value="overview">Vue générale</option><option value="water">Qualité de l’eau</option><option value="production">Production</option><option value="feed">Alimentation · 7 jours</option><option value="alerts">Alertes</option><option value="sensors">Capteurs</option></select></label>
            <div class="map-zoom-controls" aria-label="Zoom de la carte"><button id="map-zoom-out" type="button" aria-label="Dézoomer">−</button><span id="map-zoom-label">100 %</span><button id="map-zoom-in" type="button" aria-label="Zoomer">+</button><button id="map-fit" type="button" aria-label="Réinitialiser le cadrage">Cadrer</button></div>
        </div>
        <div class="map-canvas-wrap" id="map-canvas-wrap"><svg id="aquamap-svg" viewBox="0 0 1200 {{ $canvasHeight }}" role="img" aria-label="Plan interactif des bassins de l’exploitation" tabindex="0">
            <defs>
                <pattern id="map-grid" width="180" height="150" patternUnits="userSpaceOnUse"><path d="M-28 42 C4 5 44 12 58 38 S94 70 117 43 S164 12 199 28 M-30 57 C9 20 42 27 53 51 S91 85 119 58 S166 28 201 44 M-24 119 C7 88 40 88 59 109 S95 143 126 117 S167 88 201 104 M-24 134 C9 103 43 104 62 124 S98 158 129 132 S170 103 203 119" fill="none" stroke="#a9c9b8" stroke-width="1.15" opacity=".52"/></pattern>
                <linearGradient id="pool-water-normal" x1="0" y1="0" x2=".9" y2="1"><stop stop-color="#b8e9dc"/><stop offset=".52" stop-color="#6fbdaa"/><stop offset="1" stop-color="#328b7a"/></linearGradient>
                <linearGradient id="pool-water-watch" x1="0" y1="0" x2=".9" y2="1"><stop stop-color="#c8e7d8"/><stop offset=".52" stop-color="#80baa0"/><stop offset="1" stop-color="#4b8a73"/></linearGradient>
                <linearGradient id="pool-water-critical" x1="0" y1="0" x2=".9" y2="1"><stop stop-color="#f1d9bd"/><stop offset=".52" stop-color="#d89c79"/><stop offset="1" stop-color="#ae6253"/></linearGradient>
                <linearGradient id="pool-water-unknown" x1="0" y1="0" x2=".9" y2="1"><stop stop-color="#e1e8df"/><stop offset=".52" stop-color="#b8c9bd"/><stop offset="1" stop-color="#84988e"/></linearGradient>
                <linearGradient id="pool-water-inactive" x1="0" y1="0" x2=".9" y2="1"><stop stop-color="#e8e9e1"/><stop offset=".52" stop-color="#c6ccc3"/><stop offset="1" stop-color="#9aa49a"/></linearGradient>
            </defs>
            <rect class="map-ground" x="0" y="0" width="1200" height="{{ $canvasHeight }}" fill="url(#map-grid)"/>
            <g id="pond-layer"></g>
        </svg><div id="map-empty" class="map-empty" {{ count($ponds) ? 'hidden' : '' }}><span>◈</span><strong>Votre plan commence ici</strong><p>Ajoutez un bassin pour le positionner sur AquaMap.</p>@if($canManage)<a class="button button-primary" href="{{ route('operations.bassins.create') }}">Créer un bassin</a>@endif</div></div>
        <div class="map-legend"><span><i class="legend-state normal"></i>Normal · seuils vérifiés</span><span><i class="legend-state watch"></i>Surveillance</span><span><i class="legend-state critical"></i>Critique</span><span><i class="legend-state unknown"></i>Données indisponibles</span><span><i class="legend-state inactive"></i>Maintenance</span></div>
        <p class="map-footnote">La couleur « Normal » exige une mesure récente et des seuils configurés. Les formes sont schématiques; leur taille graphique n’est pas une dimension physique.</p>
    </div>
    <aside class="map-inspector panel" aria-live="polite" aria-label="Détails du bassin sélectionné"><div class="inspector-empty" id="inspector-empty"><span class="inspector-icon">◈</span><h2>Sélectionnez un bassin</h2><p>Ses indicateurs, dernières mesures et activités s’afficheront ici.</p></div><div id="inspector-content" hidden></div></aside>
</section>
@if ($canManage)<section class="map-edit-panel panel" id="map-edit-panel" hidden><div class="map-edit-heading"><div><span class="eyebrow">POSITIONNEMENT</span><h2>Apparence sur le plan</h2></div><span class="map-edit-caption">Ces réglages sont graphiques et ne modifient pas le volume réel.</span></div><form id="map-edit-form" class="map-edit-fields"><label>Forme<select name="map_shape"><option value="rectangle">Rectangulaire</option><option value="circle">Circulaire</option></select></label><label>Largeur visuelle<input name="map_width" type="number" min="90" max="260" step="5" required></label><label>Hauteur visuelle<input name="map_height" type="number" min="70" max="220" step="5" required></label><label>Orientation · degrés<input name="map_rotation" type="number" min="-180" max="180" step="5" required></label><button class="button button-primary" type="submit">Enregistrer l’apparence</button></form></section>@endif
<dialog class="map-compare-dialog" id="map-compare-dialog"><form method="dialog" class="dialog-close-row"><button class="button button-secondary" aria-label="Fermer">Fermer</button></form><span class="eyebrow">ANALYSE CÔTE À CÔTE</span><h2>Comparer des bassins</h2><div class="compare-controls"><label>Bassins (choisir 2 à 4)<select id="compare-ponds" multiple size="5">@foreach($ponds as $pond)<option value="{{ $pond['id'] }}">{{ $pond['name'] }}</option>@endforeach</select></label><label>Indicateur<select id="compare-metric"><option value="biomass_kg">Biomasse estimée · kg</option><option value="fish_count">Effectif suivi</option><option value="temperature">Température · °C</option><option value="ph">pH</option><option value="oxygen">Oxygène · mg/L</option><option value="feed_7d_kg">Aliment · kg / 7 j</option><option value="occupancy">Occupation · %</option></select></label><button class="button button-primary" id="compare-run" type="button">Comparer</button></div><div class="compare-results" id="compare-results" aria-live="polite"></div></dialog>
<div class="map-toast" id="map-toast" role="status" aria-live="polite"></div>
<script>
(function () {
    var app = document.getElementById('aquamap-app');
    if (!app) return;
    var ponds = @json($ponds);
    var canManage = app.dataset.canManage === '1';
    var svg = document.getElementById('aquamap-svg');
    var layer = document.getElementById('pond-layer');
    var search = document.getElementById('pond-search');
    var filter = document.getElementById('pond-filter');
    var mapLayer = document.getElementById('map-layer');
    var inspector = document.getElementById('inspector-content');
    var inspectorEmpty = document.getElementById('inspector-empty');
    var editPanel = document.getElementById('map-edit-panel');
    var saveLabel = document.getElementById('map-save-state');
    var toast = document.getElementById('map-toast');
    var initialViewBox = svg.viewBox.baseVal;
    var baseBox = {x: initialViewBox.x, y: initialViewBox.y, width: initialViewBox.width, height: initialViewBox.height};
    var selectedId = null;
    var detailRequestSequence = 0;
    var activeGesture = null;
    var toastTimer = null;
    ponds.forEach(function (pond) { pond.savedX=pond.x; pond.savedY=pond.y; pond.savedWidth=pond.width; pond.savedHeight=pond.height; pond.savedRotation=pond.rotation; pond.savedShape=pond.shape; });

    function escText(value) { return value === null || value === undefined || value === '' ? '—' : String(value); }
    function formatNumber(value, digits) { return value === null || value === undefined ? '—' : Number(value).toLocaleString('fr-FR', {maximumFractionDigits: digits || 0}); }
    function stateName(state) { return ({normal:'Normal · seuils vérifiés', watch:'À surveiller', critical:'Critique', unknown:'Données indisponibles', inactive:'Maintenance'})[state] || 'Données indisponibles'; }
    function svgEl(name, attrs, text) {
        var el = document.createElementNS('http://www.w3.org/2000/svg', name);
        Object.keys(attrs || {}).forEach(function (key) { el.setAttribute(key, attrs[key]); });
        if (text !== undefined) el.textContent = text;
        return el;
    }
    function toastMessage(message, failed) {
        toast.textContent = message;
        toast.classList.toggle('is-error', !!failed);
        toast.classList.add('is-visible');
        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(function () { toast.classList.remove('is-visible'); }, 2800);
    }
    function layerText(pond) {
        if (mapLayer.value === 'water') return pond.data_complete ? 'pH '+formatNumber(pond.ph, 1)+' · O₂ '+formatNumber(pond.oxygen, 1) : 'Mesures indisponibles';
        if (mapLayer.value === 'production') return pond.fish_count === null ? 'Pas de lot actif' : formatNumber(pond.fish_count)+' poissons · '+formatNumber(pond.biomass_kg, 1)+' kg';
        if (mapLayer.value === 'feed') return formatNumber(pond.feed_7d_kg, 1)+' kg / 7 j';
        if (mapLayer.value === 'alerts') return pond.alert_count ? pond.alert_count+' alerte(s) active(s)' : 'Aucune alerte active';
        if (mapLayer.value === 'sensors') return pond.sensor ? pond.sensor+' · '+escText(pond.sensor_status) : 'Aucun capteur';
        return pond.species || pond.status;
    }
    function pondTransform(pond) {
        var cx = pond.width / 2, cy = pond.height / 2;
        return 'translate('+pond.x+' '+pond.y+') rotate('+pond.rotation+' '+cx+' '+cy+')';
    }
    function markerShape(pond) {
        var isCircle = pond.shape === 'circle';
        var inset = Math.max(5, Math.min(9, Math.round(Math.min(pond.width, pond.height) * 0.07)));
        var radius = Math.max(9, Math.min(20, Math.round(pond.height * 0.16)));
        var clipId = 'pool-water-clip-' + pond.id;
        var visual = svgEl('g', {class:'pond-visual'});
        function silhouette(className, padding, offsetY) {
            if (isCircle) {
                return svgEl('ellipse', {
                    cx:pond.width / 2,
                    cy:pond.height / 2 + (offsetY || 0),
                    rx:Math.max(1, pond.width / 2 - padding),
                    ry:Math.max(1, pond.height / 2 - padding),
                    class:className
                });
            }
            return svgEl('rect', {
                x:padding, y:padding + (offsetY || 0),
                width:Math.max(1, pond.width - padding * 2),
                height:Math.max(1, pond.height - padding * 2),
                rx:Math.max(4, radius - padding / 2), class:className
            });
        }
        visual.appendChild(silhouette('pond-shadow', 3, 5));
        visual.appendChild(silhouette('pond-shape', 2, 0));
        visual.appendChild(silhouette('pond-water pond-water-'+pond.state, inset, 0));

        var defs = svgEl('defs');
        var clip = svgEl('clipPath', {id:clipId, clipPathUnits:'userSpaceOnUse'});
        clip.appendChild(silhouette('', inset, 0));
        defs.appendChild(clip);
        visual.appendChild(defs);

        var surface = svgEl('g', {'clip-path':'url(#'+clipId+')', class:'pond-surface-details'});
        var left = inset + 3, right = pond.width - inset - 3;
        var span = Math.max(1, right - left);
        [0.34, 0.53, 0.71].forEach(function (level, index) {
            var y = pond.height * level;
            var bend = index % 2 ? -1 : 1;
            var wave = 'M '+left+' '+y+' C '+(left+span*.22)+' '+(y-7*bend)+' '+(left+span*.3)+' '+(y+7*bend)+' '+(left+span*.52)+' '+y+' S '+(left+span*.8)+' '+(y-6*bend)+' '+right+' '+y;
            surface.appendChild(svgEl('path', {d:wave, class:'pond-ripple ripple-'+(index+1)}));
        });
        surface.appendChild(svgEl('ellipse', {cx:pond.width*.27, cy:pond.height*.25, rx:pond.width*.11, ry:Math.max(2,pond.height*.035), class:'pond-glint'}));
        surface.appendChild(svgEl('ellipse', {cx:pond.width*.68, cy:pond.height*.76, rx:Math.max(2,pond.width*.025), ry:Math.max(2,pond.height*.035), class:'pond-fish'}));
        surface.appendChild(svgEl('path', {d:'M '+(pond.width*.65)+' '+(pond.height*.76)+' l -'+(pond.width*.035)+' -'+(pond.height*.045)+' v '+(pond.height*.09)+' z', class:'pond-fish-tail'}));
        visual.appendChild(surface);
        visual.appendChild(silhouette('pond-inner-rim', inset-1, 0));
        return visual;
    }
    function renderMarkers() {
        while (layer.firstChild) layer.removeChild(layer.firstChild);
        var term = (search.value || '').trim().toLocaleLowerCase('fr');
        ponds.forEach(function (pond) {
            var matchTerm = !term || [pond.name, pond.species, pond.campaign, pond.sensor].join(' ').toLocaleLowerCase('fr').indexOf(term) !== -1;
            var matchState = filter.value === 'all' || filter.value === pond.state;
            if (!matchTerm || !matchState) return;
            var isSelected = Number(selectedId) === Number(pond.id);
            var group = svgEl('g', {class:'pond-marker state-'+pond.state+(isSelected ? ' is-selected' : ''), transform:pondTransform(pond), tabindex:'0', role:'button', 'aria-label':pond.name+', '+stateName(pond.state), 'aria-pressed':isSelected ? 'true' : 'false', 'data-pond-id':pond.id});
            group.appendChild(svgEl('title', {}, pond.name+' · '+stateName(pond.state)));
            group.appendChild(markerShape(pond));
            group.appendChild(svgEl('text', {x:pond.width/2, y:pond.height/2-3, class:'pond-label', 'text-anchor':'middle'}, pond.name.length > 19 ? pond.name.slice(0,17)+'…' : pond.name));
            group.appendChild(svgEl('text', {x:pond.width/2, y:pond.height/2+17, class:'pond-sub-label', 'text-anchor':'middle'}, layerText(pond)));
            if (pond.alert_count) group.appendChild(svgEl('circle', {cx:pond.width-7, cy:7, r:10, class:'pond-alert-dot'}));
            if (pond.alert_count) group.appendChild(svgEl('text', {x:pond.width-7, y:11, class:'pond-alert-count', 'text-anchor':'middle'}, String(pond.alert_count)));
            group.addEventListener('click', function () { if (!canManage) selectPond(pond.id); });
            group.addEventListener('keydown', function (event) { if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); selectPond(pond.id); } });
            if (canManage) group.addEventListener('pointerdown', function (event) { startMove(event, pond, group); });
            layer.appendChild(group);
        });
        document.getElementById('map-empty').hidden = ponds.length !== 0;
    }
    function fact(label, value) {
        var item = document.createElement('div'); item.className = 'inspector-fact';
        var key = document.createElement('span'); key.textContent = label;
        var val = document.createElement('strong'); val.textContent = escText(value);
        item.appendChild(key); item.appendChild(val); return item;
    }
    function sectionTitle(text) { var h = document.createElement('h3'); h.className = 'inspector-section-title'; h.textContent = text; return h; }
    function buildList(items, emptyText, renderer) {
        var list = document.createElement('ul'); list.className = 'inspector-list';
        if (!items || !items.length) { var empty = document.createElement('li'); empty.textContent = emptyText; list.appendChild(empty); return list; }
        items.forEach(function (item) { var li = document.createElement('li'); renderer(li, item); list.appendChild(li); });
        return list;
    }
    function makeLink(label, url) { var link = document.createElement('a'); link.href = url; link.textContent = label; link.className = 'inspector-link'; return link; }
    function miniTrend(label, samples, key, unit) {
        var values=samples.slice().reverse().map(function(sample){return sample[key]===null||sample[key]===''?null:Number(sample[key]);}).filter(function(value){return value!==null&&Number.isFinite(value);});
        if(values.length<2)return null;
        var wrap=document.createElement('div');wrap.className='map-trend';
        var title=document.createElement('div');title.className='map-trend-title';title.textContent=label+' · '+formatNumber(values[values.length-1],1)+' '+unit;wrap.appendChild(title);
        var width=260,height=52,pad=5,min=Math.min.apply(null,values),max=Math.max.apply(null,values),range=Math.max(max-min,0.1);
        var points=values.map(function(value,index){var x=pad+(width-2*pad)*(index/(values.length-1));var y=height-pad-(height-2*pad)*((value-min)/range);return x+','+y;}).join(' ');
        var graph=svgEl('svg',{viewBox:'0 0 '+width+' '+height,role:'img','aria-label':'Tendance '+label+' sur '+values.length+' mesures'});
        graph.appendChild(svgEl('line',{x1:0,y1:height-4,x2:width,y2:height-4,class:'map-trend-axis'}));
        graph.appendChild(svgEl('polyline',{points:points,class:'map-trend-line'}));wrap.appendChild(graph);return wrap;
    }
    function selectPond(id) {
        selectedId = Number(id);
        var requestSequence = ++detailRequestSequence;
        renderMarkers();
        var summary = ponds.find(function (pond) { return Number(pond.id) === selectedId; });
        if (!summary) return;
        inspectorEmpty.hidden = true; inspector.hidden = false;
        inspector.dataset.pondId = String(summary.id);
        inspector.setAttribute('aria-busy', 'true');
        inspector.replaceChildren();
        var heading = document.createElement('div'); heading.className = 'inspector-heading';
        var eyebrow = document.createElement('span'); eyebrow.className = 'eyebrow'; eyebrow.textContent = 'BASSIN #'+summary.id;
        var title = document.createElement('h2'); title.textContent = summary.name;
        var badge = document.createElement('span'); badge.className = 'map-state-badge state-'+summary.state; badge.textContent = stateName(summary.state);
        heading.appendChild(eyebrow); heading.appendChild(title); heading.appendChild(badge); inspector.appendChild(heading);
        var grid = document.createElement('div'); grid.className = 'inspector-facts';
        grid.appendChild(fact('Type', summary.type)); grid.appendChild(fact('Volume physique', summary.volume === null ? null : formatNumber(summary.volume, 2)+' m³'));
        grid.appendChild(fact('Capacité', summary.capacity === null ? null : formatNumber(summary.capacity)+' poissons'));
        grid.appendChild(fact('Espèce', summary.species)); grid.appendChild(fact('Campagne active', summary.campaign));
        grid.appendChild(fact('Effectif suivi', summary.fish_count === null ? null : formatNumber(summary.fish_count)+' poissons'));
        grid.appendChild(fact('Biomasse estimée', summary.biomass_kg === null ? null : formatNumber(summary.biomass_kg, 1)+' kg'));
        grid.appendChild(fact('Occupation', summary.occupancy === null ? null : summary.occupancy+' %'));
        grid.appendChild(fact('Aliment sur 7 jours', formatNumber(summary.feed_7d_kg, 1)+' kg'));
        grid.appendChild(fact('Capteur', summary.sensor)); grid.appendChild(fact('Dernière mesure', summary.measured_at));
        grid.appendChild(fact('Température', summary.temperature === null ? null : formatNumber(summary.temperature, 1)+' °C'));
        grid.appendChild(fact('pH', summary.ph === null ? null : formatNumber(summary.ph, 2)));
        grid.appendChild(fact('Oxygène dissous', summary.oxygen === null ? null : formatNumber(summary.oxygen, 1)+' mg/L'));
        inspector.appendChild(grid);
        if (!summary.data_complete) { var unavailable = document.createElement('p'); unavailable.className = 'data-unavailable-note'; unavailable.textContent = 'État non qualifié : mesure récente ou seuils de qualité manquants.'; inspector.appendChild(unavailable); }
        var links = document.createElement('div'); links.className = 'inspector-shortcuts';
        links.appendChild(makeLink('Fiche bassin', canManage ? '/gestion/bassins/'+summary.id+'/edit' : '/gestion/bassins'));
        if (summary.campaign_id) links.appendChild(makeLink('Campagne', '/gestion/campagnes/'+summary.campaign_id));
        links.appendChild(makeLink('Mesures', '/gestion/qualite/mesures?bassin_id='+summary.id));
        links.appendChild(makeLink('Activités', '/gestion/activites?bassin_id='+summary.id));
        inspector.appendChild(links);
        var loading = document.createElement('p'); loading.className = 'inspector-loading'; loading.textContent = 'Chargement de l’historique…'; inspector.appendChild(loading);
        fetch(app.dataset.detailUrl.replace('__BASSIN__', summary.id), {headers:{'Accept':'application/json'}})
            .then(function (response) { if (!response.ok) throw new Error('Lecture impossible'); return response.json(); })
            .then(function (data) {
                if (requestSequence !== detailRequestSequence || Number(selectedId) !== Number(summary.id)) return;
                inspector.setAttribute('aria-busy', 'false');
                loading.remove();
                var pond = data.pond;
                inspector.appendChild(sectionTitle('Tendance historique'));
                var trends=document.createElement('div');trends.className='map-trend-list';
                [['Température','temperature','°C'],['pH','ph',''],['Oxygène dissous','oxygen','mg/L']].forEach(function(spec){var chart=miniTrend(spec[0],pond.measurements,spec[1],spec[2]);if(chart)trends.appendChild(chart);});
                if(trends.childNodes.length)inspector.appendChild(trends);else{var noTrend=document.createElement('p');noTrend.className='data-unavailable-note';noTrend.textContent='Historique comparatif indisponible : moins de deux mesures exploitables.';inspector.appendChild(noTrend);}
                inspector.appendChild(sectionTitle('Alertes'));
                inspector.appendChild(buildList(pond.alerts, 'Aucune alerte enregistrée.', function (li, item) { li.textContent = item.date+' · '+item.severity+' · '+item.message; }));
                inspector.appendChild(sectionTitle('Historique des mesures'));
                inspector.appendChild(buildList(pond.measurements, 'Aucune mesure disponible.', function (li, item) { li.textContent = item.date+' · '+(item.sensor || 'Capteur')+' · '+(item.temperature === null ? 'T° —' : item.temperature+' °C')+' · '+(item.ph === null ? 'pH —' : 'pH '+item.ph)+' · '+(item.oxygen === null ? 'O₂ —' : item.oxygen+' mg/L'); }));
                inspector.appendChild(sectionTitle('Activités récentes'));
                inspector.appendChild(buildList(pond.activities, 'Aucune activité enregistrée.', function (li, item) { li.textContent = item.date+' · '+item.type+' · '+item.description; }));
                inspector.appendChild(sectionTitle('Récoltes récentes'));
                inspector.appendChild(buildList(pond.harvests, 'Aucune récolte enregistrée.', function (li, item) { li.textContent = item.date+' · '+formatNumber(item.weight, 2)+' kg'; }));
                inspector.appendChild(sectionTitle('Capteurs'));
                inspector.appendChild(buildList(pond.sensors, 'Aucun capteur associé.', function (li, item) { li.textContent = item.identifier+' · '+item.status; }));
            }).catch(function () {
                if (requestSequence !== detailRequestSequence || Number(selectedId) !== Number(summary.id)) return;
                inspector.setAttribute('aria-busy', 'false');
                loading.textContent = 'Historique temporairement indisponible.';
            });
        if (canManage) {
            editPanel.hidden = false;
            var form = document.getElementById('map-edit-form');
            form.elements.map_shape.value = summary.shape;
            form.elements.map_width.value = summary.width;
            form.elements.map_height.value = summary.height;
            form.elements.map_rotation.value = summary.rotation;
        }
    }
    function svgPoint(event) {
        var point = svg.createSVGPoint(); point.x = event.clientX; point.y = event.clientY;
        return point.matrixTransform(svg.getScreenCTM().inverse());
    }
    function startMove(event, pond, group) {
        if (event.button !== 0) return;
        event.preventDefault(); event.stopPropagation();
        svg.setPointerCapture(event.pointerId);
        activeGesture = {kind:'pond', id:pond.id, group:group, start:svgPoint(event), x:pond.x, y:pond.y, moved:false};
        group.classList.add('is-dragging');
    }
    svg.addEventListener('pointerdown', function (event) {
        if (event.target.closest && event.target.closest('[data-pond-id]')) return;
        if (event.button !== 0) return;
        activeGesture = {kind:'pan', startX:event.clientX, startY:event.clientY, view:{x:svg.viewBox.baseVal.x,y:svg.viewBox.baseVal.y,width:svg.viewBox.baseVal.width,height:svg.viewBox.baseVal.height}, moved:false};
        svg.setPointerCapture(event.pointerId);
    });
    svg.addEventListener('pointermove', function (event) {
        if (!activeGesture) return;
        if (activeGesture.kind === 'pond') {
            var point = svgPoint(event), dx = point.x-activeGesture.start.x, dy = point.y-activeGesture.start.y;
            if (Math.abs(dx)+Math.abs(dy)>2) activeGesture.moved = true;
            var pond = ponds.find(function (item) { return Number(item.id) === Number(activeGesture.id); });
            pond.x = Math.max(0, Math.min(10000, Math.round(activeGesture.x+dx)));
            pond.y = Math.max(0, Math.min(10000, Math.round(activeGesture.y+dy)));
            activeGesture.group.setAttribute('transform', pondTransform(pond));
            saveLabel.textContent = 'Position en cours…';
        } else {
            var scaleX = activeGesture.view.width / svg.clientWidth, scaleY = activeGesture.view.height / svg.clientHeight;
            var dxScreen = event.clientX-activeGesture.startX, dyScreen = event.clientY-activeGesture.startY;
            if (Math.abs(dxScreen)+Math.abs(dyScreen)>2) activeGesture.moved = true;
            svg.setAttribute('viewBox', [activeGesture.view.x-dxScreen*scaleX, activeGesture.view.y-dyScreen*scaleY, activeGesture.view.width, activeGesture.view.height].join(' '));
        }
    });
    svg.addEventListener('pointerup', function () {
        if (!activeGesture) return;
        var gesture = activeGesture; activeGesture = null;
        if (gesture.kind === 'pond') {
            gesture.group.classList.remove('is-dragging');
            selectPond(gesture.id);
            if (gesture.moved) savePond(ponds.find(function (item) { return Number(item.id) === Number(gesture.id); }));
        }
    });
    function savePond(pond) {
        var prior={x:pond.savedX,y:pond.savedY,width:pond.savedWidth,height:pond.savedHeight,rotation:pond.savedRotation,shape:pond.savedShape};
        saveLabel.textContent = 'Enregistrement…';
        fetch(app.dataset.updateUrl.replace('__BASSIN__', pond.id), {
            method:'PATCH', headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},
            body:JSON.stringify({map_x:pond.x,map_y:pond.y,map_width:pond.width,map_height:pond.height,map_rotation:pond.rotation,map_shape:pond.shape})
        }).then(function (response) { if (!response.ok) throw new Error('Sauvegarde refusée'); return response.json(); })
          .then(function () { pond.savedX=pond.x; pond.savedY=pond.y; pond.savedWidth=pond.width; pond.savedHeight=pond.height; pond.savedRotation=pond.rotation; pond.savedShape=pond.shape; saveLabel.textContent = 'Plan enregistré'; toastMessage('Position du bassin enregistrée.'); })
          .catch(function () { pond.x=prior.x; pond.y=prior.y; pond.width=prior.width; pond.height=prior.height; pond.rotation=prior.rotation; pond.shape=prior.shape; renderMarkers(); saveLabel.textContent = 'Échec de sauvegarde'; toastMessage('Position non enregistrée. Vérifiez votre connexion puis réessayez.', true); });
    }
    function setZoom(factor) {
        var box = svg.viewBox.baseVal, nextWidth = Math.max(360, Math.min(2400, box.width*factor)), nextHeight = Math.max(250, Math.min(2000, box.height*factor));
        var centerX = box.x+box.width/2, centerY = box.y+box.height/2;
        svg.setAttribute('viewBox',[centerX-nextWidth/2,centerY-nextHeight/2,nextWidth,nextHeight].join(' '));
        document.getElementById('map-zoom-label').textContent = Math.round(baseBox.width/nextWidth*100)+' %';
    }
    document.getElementById('map-zoom-in').addEventListener('click',function(){setZoom(0.8);});
    document.getElementById('map-zoom-out').addEventListener('click',function(){setZoom(1.25);});
    document.getElementById('map-fit').addEventListener('click',function(){svg.setAttribute('viewBox',[baseBox.x,baseBox.y,baseBox.width,baseBox.height].join(' '));document.getElementById('map-zoom-label').textContent='100 %';});
    search.addEventListener('input',renderMarkers); filter.addEventListener('change',renderMarkers);
    mapLayer.addEventListener('change',renderMarkers);
    if (canManage) document.getElementById('map-edit-form').addEventListener('submit',function(event){
        event.preventDefault(); var pond=ponds.find(function(item){return Number(item.id)===Number(selectedId);}); if(!pond)return;
        pond.shape=this.elements.map_shape.value; pond.width=Number(this.elements.map_width.value); pond.height=Number(this.elements.map_height.value); pond.rotation=Number(this.elements.map_rotation.value);
        renderMarkers(); savePond(pond);
    });
    var compareDialog = document.getElementById('map-compare-dialog');
    var compareOpen = document.createElement('button'); compareOpen.type='button'; compareOpen.className='button button-secondary map-compare-open'; compareOpen.textContent='Comparer des bassins';
    document.querySelector('.map-zoom-controls').appendChild(compareOpen);
    compareOpen.addEventListener('click',function(){if(compareDialog.showModal)compareDialog.showModal();else toastMessage('Comparaison non prise en charge par ce navigateur.',true);});
    document.getElementById('compare-run').addEventListener('click',function(){
        var ids=Array.prototype.slice.call(document.getElementById('compare-ponds').selectedOptions).map(function(option){return Number(option.value);});
        var metric=document.getElementById('compare-metric').value, selected=ponds.filter(function(pond){return ids.indexOf(Number(pond.id))!==-1;});
        var output=document.getElementById('compare-results'); output.replaceChildren();
        if(selected.length<2||selected.length>4){output.textContent='Sélectionnez entre deux et quatre bassins.';return;}
        var table=document.createElement('table'), head=document.createElement('tr');
        ['Bassin','État',document.getElementById('compare-metric').selectedOptions[0].textContent].forEach(function(label){var th=document.createElement('th');th.textContent=label;head.appendChild(th);});
        var thead=document.createElement('thead');thead.appendChild(head);table.appendChild(thead);var body=document.createElement('tbody');
        selected.forEach(function(pond){var row=document.createElement('tr');[pond.name,stateName(pond.state),pond[metric]===null?'Données indisponibles':formatNumber(pond[metric],1)].forEach(function(value){var td=document.createElement('td');td.textContent=String(value);row.appendChild(td);});body.appendChild(row);});
        table.appendChild(body);output.appendChild(table);
    });
    renderMarkers();
    if (ponds.length) selectPond(ponds[0].id);
})();
</script>
@endsection
