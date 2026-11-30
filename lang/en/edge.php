<?php

declare(strict_types=1);

return [
    'auto' => [
        'sent' => 'Sent to the edge',
    ],

    'action' => [
        'label' => 'Publish to edge',
        'sent' => '{1} :count address sent to the edge|[2,*] :count addresses sent to the edge',
        'operations' => '{0} No operation was started.|{1} Operation :operations|[2,*] Operations :operations',
        'nothing' => 'This record has no addresses to publish',
        'unavailable' => 'Publishing to the edge is not available',
        'unreachable' => 'Brewless could not be reached',
        'refused' => 'Brewless refused to publish',
        'invalid' => 'These addresses cannot be published',
    ],

    'widget' => [
        'heading' => 'Edge',
        'not_configured' => 'Publishing to the edge is off for this environment. Set `edge: { publish: true }` in brewless.yml and deploy.',
        'error' => 'The status could not be read from Brewless.',
        'publishing' => 'Publishing',
        'on' => 'On',
        'off' => 'Off',
        'last' => 'Last publish',
        'never' => 'Not yet',
        'counts' => ':published published, :removed removed, :not_kept not kept, :failed failed',
        'redirects' => 'Redirects',
        'waiting' => 'Waiting',
        'nothing_recent' => 'Nothing published yet.',
    ],

    'outcomes' => [
        'waiting' => 'Waiting',
        'published' => 'Published',
        'removed' => 'Removed',
        'not_kept' => 'Not kept',
        'failed' => 'Failed',
    ],

    'redirects' => [
        'label' => 'Redirect',
        'plural' => 'Redirects',
        'navigation' => 'Edge redirects',
        'from' => 'From',
        'from_help' => 'A path such as /old. End it with * for every path that starts with it.',
        'to' => 'To',
        'to_help' => 'A path such as /new, or an https:// address.',
        'status' => 'Status',
        'statuses' => [
            301 => '301 Moved permanently',
            302 => '302 Found',
            307 => '307 Temporary redirect',
            308 => '308 Permanent redirect',
        ],
        'validation' => [
            'from' => 'Give a path that starts with /, without a query, spaces or a * other than at the end.',
            'reserved' => 'Paths under /_ops, /.well-known and /_brewless cannot be redirected.',
            'to' => 'Give a path that starts with / or an https:// address, without spaces.',
            'too_many' => 'The edge keeps at most :max redirects.',
        ],
    ],
];
