{{--
    Counts a page visit. Public pages are static files, so PHP never runs for most visits: this small inline
    script tells POST /api/visits instead (VisitController). Values are sent raw, no mapping. Never on admin pages
    or previews: the layouts leave this component out there.
--}}
<script>
(function () {
    try {
        var loc = location, store = sessionStorage, query = new URLSearchParams(loc.search);
        var path = loc.pathname + loc.search;
        var visit = store.getItem('nb_visit');
        if (!visit) {
            visit = Math.random().toString(36).slice(2) + Date.now().toString(36);
            store.setItem('nb_visit', visit);
            store.setItem('nb_landing', path);
        }
        // The first page of a visit saves the source; later pages reuse it; a new utm_source replaces it.
        var source = JSON.parse(store.getItem('nb_source') || 'null');
        if (query.get('utm_source')) {
            source = {};
            ['source', 'medium', 'campaign', 'term', 'content'].forEach(function (key) {
                source[key] = query.get('utm_' + key) || '';
            });
        } else if (!source) {
            var from = '';
            try { from = new URL(document.referrer).hostname; } catch (e) {}
            source = { source: from && from !== loc.hostname ? from : 'direct' };
        }
        store.setItem('nb_source', JSON.stringify(source));
        var data = {
            path: path,
            title: document.title,
            referrer: document.referrer,
            screen: screen.width + 'x' + screen.height,
            visit: visit,
            landing: store.getItem('nb_landing') || path
        };
        for (var key in source) data[key] = source[key];
        navigator.sendBeacon('/api/visits', JSON.stringify(data));
    } catch (e) {}
})();
</script>
