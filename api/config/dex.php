<?php

return [

    // Shared with the Python identifier, so labels always line up.
    'data_path' => env('INSECTS_DATA_PATH', base_path('../data/insects.json')),

    // Predictions below this are saved as unidentified.
    'min_confidence' => (float) env('DEX_MIN_CONFIDENCE', 0.6),

];
