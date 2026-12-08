<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\Message;
use App\Models\User;
use App\Support\Format;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function index(Request $request): View
    {
        return view('app.messages', [
            'conversations' => $this->conversations($request->user()),
            'partner' => null,
            'messages' => collect(),
            'listing' => null,
        ]);
    }

    public function show(Request $request, User $user): View
    {
        $me = $request->user();
        abort_unless($me->canMessage($user), 403);

        $this->markRead($me, $user);

        return view('app.messages', [
            'conversations' => $this->conversations($me),
            'partner' => $user,
            // The newest 200, shown oldest first.
            'messages' => Message::query()->between($me, $user)->with('listing')->latest('id')->limit(200)->get()->reverse(),
            'listing' => $this->listingBetween($request->query('listing'), $me, $user),
        ]);
    }

    public function store(Request $request, User $user): RedirectResponse
    {
        $me = $request->user();
        abort_unless($me->canMessage($user), 403);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'listing_id' => ['nullable', 'integer'],
        ]);

        Message::create([
            'sender_id' => $me->id,
            'recipient_id' => $user->id,
            'listing_id' => $this->listingBetween($data['listing_id'] ?? null, $me, $user)?->id,
            'body' => $data['body'],
        ]);

        return redirect()->route('messages.show', $user);
    }

    /** New incoming messages, polled by the open conversation. */
    public function updates(Request $request, User $user): JsonResponse
    {
        $me = $request->user();
        abort_unless($me->canMessage($user), 403);

        $new = Message::where(['sender_id' => $user->id, 'recipient_id' => $me->id])
            ->where('id', '>', $request->integer('after'))
            ->oldest('id')
            ->limit(50)
            ->get();

        // Only what is being returned counts as seen.
        Message::whereKey($new->modelKeys())->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json([
            'messages' => $new->map(fn (Message $m) => [
                'id' => $m->id,
                'body' => $m->body,
                'time' => Format::date($m->created_at, true),
            ]),
        ]);
    }

    private function markRead(User $me, User $from): void
    {
        Message::where(['sender_id' => $from->id, 'recipient_id' => $me->id])
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    /** A listing is attached only if one of the two people is selling it. */
    private function listingBetween(mixed $id, User $a, User $b): ?Listing
    {
        return is_numeric($id)
            ? Listing::whereKey((int) $id)->whereIn('seller_id', [$a->id, $b->id])->first()
            : null;
    }

    /**
     * One row per person: their latest message and how many are unread, newest first.
     *
     * @return Collection<int, array{user: User, last: Message, unread: int}>
     */
    private function conversations(User $me): Collection
    {
        $partner = 'case when sender_id = ? then recipient_id else sender_id end';

        $latestIds = Message::query()
            ->where(fn ($q) => $q->where('sender_id', $me->id)->orWhere('recipient_id', $me->id))
            ->selectRaw('max(id) as id')
            ->groupByRaw($partner, [$me->id]);

        $unread = Message::where('recipient_id', $me->id)
            ->whereNull('read_at')
            ->selectRaw('sender_id, count(*) as total')
            ->groupBy('sender_id')
            ->pluck('total', 'sender_id');

        return Message::query()
            ->whereIn('id', $latestIds)
            ->with(['sender', 'recipient'])
            ->latest('id')
            ->get()
            ->map(function (Message $last) use ($me, $unread) {
                $user = $last->sender_id === $me->id ? $last->recipient : $last->sender;

                return ['user' => $user, 'last' => $last, 'unread' => (int) ($unread[$user->id] ?? 0)];
            });
    }
}
