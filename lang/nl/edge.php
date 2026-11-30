<?php

declare(strict_types=1);

return [
    'auto' => [
        'sent' => 'Naar de edge gestuurd',
    ],

    'action' => [
        'label' => 'Naar de edge publiceren',
        'sent' => '{1} :count adres naar de edge gestuurd|[2,*] :count adressen naar de edge gestuurd',
        'operations' => '{0} Er is geen operatie gestart.|{1} Operatie :operations|[2,*] Operaties :operations',
        'nothing' => 'Dit record heeft geen adressen om te publiceren',
        'unavailable' => 'Publiceren naar de edge is niet beschikbaar',
        'unreachable' => 'Brewless was niet bereikbaar',
        'refused' => 'Brewless weigerde te publiceren',
        'invalid' => 'Deze adressen kunnen niet gepubliceerd worden',
    ],

    'widget' => [
        'heading' => 'Edge',
        'not_configured' => 'Publiceren naar de edge staat uit voor deze omgeving. Zet `edge: { publish: true }` in brewless.yml en deploy.',
        'error' => 'De status kon niet bij Brewless worden opgehaald.',
        'publishing' => 'Publiceren',
        'on' => 'Aan',
        'off' => 'Uit',
        'last' => 'Laatste publicatie',
        'never' => 'Nog niet',
        'counts' => ':published gepubliceerd, :removed verwijderd, :not_kept niet bewaard, :failed mislukt',
        'redirects' => 'Redirects',
        'waiting' => 'Wachtend',
        'nothing_recent' => 'Nog niets gepubliceerd.',
    ],

    'outcomes' => [
        'waiting' => 'Wacht',
        'published' => 'Gepubliceerd',
        'removed' => 'Verwijderd',
        'not_kept' => 'Niet bewaard',
        'failed' => 'Mislukt',
    ],

    'redirects' => [
        'label' => 'Redirect',
        'plural' => 'Redirects',
        'navigation' => 'Edge-redirects',
        'from' => 'Van',
        'from_help' => 'Een pad zoals /oud. Eindig met * voor elk pad dat ermee begint.',
        'to' => 'Naar',
        'to_help' => 'Een pad zoals /nieuw, of een https://-adres.',
        'status' => 'Status',
        'statuses' => [
            301 => '301 Permanent verplaatst',
            302 => '302 Gevonden',
            307 => '307 Tijdelijke redirect',
            308 => '308 Permanente redirect',
        ],
        'validation' => [
            'from' => 'Geef een pad dat met / begint, zonder query, spaties of een * anders dan aan het eind.',
            'reserved' => 'Paden onder /_ops, /.well-known en /_brewless kunnen niet worden omgeleid.',
            'to' => 'Geef een pad dat met / begint of een https://-adres, zonder spaties.',
            'too_many' => 'De edge bewaart hoogstens :max redirects.',
        ],
    ],
];
