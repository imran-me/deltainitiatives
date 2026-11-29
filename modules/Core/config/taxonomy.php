<?php

/*
| Shared taxonomy used by ideas, talent and hackathon challenges.
| Read with config('core.taxonomy.sectors') / config('core.taxonomy.sdgs').
| Keys are stored in the database; labels are display text.
*/

return [

    'sectors' => [
        'agriculture' => ['en' => 'Agriculture & Food', 'bn' => 'কৃষি ও খাদ্য'],
        'health' => ['en' => 'Health', 'bn' => 'স্বাস্থ্য'],
        'education' => ['en' => 'Education', 'bn' => 'শিক্ষা'],
        'climate' => ['en' => 'Climate & Environment', 'bn' => 'জলবায়ু ও পরিবেশ'],
        'transport' => ['en' => 'Transport & Cities', 'bn' => 'যাতায়াত ও নগর'],
        'governance' => ['en' => 'Public Services & Governance', 'bn' => 'সরকারি সেবা ও সুশাসন'],
        'finance' => ['en' => 'Finance & Commerce', 'bn' => 'অর্থ ও বাণিজ্য'],
        'industry' => ['en' => 'Industry & Manufacturing', 'bn' => 'শিল্প ও উৎপাদন'],
        'energy' => ['en' => 'Energy & Water', 'bn' => 'জ্বালানি ও পানি'],
        'technology' => ['en' => 'Technology & AI', 'bn' => 'প্রযুক্তি ও এআই'],
        'community' => ['en' => 'Community & Society', 'bn' => 'সমাজ ও সম্প্রদায়'],
    ],

    'sdgs' => [
        1 => ['en' => 'No Poverty', 'bn' => 'দারিদ্র্য বিলোপ'],
        2 => ['en' => 'Zero Hunger', 'bn' => 'ক্ষুধা মুক্তি'],
        3 => ['en' => 'Good Health and Well-being', 'bn' => 'সুস্বাস্থ্য ও কল্যাণ'],
        4 => ['en' => 'Quality Education', 'bn' => 'মানসম্মত শিক্ষা'],
        5 => ['en' => 'Gender Equality', 'bn' => 'লিঙ্গ সমতা'],
        6 => ['en' => 'Clean Water and Sanitation', 'bn' => 'নিরাপদ পানি ও স্যানিটেশন'],
        7 => ['en' => 'Affordable and Clean Energy', 'bn' => 'সাশ্রয়ী ও দূষণমুক্ত জ্বালানি'],
        8 => ['en' => 'Decent Work and Economic Growth', 'bn' => 'শোভন কাজ ও অর্থনৈতিক প্রবৃদ্ধি'],
        9 => ['en' => 'Industry, Innovation and Infrastructure', 'bn' => 'শিল্প, উদ্ভাবন ও অবকাঠামো'],
        10 => ['en' => 'Reduced Inequalities', 'bn' => 'অসমতা হ্রাস'],
        11 => ['en' => 'Sustainable Cities and Communities', 'bn' => 'টেকসই নগর ও জনপদ'],
        12 => ['en' => 'Responsible Consumption and Production', 'bn' => 'পরিমিত ভোগ ও উৎপাদন'],
        13 => ['en' => 'Climate Action', 'bn' => 'জলবায়ু কার্যক্রম'],
        14 => ['en' => 'Life Below Water', 'bn' => 'জলজ জীবন'],
        15 => ['en' => 'Life on Land', 'bn' => 'স্থলজ জীবন'],
        16 => ['en' => 'Peace, Justice and Strong Institutions', 'bn' => 'শান্তি, ন্যায়বিচার ও কার্যকর প্রতিষ্ঠান'],
        17 => ['en' => 'Partnerships for the Goals', 'bn' => 'অভীষ্ট অর্জনে অংশীদারত্ব'],
    ],

];
