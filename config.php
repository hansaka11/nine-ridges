<?php
/**
 * SAKALY LAKE VIEW: site settings
 * ------------------------------------------------------------------
 * Change the text, prices and contact details in this file.
 * You do not need to edit index.php for ordinary content changes.
 *
 * Times use the 24-hour format, for example "18:30". Prices are per night.
 */
return [

    // ---- Brand -------------------------------------------------------------
    'name'        => 'Sakaly Lake View',
    'title'       => 'Sakaly Lake View: twelve rooms beside the water',
    'description' => 'Twelve air-conditioned and non-air-conditioned rooms right on the lakefront in Sri Lanka. Request your dates online.',
    'url'         => '',   // Your full web address, e.g. https://www.sakalylakeview.com

    // ---- Where and when ------------------------------------------------------
    'timezone'    => 'Asia/Colombo',
    'currency'    => '$',  // Change to 'LKR ' if you prefer Sri Lankan Rupees

    // ---- Hero --------------------------------------------------------------
    'hero' => [
        'headline'  => 'Twelve rooms beside the water.',
        'lead'      => 'A quiet twelve-room hotel on the edge of the lake, offering air-conditioned and non-air-conditioned stays.',
        'lead_dial' => 'Slide the time above to see how light moves across the water.',
        'photo_alt' => 'Sakaly Lake View overlooking the calm water',
    ],

    // ---- Rooms (12 rooms total: A/C and Non-A/C) ---------------------------
    // Optional photos: put ac-room.jpg and non-ac-room.jpg inside assets/img/
    'rooms' => [
        [
            'id'        => 'ac-room',
            'name'      => 'A/C Room',
            'facing'    => 'Air-Conditioned · Lakefront',
            'view_time' => '17:45',
            'summary'   => 'Cool, quiet air-conditioned rooms with a private balcony facing the water. Ideal for warm afternoons after exploring around the lake.',
            'size'      => '28 m²',
            'bed'       => 'King or Twin',
            'sleeps'    => 2,
            'price'     => 65,
        ],
        [
            'id'        => 'non-ac-room',
            'name'      => 'Non-A/C Room',
            'facing'    => 'Natural Lake Breeze · Garden & Water View',
            'view_time' => '06:20',
            'summary'   => 'Cross-ventilated rooms positioned to catch the cool breeze off the lake, fitted with ceiling fans and a shaded veranda.',
            'size'      => '26 m²',
            'bed'       => 'Double or Twin',
            'sleeps'    => 2,
            'price'     => 45,
        ],
    ],

    // ---- Contact -----------------------------------------------------------
    'contact' => [
        'address'  => ['Lake Road', 'Sri Lanka'],
        'phone'    => '+94 00 000 0000',
        'email'    => 'stay@sakalylakeview.com',
        'checkin'  => '2 pm',
        'checkout' => '11 am',
        'reply'    => 'within a day',
    ],

    // ---- Requests from the form --------------------------------------------
    'mail' => [
        'enabled' => false,
        'to'      => 'stay@sakalylakeview.com',
        'from'    => 'no-reply@sakalylakeview.com',
    ],
    'ref_prefix' => 'SLV',   // reference numbers look like SLV-3F9A1C
];