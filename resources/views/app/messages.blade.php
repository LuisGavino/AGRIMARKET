@extends('layouts.app')

@section('title', 'Messages – AgriMarket')

@section('content')
    <div class="page page--chat">
        <header class="page__head">
            <div>
                <h1 class="page__title">Messages</h1>
                <p class="page__subtitle">Chat with buyers and sellers.</p>
            </div>
        </header>

        @if ($conversations->isEmpty() && ! $partner)
            <x-empty-state icon="chat" title="No messages yet"
                text="Open a product and choose “Message seller” to start a conversation."
                action="Browse Products" :href="route('products')" />
        @else
            <div @class(['chat', 'has-thread' => $partner])>
                <nav class="chat__list" aria-label="Conversations">
                    @forelse ($conversations as $c)
                        <a href="{{ route('messages.show', $c['user']) }}" @class(['chat__contact', 'is-active' => $partner?->is($c['user'])])>
                            <img src="{{ $c['user']->avatarUrl() }}" alt="" class="chat__avatar">
                            <span class="chat__summary">
                                <strong>{{ $c['user']->name }}</strong>
                                <span>{{ $c['last']->sender_id === auth()->id() ? 'You: ' : '' }}{{ \Illuminate\Support\Str::limit($c['last']->body, 60) }}</span>
                            </span>
                            @if ($c['unread'])<span class="count-badge">{{ $c['unread'] }}</span>@endif
                        </a>
                    @empty
                        <p class="chat__hint">No conversations yet.</p>
                    @endforelse
                </nav>

                <section class="chat__thread">
                    @if ($partner)
                        <header class="chat__head">
                            <a href="{{ route('messages') }}" class="icon-btn chat__back" aria-label="Back to conversations"><x-icon name="arrow-left" :size="18" /></a>
                            <img src="{{ $partner->avatarUrl() }}" alt="" class="chat__avatar">
                            <h2>{{ $partner->name }}</h2>
                        </header>

                        <div class="chat__messages" data-chat="{{ route('messages.updates', $partner) }}" data-last-id="{{ $messages->last()?->id ?? 0 }}" aria-live="polite">
                            @forelse ($messages as $message)
                                <div @class(['bubble', 'bubble--mine' => $message->sender_id === auth()->id()])>
                                    @if ($message->listing)
                                        <span class="bubble__about">About: {{ $message->listing->name }}</span>
                                    @endif
                                    <p>{{ $message->body }}</p>
                                    <x-date :value="$message->created_at" :time="true" />
                                </div>
                            @empty
                                <p class="chat__hint" data-chat-empty>Say hello to {{ $partner->name }}.</p>
                            @endforelse
                        </div>

                        @error('body')<div class="errors" role="alert">{{ $message }}</div>@enderror

                        <form method="post" action="{{ route('messages.store', $partner) }}" class="chat__form" data-loading="Sending...">
                            @csrf
                            @if ($listing)
                                <input type="hidden" name="listing_id" value="{{ $listing->id }}">
                                <p class="chat__about">About: <strong>{{ $listing->name }}</strong></p>
                            @endif
                            <label for="body" class="sr-only">Message</label>
                            <textarea id="body" name="body" rows="2" maxlength="2000" required placeholder="Write a message…" data-chat-input>{{ old('body') }}</textarea>
                            <button type="submit" class="btn btn--primary">Send</button>
                        </form>
                    @else
                        <x-empty-state icon="chat" title="Select a conversation" text="Choose someone on the left to read and reply." />
                    @endif
                </section>
            </div>
        @endif
    </div>
@endsection
