<?php

use App\Models\Bus;
use App\Models\Tour;

return [
    'modules' => [
        'bus' => 'Bus',
        'tour' => 'Tour',
        'hotel' => 'Hotel',
        'vehicle' => 'Vehicle',
        'travel_package' => 'Travel Package',
        'room' => 'Room',
        'restaurant' => 'Restaurant',
        'rental_car' => 'Rental Car',
        'bike' => 'Bike',
        'resort' => 'Resort',
        'property' => 'Property',
        'event_venue' => 'Event Venue',
    ],

    'morph_map' => [
        'bus' => Bus::class,
        'tour' => Tour::class,
    ],

    'icons' => [
        'bi bi-wifi' => 'Wi-Fi',
        'bi bi-snow' => 'Air conditioning',
        'bi bi-usb-plug' => 'Charging',
        'bi bi-lightbulb' => 'Lighting',
        'bi bi-cup-hot' => 'Food and drink',
        'bi bi-shield-check' => 'Safety',
        'bi bi-camera-video' => 'Camera',
        'bi bi-geo-alt' => 'Location',
        'bi bi-tv' => 'Entertainment',
        'bi bi-person-walking' => 'Accessibility',
        'bi bi-briefcase' => 'Luggage',
        'bi bi-stars' => 'General',
        'bi bi-battery-charging' => 'Power',
        'bi bi-droplet' => 'Water',
        'bi bi-music-note-beamed' => 'Audio',
        'bi bi-bag-check' => 'Service',
    ],

    'default_categories' => [
        'Comfort',
        'Entertainment',
        'Connectivity',
        'Food & Beverage',
        'Safety',
        'Accessibility',
        'Facilities',
        'General',
    ],

    'default_amenities' => [
        ['name' => 'Air Conditioning', 'icon' => 'bi bi-snow', 'category' => 'Comfort'],
        ['name' => 'Wi-Fi', 'icon' => 'bi bi-wifi', 'category' => 'Connectivity'],
        ['name' => 'Charging Point', 'icon' => 'bi bi-usb-plug', 'category' => 'Connectivity'],
        ['name' => 'Reading Light', 'icon' => 'bi bi-lightbulb', 'category' => 'Comfort'],
        ['name' => 'Water Bottle', 'icon' => 'bi bi-droplet', 'category' => 'Food & Beverage'],
        ['name' => 'Blanket', 'icon' => 'bi bi-stars', 'category' => 'Comfort'],
        ['name' => 'Pillow', 'icon' => 'bi bi-stars', 'category' => 'Comfort'],
        ['name' => 'TV', 'icon' => 'bi bi-tv', 'category' => 'Entertainment'],
        ['name' => 'Emergency Exit', 'icon' => 'bi bi-shield-check', 'category' => 'Safety'],
        ['name' => 'GPS Tracking', 'icon' => 'bi bi-geo-alt', 'category' => 'Safety'],
        ['name' => 'CCTV', 'icon' => 'bi bi-camera-video', 'category' => 'Safety'],
    ],
];
