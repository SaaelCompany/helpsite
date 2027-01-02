(function (root) {
    function ticketTargetFromQr(raw, pageUrl) {
        var text = String(raw || '').trim();
        if (!text) return null;

        var key = '';
        var project = '';
        try {
            var url = new URL(text, pageUrl || 'https://local.invalid/scan.html');
            key = url.searchParams.get('key') || url.searchParams.get('k') || url.searchParams.get('asset') || '';
            project = url.searchParams.get('project') || url.searchParams.get('p') || '';
        } catch (error) {
            key = '';
        }

        if (!key) {
            var bare = text.replace(/\s+/g, '').toUpperCase();
            if (/^[A-Z0-9][A-Z0-9._-]{1,63}$/.test(bare)) key = bare;
        }

        key = String(key || '').replace(/\s+/g, '').toUpperCase();
        if (!/^[A-Z0-9][A-Z0-9._-]{1,63}$/.test(key)) return null;

        project = String(project || '').trim().toLowerCase();
        var href = 'form.html?key=' + encodeURIComponent(key);
        if (/^[a-z0-9][a-z0-9_-]{0,40}$/.test(project)) {
            href += '&project=' + encodeURIComponent(project);
        }
        return { key: key, project: project, href: href };
    }

    root.ticketTargetFromQr = ticketTargetFromQr;
    if (typeof module !== 'undefined' && module.exports) {
        module.exports = { ticketTargetFromQr: ticketTargetFromQr };
    }
})(typeof window !== 'undefined' ? window : global);
