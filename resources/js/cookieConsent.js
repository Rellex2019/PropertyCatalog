import { ref } from 'vue';

export const COOKIE_NAME = 'cookie_consent_v1';

const CHANGE_EVENT = 'ksenia-homes:cookie-consent-changed';
const OPEN_EVENT = 'ksenia-homes:open-cookie-settings';
const MAX_AGE = 60 * 60 * 24 * 365;

export const consent = ref('unknown');

export const isAccepted = () => consent.value === 'all';

export const readCookieConsent = () => {
    if (typeof document === 'undefined') {
        return consent.value;
    }

    const item = document.cookie
        .split(';')
        .map((part) => part.trim())
        .find((part) => part.startsWith(`${COOKIE_NAME}=`));

    const value = item ? item.slice(COOKIE_NAME.length + 1) : '';

    consent.value = value === 'all' ? 'all' : value === 'essential' ? 'essential' : 'unknown';

    return consent.value;
};

export const setCookieConsent = (value) => {
    const normalized = value === 'all' ? 'all' : 'essential';

    if (typeof document !== 'undefined') {
        document.cookie = `${COOKIE_NAME}=${normalized}; path=/; max-age=${MAX_AGE}; SameSite=Lax`;
    }

    consent.value = normalized;

    if (typeof window !== 'undefined') {
        window.dispatchEvent(new CustomEvent(CHANGE_EVENT, { detail: normalized }));
    }
};

export const onCookieConsentChange = (handler) => {
    if (typeof window === 'undefined') {
        return () => {};
    }

    window.addEventListener(CHANGE_EVENT, handler);

    return () => window.removeEventListener(CHANGE_EVENT, handler);
};

export const openCookieSettings = () => {
    if (typeof window !== 'undefined') {
        window.dispatchEvent(new CustomEvent(OPEN_EVENT));
    }
};

export const onOpenCookieSettings = (handler) => {
    if (typeof window === 'undefined') {
        return () => {};
    }

    window.addEventListener(OPEN_EVENT, handler);

    return () => window.removeEventListener(OPEN_EVENT, handler);
};
