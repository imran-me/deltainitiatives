<?php

/*
|--------------------------------------------------------------------------
| Role-based access control
|--------------------------------------------------------------------------
| Every admin account has exactly one role. Each role grants a set of
| permissions; "*" grants everything. Permissions are registered as Gates,
| so they work with @can, $user->can(), ->can() route middleware and policies.
*/

return [
    'permissions' => [
        'dashboard.view' => 'View the admin dashboard',
        'ideas.view' => 'Read idea submissions and download their files',
        'ideas.score' => 'Score ideas against the six-criterion rubric',
        'ideas.status' => 'Move ideas through the review workflow',
        'ideas.export' => 'Export idea submissions (CSV / Excel)',
        'ideas.notify' => 'Receive an e-mail alert for every new idea',
        'content.manage' => 'Edit website content (pages, team, partners, focus areas, stats, legal pages)',
        'programmes.manage' => 'Manage programmes, events and event registrations',
        'inbox.manage' => 'Read and manage contact messages, partner inquiries and Join Us applications',
        'newsletter.manage' => 'Manage newsletter subscribers',
        'users.manage' => 'Create admin accounts, assign roles, deactivate accounts',
        'audit.view' => 'View the audit log',
        'settings.manage' => 'Change site settings (contact details, social links, brochure, analytics)',
        'backups.manage' => 'Create and download database and file backups',
        'posts.create' => 'Write feed posts and submit them for approval',
        'posts.approve' => 'Approve or reject submitted posts (and publish without review)',
        'messages.use' => 'Use internal direct messages and group channels',
        'tasks.use' => 'Use the shared task boards you belong to',
        'tasks.manage' => 'Create task boards, edit columns and manage board members',
        'meetings.use' => 'See meetings you are invited to and RSVP',
        'meetings.manage' => 'Schedule meetings, write minutes and turn action items into tasks',
        'polls.vote' => 'Vote on resolutions and polls you are eligible for',
        'polls.manage' => 'Create resolutions and polls, close them and see who voted what',
        'documents.use' => 'Browse the document library and upload documents',
        'documents.manage' => 'Manage folders and create co-founder-only documents',
    ],

    /*
    | Only a Super Admin can create, edit, promote to, deactivate or reset these roles.
    */
    'protected_roles' => ['super_admin', 'admin', 'board_director'],

    'roles' => [
        'super_admin' => [
            'label' => 'Super Admin',
            'description' => 'Full access, including accounts, settings and backups.',
            'permissions' => ['*'],
        ],
        'admin' => [
            'label' => 'Administrator',
            'description' => 'Runs the site day-to-day: ideas, content, programmes and inboxes.',
            'permissions' => [
                'dashboard.view', 'ideas.view', 'ideas.score', 'ideas.status', 'ideas.export', 'ideas.notify',
                'content.manage', 'programmes.manage', 'inbox.manage', 'newsletter.manage', 'audit.view', 'settings.manage',
                'users.manage', // every role except Co-founder, Administrator and Super Admin (see protected_roles)
                'posts.create', 'posts.approve', 'messages.use', 'tasks.use', 'tasks.manage',
                'meetings.use', 'meetings.manage', 'polls.vote', 'polls.manage', 'documents.use', 'documents.manage',
            ],
        ],
        'reviewer' => [
            'label' => 'Reviewer',
            'description' => 'Reads and scores ideas and moves them through the review workflow.',
            'permissions' => ['dashboard.view', 'ideas.view', 'ideas.score', 'ideas.status'],
        ],
        'editor' => [
            'label' => 'Content Editor',
            'description' => 'Edits website content, programmes and events. No access to ideas.',
            'permissions' => ['dashboard.view', 'content.manage', 'programmes.manage'],
        ],
        'community' => [
            'label' => 'Community & Partnerships',
            'description' => 'Handles messages, partner inquiries, Join Us applications, registrations and the newsletter.',
            'permissions' => ['dashboard.view', 'programmes.manage', 'inbox.manage', 'newsletter.manage'],
    ],
        'board_director' => [
            'label' => 'Co-founder',
            'description' => 'Internal workspace: posts and approves them, messages, and manages the shared task boards.',
            'permissions' => ['dashboard.view', 'posts.create', 'posts.approve', 'messages.use', 'tasks.use', 'tasks.manage',
                'meetings.use', 'meetings.manage', 'polls.vote', 'polls.manage', 'documents.use', 'documents.manage'],
        ],
        'feed_member' => [
            'label' => 'Feed Member',
            'description' => 'For people outside the team: posts on the public Feed (after approval) and comments. Cannot see the dashboard, people, messages, tasks, polls or documents.',
            'permissions' => ['posts.create'],
        ],
        'member' => [
            'label' => 'Team Member',
            'description' => 'Internal workspace: drafts posts for approval, messages and works on shared tasks.',
            'permissions' => ['dashboard.view', 'posts.create', 'messages.use', 'tasks.use', 'meetings.use', 'polls.vote', 'documents.use'],
        ],
    ],
];
