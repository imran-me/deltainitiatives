<?php

namespace Modules\Core\Support;

/**
 * Picks the drawing shown on the pages inside an <x-ui.folder> from the wording of the
 * deliverable, so "Data migration" shows two databases and "Brand guide" shows swatches.
 * Deliverables are editable in the admin, so anything unmatched falls back to a set of
 * general drawings that cycles with the folder's number.
 * Every name returned here has a drawing in components/ui/folder-sketch.blade.php.
 */
final class FolderSketch
{
    /**
     * sketch => regex alternatives (case-insensitive, unicode). First match wins, so the
     * specific groups sit above the broad ones ("Literature review" is literature, not
     * review; "Registration support" is a certificate, not support).
     */
    private const RULES = [
        'literature' => 'literature|bibliograph|citation|সাহিত্য',
        'certificate' => 'registr|licen[cs]e|legal|certif|complian|trade ?mark|নিবন্ধন|রেজিস্ট্রেশন',
        'persona' => 'buyer|customer|persona|interview|user research|problem',
        'code' => '\bcode|source|handover|\bapi\b|integration|backend|\brepos?\b|repositor|কোড',
        'migration' => 'migrat|database|import',
        'cms' => 'content|\bcms\b|copywrit|blog',
        'hosting' => 'host|domain|server|deploy|\bdns\b|cloud|হোস্টিং|ডোমেইন',
        'speed' => 'speed|performance|\b[2-5]g\b|load time',
        'survey' => 'survey|questionnaire|field ?work|\bpolls?\b|জরিপ|সার্ভে',
        'support' => 'support|maintenan|help ?desk|after launch|\bbugs?\b|সহায়তা|সাপোর্ট',
        'review' => 'review|audit|assess|inspect',
        'flow' => 'workflow|flow ?chart|process|\bmaps?\b|journey',
        'settings' => 'configur|\bsystems?\b|\berp\b|set-?up|automation',
        'training' => 'train|workshop|onboard|teach|course|প্রশিক্ষণ',
        'logo' => 'logo|\bnames?\b|naming|identity|লোগো',
        'palette' => 'brand|style ?guide|guideline|colou?r|typograph|ব্র্যান্ড',
        'launch' => 'launch|material|campaign|marketing|social|\bads?\b|poster|video|photo',
        'sales' => 'sales|channel|\bshops?\b|\bstores?\b|e-?commerce|distribut|market',
        'plan' => '\bplans?\b|roadmap|timeline|strategy|milestone|পরিকল্পনা',
        'prototype' => 'prototyp|wireframe|mock-?up|\bmvp\b|\bui\b|\bux\b|design|প্রোটোটাইপ',
        'app' => '\bapps?\b|tool|software|application|dashboard',
        'website' => 'website|\bsite\b|\bweb\b|landing|bilingual|ওয়েবসাইট|সাইট',
        'chart' => 'data|analy|statistic|metric|insight|বিশ্লেষণ|ডেটা',
        'report' => 'report|brief|summary|document|notes|paper|প্রতিবেদন|রিপোর্ট',
    ];

    /** Used, in turn, when nothing in RULES matches. */
    private const FALLBACK = ['report', 'chart', 'flow', 'review'];

    /**
     * The three pages that fan out when a folder opens: what a client actually receives inside
     * that deliverable. Each page is [drawing, title, meta line, format tag]; the drawing is one
     * of names(), so a folder shows three related pictures rather than the same one three times.
     * Keep titles to two short lines and meta lines under about 23 characters (longer ones are
     * cut with an ellipsis).
     */
    private const PAGES = [
        'flow' => [
            ['flow', 'Current workflow map', 'How work runs today', 'PDF'],
            ['review', 'Bottlenecks found', 'Ranked by time lost', 'Notes'],
            ['plan', 'New workflow', 'Agreed with your team', 'Sign-off'],
        ],
        'app' => [
            ['app', 'Live app or tool', 'Tested with real users', 'Build'],
            ['settings', 'Admin settings', 'Roles and permissions', 'Config'],
            ['chart', 'Usage dashboard', 'Numbers at a glance', 'Dashboard'],
        ],
        'code' => [
            ['code', 'Source code', 'In your own repository', 'Git'],
            ['report', 'Handover notes', 'Set up, deploy, fix', 'Doc'],
            ['settings', 'Environment setup', 'Keys and config list', 'Checklist'],
        ],
        'support' => [
            ['support', 'Help desk', 'Questions and bugs', 'Support'],
            ['review', 'Fix log', 'Every issue and its fix', 'Log'],
            ['chart', 'Monthly check-in', 'Usage and health notes', 'Report'],
        ],
        'review' => [
            ['review', 'Process audit', 'Each step checked', 'Checklist'],
            ['flow', 'As-is process map', 'Who does what, when', 'PDF'],
            ['report', 'Findings and fixes', 'Ranked by impact', 'Report'],
        ],
        'settings' => [
            ['settings', 'System configuration', 'Set up for your work', 'Config'],
            ['app', 'Staff accounts', 'Roles and access levels', 'Users'],
            ['review', 'Acceptance test', 'Signed off by your team', 'Checklist'],
        ],
        'migration' => [
            ['migration', 'Migration plan', 'Old system to new', 'Plan'],
            ['chart', 'Data cleanup', 'Duplicates, gaps fixed', 'Sheet'],
            ['review', 'Record check', 'Every record counted', 'Checklist'],
        ],
        'training' => [
            ['training', 'Training sessions', 'Hands-on, your staff', 'Workshop'],
            ['report', 'User guide', 'Screens, step by step', 'PDF'],
            ['support', 'Follow-up Q&A', 'Questions after go-live', 'Support'],
        ],
        'logo' => [
            ['logo', 'Logo directions', 'Sketches to choose from', 'Concepts'],
            ['review', 'Name check', 'Domain and handles', 'Notes'],
            ['palette', 'Final logo files', 'Colour, mono and icon', 'SVG'],
        ],
        'palette' => [
            ['palette', 'Colours and type', 'Codes for print and web', 'Guide'],
            ['logo', 'Logo usage', 'Spacing, sizes, misuse', 'PDF'],
            ['launch', 'Templates', 'Social posts and cards', 'Files'],
        ],
        'launch' => [
            ['launch', 'Social media kit', 'Sized for each platform', 'PNG'],
            ['palette', 'Flyer and poster', 'Print-ready files', 'PDF'],
            ['plan', 'Launch calendar', 'What goes out, and when', 'Plan'],
        ],
        'sales' => [
            ['persona', 'Channel shortlist', 'Where your buyers are', 'Notes'],
            ['sales', 'Online shop setup', 'Products and payments', 'Shop'],
            ['chart', 'First orders', 'Tracked from day one', 'Sheet'],
        ],
        'persona' => [
            ['persona', 'Buyer interviews', 'Notes from real buyers', 'Interviews'],
            ['survey', 'Problem survey', 'Short, clear questions', 'Form'],
            ['report', 'Go or no-go summary', 'What the evidence says', 'Report'],
        ],
        'plan' => [
            ['plan', 'Business plan', 'Costs, prices, timeline', 'Plan'],
            ['chart', 'Numbers model', 'Break-even, cash flow', 'Sheet'],
            ['review', 'Pilot results', 'What the test showed', 'Report'],
        ],
        'prototype' => [
            ['prototype', 'Clickable prototype', 'Try it before building', 'Prototype'],
            ['app', 'Screen designs', 'Mobile-first layouts', 'UI'],
            ['persona', 'User test notes', 'What testers said', 'Notes'],
        ],
        'certificate' => [
            ['report', 'Document checklist', 'What each office needs', 'Checklist'],
            ['certificate', 'Registration filing', 'Prepared with you', 'Licence'],
            ['plan', 'Filing timeline', 'Steps and dates', 'Plan'],
        ],
        'website' => [
            ['website', 'English pages', 'Written for your buyers', 'EN'],
            ['cms', 'Bangla pages', 'Same site, in Bangla', 'বাংলা'],
            ['speed', 'Mobile check', 'On low-end phones', 'QA'],
        ],
        'cms' => [
            ['cms', 'Pages entered', 'Text, photos and links', 'CMS'],
            ['report', 'Editing guide', 'Update pages yourself', 'PDF'],
            ['training', 'Editor walkthrough', 'Live, with your team', 'Session'],
        ],
        'hosting' => [
            ['hosting', 'Hosting account', 'In your name and login', 'Server'],
            ['website', 'Domain and email', 'DNS set up and checked', 'DNS'],
            ['settings', 'Backups and SSL', 'Secure by default', 'HTTPS'],
        ],
        'speed' => [
            ['speed', 'Speed test', 'Measured on a 3G phone', '3G'],
            ['chart', 'Page weights', 'Before and after', 'Sheet'],
            ['review', 'Fixes applied', 'Images, scripts, fonts', 'Log'],
        ],
        'survey' => [
            ['survey', 'Questionnaire', 'In Bangla and English', 'Form'],
            ['persona', 'Field team brief', 'Who to ask, and how', 'Brief'],
            ['chart', 'Response tracker', 'Daily progress by area', 'Sheet'],
        ],
        'chart' => [
            ['migration', 'Clean dataset', 'Checked and coded', 'CSV'],
            ['chart', 'Analysis tables', 'Tests and charts', 'Tables'],
            ['code', 'Analysis scripts', 'Re-run any result', 'Script'],
        ],
        'literature' => [
            ['literature', 'Source list', 'Peer-reviewed, cited', 'APA'],
            ['review', 'Reading notes', 'Key findings per paper', 'Notes'],
            ['report', 'Review chapter', 'Themes and gaps', 'Doc'],
        ],
        'report' => [
            ['report', 'Short report', 'Findings in plain words', 'PDF'],
            ['chart', 'Charts and tables', 'Ready for your slides', 'PNG'],
            ['review', 'One-page summary', 'For decision makers', 'Brief'],
        ],
    ];

    public static function for(string $title, int $number = 1): string
    {
        foreach (self::RULES as $sketch => $pattern) {
            if (preg_match('/'.$pattern.'/iu', $title) === 1) {
                return $sketch;
            }
        }

        return self::FALLBACK[(max(1, $number) - 1) % count(self::FALLBACK)];
    }

    /** @return list<string> every drawing name this class can return */
    public static function names(): array
    {
        return array_values(array_unique([...array_keys(self::RULES), ...self::FALLBACK]));
    }

    /**
     * The pages inside a folder whose drawing is $sketch, left to right as they fan out.
     *
     * @return list<array{art: string, title: string, meta: string, tag: string}>
     */
    public static function pages(string $sketch): array
    {
        $pages = self::PAGES[$sketch] ?? self::PAGES['report'];

        return array_map(
            fn (array $p) => ['art' => $p[0], 'title' => $p[1], 'meta' => $p[2], 'tag' => $p[3]],
            $pages,
        );
    }
}
