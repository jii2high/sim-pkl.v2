<?php

return [

    /*
    |--------------------------------------------------------------------------
    | AC coverage gate (KT-22)
    |--------------------------------------------------------------------------
    |
    | `app:ac-coverage` reads the AC definitions from PRD §6 and TRD §2.2 and
    | requires a test for every AC owned by a milestone <= current. The map
    | below mirrors docs/Milestone.md §2 (one owner per AC); bump `current`
    | only after the milestone gate passes.
    |
    */

    'current' => 8,

    'total' => 69,

    'milestones' => [
        1 => [
            'AC-09', 'AC-10', 'AC-11', 'AC-47', 'AC-48', 'AC-49', 'AC-50',
        ],
        2 => [
            'AC-12', 'AC-13', 'AC-45', 'AC-72',
        ],
        3 => [
            'AC-05', 'AC-14', 'AC-18', 'AC-19', 'AC-20',
        ],
        4 => [
            'AC-15', 'AC-16', 'AC-17', 'AC-21', 'AC-73',
        ],
        5 => [
            'AC-02', 'AC-03', 'AC-22', 'AC-23', 'AC-24', 'AC-25', 'AC-26',
            'AC-43', 'AC-70', 'AC-74', 'AC-75', 'AC-78',
        ],
        6 => [
            'AC-04', 'AC-27', 'AC-28', 'AC-29', 'AC-30', 'AC-31', 'AC-51',
            'AC-52', 'AC-54', 'AC-55', 'AC-68', 'AC-81',
        ],
        7 => [
            'AC-06', 'AC-07', 'AC-08', 'AC-32', 'AC-33', 'AC-35', 'AC-36',
            'AC-37', 'AC-38', 'AC-39', 'AC-46', 'AC-56', 'AC-76', 'AC-77',
            'AC-79', 'AC-80',
        ],
        8 => [
            'AC-40', 'AC-41', 'AC-44', 'AC-53', 'AC-57', 'AC-59', 'AC-82',
            'AC-83',
        ],
    ],

];
