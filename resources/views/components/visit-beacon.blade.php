{{--
    Counts a page visit. Public pages are static files, so PHP never runs for most visits: this small inline
    script tells POST /api/visits instead (VisitController). Values are sent raw, no mapping. Never on admin pages
    or previews: the layouts leave this component out there.

    The script lives in ONE file, public/visit-beacon.js. This component inlines that file; the static AI Laptop
    Solver pages (public/ai-laptop-solver/) load the same file with <script defer src="/visit-beacon.js">. Edit the
    file, never a copy. Keep "Android" out of it (the Nany Social page test forbids it, inline scripts included).
--}}
<script>
{!! file_get_contents(public_path('visit-beacon.js')) !!}</script>
