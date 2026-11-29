<?php

use Illuminate\Routing\RedirectController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web routes
|--------------------------------------------------------------------------
| Every page and form lives in its module: modules/{Module}/routes/web.php
| (public) and modules/{Module}/routes/admin.php (/admin, authenticated).
|
| This file holds ONLY the 301 redirects of retired URLs (spec §5, WP7).
| It loads after the module route files, so a redirect here replaces a module
| route with the same URI (GET/HEAD only: POST handlers are left alone).
| Old route names are kept so existing route('...') links still resolve and
| simply land on the 301.
*/

$moved = function (string $from, string $to, ?string $name = null) {
    $route = Route::match(['GET', 'HEAD'], $from, RedirectController::class)
        ->defaults('destination', $to)
        ->defaults('status', 301);

    return $name ? $route->name($name) : $route;
};

// Research areas → Ideas
$moved('/research', '/ideas', 'research.index');
foreach (['ai', 'hardware', 'ventures', 'climate', 'life', 'governance'] as $area) {
    $moved('/research/'.$area, '/ideas', 'research.'.$area);
}
$moved('/research/{any}', '/ideas')->where('any', '.*');
$moved('/bn/research', '/bn/ideas', 'bn.research');

// Initiatives → About (EON → its case study)
$moved('/initiatives/eon', '/impact/eon', 'initiatives.eon');
$moved('/initiatives', '/about', 'initiatives.index');
foreach (['climate-lab', 'govtech-lab', 'bangla-ai-lab', 'hardware-lab', 'venture-studio'] as $lab) {
    $moved('/initiatives/'.$lab, '/about', 'initiatives.'.$lab);
}
$moved('/initiatives/{any}', '/about')->where('any', '.*');

// Programmes / events → Hackathons
$moved('/programmes', '/hackathons', 'programmes.index');
$moved('/events', '/hackathons', 'events.index');

// People → About team
$moved('/people', '/about#team', 'people');
$moved('/people/{person}', '/about#team', 'people.show');
$moved('/bn/people', '/bn/about#team', 'bn.people');

// Join / careers → Talent join
$moved('/join-us', '/talent/join', 'join.create');
$moved('/bn/join-us', '/bn/talent/join', 'bn.join.create');
$moved('/careers', '/talent/join', 'careers');

// Old pages folded elsewhere
$moved('/what-we-do', '/services', 'what-we-do');
$moved('/press', '/about', 'press');

// Old service slugs (/services/custom-software etc.) are 301'd by WP6 in
// CMS BuildController::service, so they are not repeated here.
