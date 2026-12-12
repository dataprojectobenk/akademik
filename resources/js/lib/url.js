// resources/js/lib/url.js
export function getBasePath() {
    if (typeof window === 'undefined') {
        return '';
    }
    const raw = window.__APP_BASE_PATH__ ?? '';
    const trimmed = String(raw).trim().replace(/^\/+|\/+$/g, '');
    return trimmed ? `/${trimmed}` : '';
}

export function appUrl(path = '/') {
    const base = getBasePath();
    const cleanPath = String(path).startsWith('/') ? String(path) : `/${path}`;

    if (base && (cleanPath === base || cleanPath.startsWith(`${base}/`))) {
        return cleanPath;
    }

    if (cleanPath === '/' && base) {
        return base;
    }

    return `${base}${cleanPath}`;
}

export function apiUrl(path = '/') {
    return appUrl(path);
}

export function assetUrl(path = '/') {
    return appUrl(path);
}
