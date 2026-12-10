const SVG_NS = 'http://www.w3.org/2000/svg';

const PATHS = {
    success: ['M5 12l5 5L20 7'],
    error: ['M12 7v6', 'M12 17h.01'],
    warning: ['M12 7v6', 'M12 17h.01'],
    info: ['M12 11v6', 'M12 7h.01'],
    close: ['M6 6l12 12', 'M18 6L6 18'],
};

/**
 * Crée une icône SVG (trait, couleur courante), masquée aux lecteurs d'écran.
 * @param {'success'|'error'|'warning'|'info'|'loading'|'close'} name
 */
export function icon(name) {
    const svg = document.createElementNS(SVG_NS, 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('stroke-width', name === 'close' ? '2' : '2.6');
    svg.setAttribute('stroke-linecap', 'round');
    svg.setAttribute('stroke-linejoin', 'round');
    svg.setAttribute('aria-hidden', 'true');

    if (name === 'loading') {
        const track = document.createElementNS(SVG_NS, 'circle');
        track.setAttribute('cx', '12');
        track.setAttribute('cy', '12');
        track.setAttribute('r', '9');
        track.setAttribute('opacity', '.2');
        const arc = document.createElementNS(SVG_NS, 'path');
        arc.setAttribute('d', 'M21 12a9 9 0 0 0-9-9');
        svg.append(track, arc);
        return svg;
    }

    for (const d of PATHS[name] ?? PATHS.info) {
        const path = document.createElementNS(SVG_NS, 'path');
        path.setAttribute('d', d);
        svg.append(path);
    }

    return svg;
}
