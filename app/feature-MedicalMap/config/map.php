<?php
/*
 * Map settings. Leaflet is only the map LIBRARY: the background images ("tiles")
 * come from a provider, and each provider has its own terms of use.
 *
 * Health Map uses the same OpenStreetMap background as Blood Donation (feature-Sang/assets/js/map.js).
 * To add another background, add an entry to 'providers' (url + attribution are mandatory):
 * a button to switch between them then appears on the map by itself.
 */
return [
    'default' => 'streets',

    'providers' => [
        // OpenStreetMap standard tiles: free for light use, attribution mandatory.
        'streets' => [
            'label' => 'Streets',
            'url' => 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
            'attribution' => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
            'maxZoom' => 19,
        ],
    ],

    // Tunisia only: the map cannot leave this rectangle [south, west] – [north, east].
    'bounds' => [[Governorate::LAT_MIN, Governorate::LNG_MIN], [Governorate::LAT_MAX, Governorate::LNG_MAX]],
];
