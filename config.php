<?php
/**
 * NINE RIDGES: site settings
 * ------------------------------------------------------------------
 * Change the text, prices and contact details in this file.
 * You do not need to edit index.php for ordinary content changes.
 *
 * Everything here is SAMPLE content for an imaginary hotel. Replace all
 * of it (names, prices, phone, email, address) before you publish.
 *
 * Times use the 24-hour format, for example "18:30". Prices are per night.
 */
return [

    // ---- Brand -------------------------------------------------------------
    'name'        => 'Nine Ridges',
    'title'       => 'Nine Ridges: a small hotel above the mist',
    'description' => 'Sixteen rooms in a restored tea-estate bungalow in the hill country. Request your dates online.',
    'url'         => '',   // Your full web address, e.g. https://www.example.com (optional, used for share previews)

    // ---- Where and when ------------------------------------------------------
    // The hero shows the light at the hotel's local time. Find your time zone at
    // https://www.php.net/manual/en/timezones.php
    'timezone'    => 'Asia/Colombo',
    'currency'    => '$',

    // ---- Hero --------------------------------------------------------------
    'hero' => [
        'headline'  => 'Sixteen rooms above the mist.',
        'lead'      => 'A small hotel in a restored tea-estate bungalow, high in the hill country.',
        'lead_dial' => 'Slide the time above to see how a day moves across the valley.',   // shown only with the time dial
        'photo_alt' => 'The hotel and the ridges beyond it',
    ],

    // ---- Rooms -------------------------------------------------------------
    // 'id'        is also the name of an optional photo: put east-room.jpg in assets/img/
    // 'view_time' is the hour of the day shown in the picture of the view.
    'rooms' => [
        [
            'id'        => 'east-room',
            'name'      => 'East Room',
            'facing'    => 'Faces east',
            'view_time' => '05:55',
            'summary'   => 'The sun reaches the foot of the bed around six. Wake to the valley turning gold, then take tea on your own balcony.',
            'size'      => '32 m²',
            'bed'       => 'King',
            'sleeps'    => 2,
            'price'     => 140,
        ],
        [
            'id'        => 'ridge-suite',
            'name'      => 'Ridge Suite',
            'facing'    => 'Faces south',
            'view_time' => '12:00',
            'summary'   => 'Windows on two sides and a long view down the valley, bright from breakfast to mid-afternoon. A daybed makes room for a third guest.',
            'size'      => '48 m²',
            'bed'       => 'King and daybed',
            'sleeps'    => 3,
            'price'     => 210,
        ],
        [
            'id'        => 'west-villa',
            'name'      => 'West Villa',
            'facing'    => 'Faces west',
            'view_time' => '18:25',
            'summary'   => 'A stand-alone villa with a fireplace and a deep porch for the sunset. Two bedrooms, so it suits families and groups of friends.',
            'size'      => '75 m²',
            'bed'       => 'King and twin',
            'sleeps'    => 4,
            'price'     => 320,
        ],
    ],

    // ---- A day here --------------------------------------------------------
    // These also drive the caption under the hero slider. Keep the text short.
    // 'tag' is either 'Included' or 'Extra'.
    'day' => [
        ['time' => '05:45', 'title' => 'First light',            'text' => 'Coffee is ready in the lounge, and the mist sits in the hollows below the veranda.', 'tag' => 'Included'],
        ['time' => '06:30', 'title' => 'Tea on the veranda',     'text' => 'A pot of estate tea and ginger biscuits at the railing while the valley wakes up.', 'tag' => 'Included'],
        ['time' => '07:30', 'title' => 'Breakfast',              'text' => 'Hoppers, eggs, fruit and fresh bread, served until 10:30.',                         'tag' => 'Included'],
        ['time' => '11:00', 'title' => 'Estate walk',            'text' => 'A guided walk through the tea fields and the old factory. About 90 minutes at an easy pace.', 'tag' => 'Included'],
        ['time' => '13:30', 'title' => 'Lunch on request',       'text' => 'Rice and curry on the terrace, or a packed lunch for the trail. Order by 11.',      'tag' => 'Extra'],
        ['time' => '16:00', 'title' => 'Afternoon tea',          'text' => 'Tea, sandwiches and cake in the lounge.',                                           'tag' => 'Included'],
        ['time' => '18:10', 'title' => 'Sunset on the terrace',  'text' => 'The best seats face west, and there are blankets on every chair.',                  'tag' => 'Included'],
        ['time' => '19:30', 'title' => 'Dinner at the long table', 'text' => 'A set menu of local dishes, served family style. Book by noon.',                      'tag' => 'Extra'],
        ['time' => '22:00', 'title' => 'Fire and stars',         'text' => 'The fire stays lit late. On clear nights the roof is open for stargazing.',         'tag' => 'Included'],
    ],

    // ---- Contact -----------------------------------------------------------
    'contact' => [
        'address'  => ['Estate Road', 'Hill Country, Sri Lanka'],
        'phone'    => '+94 00 000 0000',
        'email'    => 'stay@example.com',
        'checkin'  => '2 pm',
        'checkout' => '11 am',
        'reply'    => 'within a day',
    ],

    // ---- Requests from the form -------------------------------------------------
    // Every request is saved to storage/enquiries.php. Set 'enabled' to true to also
    // email it (your hosting must support PHP's mail() function).
    'mail' => [
        'enabled' => false,
        'to'      => 'stay@example.com',
        'from'    => 'no-reply@example.com',   // use an address on your own domain
    ],
    'ref_prefix' => 'NR',   // reference numbers look like NR-3F9A1C
];
