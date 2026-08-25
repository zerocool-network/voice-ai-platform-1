import { usePage } from '@inertiajs/react';
import { useCallback } from 'react';

function resolveTranslation(bag, key) {
    if (!bag || !key) {
        return undefined;
    }

    if (typeof bag[key] === 'string') {
        return bag[key];
    }

    const nested = key.split('.').reduce((current, part) => {
        if (current == null || typeof current !== 'object') {
            return undefined;
        }

        return current[part];
    }, bag);

    return typeof nested === 'string' ? nested : undefined;
}

export function useTranslation() {
    const { translations, locale } = usePage().props;

    const t = useCallback((key, replacements = {}) => {
        const [namespace, ...keyParts] = key.split('.');
        const translationKey = keyParts.join('.');

        const value = resolveTranslation(translations?.[namespace], translationKey);

        if (!value) {
            return key;
        }

        if (Object.keys(replacements).length === 0) {
            return value;
        }

        return Object.entries(replacements).reduce(
            (str, [k, v]) => str.replace(`:${k}`, v),
            value,
        );
    }, [translations]);

    return { t, locale };
}
