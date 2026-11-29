<?php

// /talent/join copy (English). Payout terms are not set yet: no pay promises here.
return [
    'role' => 'Delta talent',

    'meta' => [
        'title' => 'Join as talent',
        'description' => 'Get listed. Get paid work. Keep your credit. Apply to join Delta talent: vetted students and graduates hired through Delta as a company.',
    ],

    'hero' => [
        'eyebrow' => 'Talent · Join',
        'title' => 'Get listed. Get paid work. Keep your credit.',
        'lead' => 'Delta signs the contract, manages the delivery and checks the quality. You do the work, and your name stays on it.',
        'apply' => 'Apply now',
    ],

    'how' => [
        'eyebrow' => 'How it works',
        'title' => 'Four steps, no fees',
        'steps' => [
            ['Apply', 'Tell us what you do and show us something you made.'],
            ['Skills check', 'We review your work and may ask for a short task or call.'],
            ['Verified profile', 'With your consent, we publish a profile with your photo and skills.'],
            ['Matched to paid projects', 'When a client hires through Delta, we match you to the work.'],
        ],
        'pay_title' => 'How you get paid',
        'pay_body' => 'Payment terms are shared with you in writing before any project starts. Delta is the contract party, so you never chase a client for money.',
    ],

    'form' => [
        'eyebrow' => 'Apply',
        'title' => 'Your application',
        'required_note' => 'Fields marked * are required. You can write in English or Bangla.',
        'labels' => [
            'name' => 'Full name',
            'email' => 'Email',
            'institution' => 'University or institution',
            'discipline' => 'Discipline',
            'skills' => 'Skills',
            'portfolio' => 'Portfolio links',
            'availability' => 'Availability',
        ],
        'hints' => [
            'discipline' => 'For example: software, design, research, marketing.',
            'skills' => 'Separate with commas. For example: Laravel, Figma, field research.',
            'portfolio' => 'One link per line. GitHub, Behance, a live site, a paper.',
        ],
        'availability' => [
            'project' => 'Project by project',
            'monthly' => 'Monthly, part time',
            'busy' => 'Busy now, later is fine',
        ],
        'photo_consent' => 'If I am verified, Delta may show my photo and name on my public profile. I can withdraw this at any time.',
        'consent' => 'I agree that Delta Initiatives stores this application to review it, as described in the privacy policy.',
        'submit' => 'Send application',
        'attributes' => [
            'name' => 'full name',
            'email' => 'email',
            'institution' => 'university or institution',
            'discipline' => 'discipline',
            'skills' => 'skills',
            'portfolio' => 'portfolio links',
            'availability' => 'availability',
            'consent' => 'privacy consent',
        ],
    ],

    'success' => [
        'title' => 'Application received.',
        'body' => 'Your reference is :reference. We have emailed you a copy. We reply to every application.',
        'back' => 'See Delta talent',
    ],
];
