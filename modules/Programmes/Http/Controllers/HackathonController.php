<?php

namespace Modules\Programmes\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Modules\Programmes\Models\Event;
use Modules\Programmes\Models\Programme;

/**
 * Hackathons (spec §5): a Programme with type=hackathon is one challenge; its Events
 * carry the dates and the team registration form. Draft challenges and demo events never show.
 */
class HackathonController extends Controller
{
    public function index(): View
    {
        $challenges = Programme::query()->hackathons()->published()->ordered()
            ->with(['problemOwner', 'events' => fn ($q) => $q->published()->real()->orderBy('starts_at')])
            ->get()
            ->each(fn (Programme $p) => $this->attachDeadline($p));

        return view('programmes::hackathons.index', [
            'open' => $challenges->filter(fn (Programme $p) => in_array($p->status, ['announced', 'open'], true))->values(),
            'judging' => $challenges->where('status', 'judging')->values(),
            'past' => $challenges->where('status', 'closed')->values(),
        ]);
    }

    public function show(string $slug): View
    {
        $challenge = Programme::query()->hackathons()->published()->where('slug', $slug)
            ->with(['problemOwner', 'events' => fn ($q) => $q->published()->real()->orderBy('starts_at')->withRegisteredCount()])
            ->firstOrFail();

        $this->attachDeadline($challenge);

        return view('programmes::hackathons.show', [
            'challenge' => $challenge,
            'events' => $challenge->events,
            'next' => $this->nextEvent($challenge->events),
        ]);
    }

    private function nextEvent(Collection $events): ?Event
    {
        return $events->first(fn (Event $e) => ! $e->isPast());
    }

    /** The challenge banner reads `registration_deadline`; take it from the next real event (never invented). */
    private function attachDeadline(Programme $programme): void
    {
        $next = $this->nextEvent($programme->events);
        $programme->setAttribute('registration_deadline', $next?->registration_deadline ?? $next?->starts_at);
    }
}
