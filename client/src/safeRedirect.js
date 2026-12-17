export function getSafeRedirectPath(redirect, currentOrigin) {
    if (typeof redirect !== 'string' || !redirect.startsWith('/')) {
        return '/';
    }

    try {
        const origin = new URL(currentOrigin).origin;
        const target = new URL(redirect, origin);

        if (target.origin !== origin) {
            return '/';
        }

        return `${target.pathname}${target.search}${target.hash}`;
    } catch {
        return '/';
    }
}
