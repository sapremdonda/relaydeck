<template>
    <!-- RelayDeck mark: a fanned deck of three cards; the front card has a baton-shaped hole. -->
    <svg viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <defs>
            <mask id="relaydeck-logo-hole">
                <rect width="40" height="40" fill="#fff" />
                <circle cx="23.5" cy="19" r="3.4" fill="#000" transform="rotate(5 23 19)" />
            </mask>
        </defs>
        <rect x="7" y="9" width="18" height="24" rx="4" transform="rotate(-16 16 21)" opacity="0.22" />
        <rect x="10" y="8" width="18" height="24" rx="4" transform="rotate(-6 19 20)" opacity="0.45" />
        <rect x="14" y="7" width="18" height="24" rx="4" transform="rotate(5 23 19)" mask="url(#relaydeck-logo-hole)" />
    </svg>
</template>
