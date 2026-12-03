<?php

return [

    // Login du compte développeur autorisé à modifier le champ Responsable.
    // Laisser vide pour désactiver la modification pour tout le monde.
    'developer_login' => env('SPACE_DEVELOPER_LOGIN', ''),

    'admin' => [
        'label'    => 'Direction',
        'login'    => env('SPACE_DIRECTION_LOGIN'),
        'password' => env('SPACE_DIRECTION_PASSWORD'),
        'route'    => 'admin',
        'manager_logins' => array_values(array_filter([
            env('SPACE_DIRECTION_LOGIN'),
            env('SPACE_ADMINISTRATION_LOGIN'),
            'Direction',
            'Administration',
        ])),
    ],

    'administration' => [
        'label'    => 'Administration',
        'login'    => env('SPACE_ADMINISTRATION_LOGIN'),
        'password' => env('SPACE_ADMINISTRATION_PASSWORD'),
        'route'    => 'admin',
        'gate'     => 'admin',
    ],

    'facturation' => [
        'label'    => 'Facturation',
        'login'    => env('SPACE_FACTURATION_LOGIN'),
        'password' => env('SPACE_FACTURATION_PASSWORD'),
        'route'    => 'facturation',
    ],

    'commercial' => [
        'label'    => 'Accueil',
        'login'    => env('SPACE_COMMERCIAL_LOGIN'),
        'password' => env('SPACE_COMMERCIAL_PASSWORD'),
        'route'    => 'admin',
        'gate'     => 'admin',
    ],

];
