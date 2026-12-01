<?php

/*
| Admin → Settings form definition. Keys are read on the site with setting('key').
| Defaults live in modules/Core/config/config.php (settings_defaults).
*/

return [
    'settings' => [
        'Identity' => [
            'site_name' => ['label' => 'Site name', 'type' => 'text'],
            'site_tagline' => ['label' => 'Tagline', 'type' => 'text'],
            'site_descriptor' => ['label' => 'Descriptor', 'type' => 'text', 'help' => 'Shown beside the logo and in the footer.'],
            'site_description' => ['label' => 'Default meta description', 'type' => 'textarea', 'help' => 'Used for search engines and link previews when a page has no description. ~155 characters.'],
        ],
        'Contact' => [
            'contact_email' => ['label' => 'General e-mail (hello@)', 'type' => 'email'],
            'ideas_email' => ['label' => 'Ideas e-mail (ideas@)', 'type' => 'email'],
            'partners_email' => ['label' => 'Partnerships e-mail (partners@)', 'type' => 'email'],
            'contact_phone' => ['label' => 'Phone', 'type' => 'text', 'help' => 'Leave empty to hide.'],
            'contact_address' => ['label' => 'Address', 'type' => 'textarea', 'help' => 'University or office address.'],
            'office_hours' => ['label' => 'Office hours', 'type' => 'text'],
        ],
        'Social' => [
            'social_linkedin' => ['label' => 'LinkedIn URL', 'type' => 'url'],
            'social_facebook' => ['label' => 'Facebook URL', 'type' => 'url'],
            'social_x' => ['label' => 'X (Twitter) URL', 'type' => 'url'],
            'social_youtube' => ['label' => 'YouTube URL', 'type' => 'url'],
            'social_instagram' => ['label' => 'Instagram URL', 'type' => 'url'],
        ],
        'Idea Portal' => [
            'ideas_open' => ['label' => 'Accepting idea submissions', 'type' => 'boolean', 'help' => 'Turn off to pause the Idea Portal form (a notice is shown instead).'],
            'ideas_notify_emails' => ['label' => 'Extra alert addresses', 'type' => 'text', 'help' => 'Comma-separated. Added to every active account with the "Receive new idea alerts" permission.'],
            'agreement_version' => ['label' => 'Contributor Agreement version', 'type' => 'text', 'help' => 'Recorded with every submission. Bump it whenever the agreement text changes.'],
        ],
        'Founder ideas (Bangla page)' => [
            'founder_bn_eyebrow' => ['label' => 'Small label, for "Founder"', 'type' => 'text', 'help' => 'The section shows on the Bangla Ideas page only when all 13 of these are filled in. Use approved Bangla only.'],
            'founder_bn_title' => ['label' => 'Heading, for "Ideas from our founder"', 'type' => 'text'],
            'founder_bn_lead' => ['label' => 'Section intro', 'type' => 'textarea', 'help' => 'Say that these are separate from submitted ideas, did not go through the form, have no score or receipt, and that the founder gave the registration dates.'],
            'founder_bn_problem' => ['label' => 'Label, for "Problem"', 'type' => 'text'],
            'founder_bn_idea' => ['label' => 'Label, for "Idea"', 'type' => 'text'],
            'founder_bn_result' => ['label' => 'Label, for "Result"', 'type' => 'text'],
            'founder_bn_credit' => ['label' => 'Label, for "Idea owner"', 'type' => 'text'],
            'founder_bn_registered' => ['label' => 'Label, for "Registered (date from founder)"', 'type' => 'text'],
            'founder_bn_fingerprint' => ['label' => 'Label, for "SHA-256 fingerprint"', 'type' => 'text'],
            'founder_bn_made' => ['label' => 'Label, for "Fingerprint made on"', 'type' => 'text'],
            'founder_bn_source' => ['label' => 'Label, for "See the exact text it was made from"', 'type' => 'text'],
            'founder_bn_hero' => ['label' => 'Intro at the top of the page', 'type' => 'textarea', 'help' => 'It must say that only the submitted ideas passed the Real-Problem Test.'],
            'founder_bn_meta' => ['label' => 'Search description for the page', 'type' => 'textarea', 'help' => 'It must say "submitted ideas" too.'],
        ],
        'Branding' => [
            'logo_path' => ['label' => 'Site logo (SVG or PNG)', 'type' => 'image', 'help' => 'Replaces the logo in the website header and footer (shown about 52 px high). Leave empty to keep the current logo. Max 1 MB.'],
        ],
        'Partnerships' => [
            'brochure_path' => ['label' => 'Partnership brochure (PDF)', 'type' => 'file', 'help' => 'Offered on Partner with Us. Max 20 MB.'],
        ],
        'Analytics & SEO' => [
            'cf_analytics_token' => ['label' => 'Cloudflare Web Analytics token', 'type' => 'text', 'help' => 'Cookie-free analytics. Find it in Cloudflare → Analytics & Logs → Web Analytics.'],
            'google_site_verification' => ['label' => 'Google Search Console verification code', 'type' => 'text', 'help' => 'Only the content value of the meta tag.'],
        ],
    ],

    'backups' => [
        'keep' => (int) env('BACKUP_KEEP', 14),
        'mysqldump_path' => env('BACKUP_MYSQLDUMP_PATH'),
    ],
];
