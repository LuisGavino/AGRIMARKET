@extends('layouts.app')

@section('title', 'Notifications – AgriMarket')

@section('content')
    <div class="page">
        <header class="page__head">
            <div>
                <h1 class="page__title">Notifications</h1>
                <p class="page__subtitle">{{ $unread ? $unread.' unread' : 'You are all caught up.' }}</p>
            </div>
            <div class="action-row action-row--tight">
                <a href="{{ route('notifications') }}" @class(['btn btn--sm', 'btn--secondary' => $unreadOnly])>All</a>
                <a href="{{ route('notifications', ['filter' => 'unread']) }}" @class(['btn btn--sm', 'btn--secondary' => ! $unreadOnly])>Unread</a>
                @if ($unread)
                    <form method="post" action="{{ route('notifications.read-all') }}">
                        @csrf @method('PATCH')
                        <button type="submit" class="btn btn--secondary btn--sm"><x-icon name="check-square" :size="16" /> Mark all as read</button>
                    </form>
                @endif
            </div>
        </header>

        @if ($notifications->isEmpty())
            <x-empty-state icon="bell" :title="$unreadOnly ? 'No unread notifications' : 'No notifications yet'"
                text="Updates about your orders, payments and listings will appear here."
                action="View My Orders" :href="route('orders.index')" />
        @else
            <ul class="notice-list">
                @foreach ($notifications as $notification)
                    <li @class(['notice', 'is-unread' => $notification->unread()])>
                        <form method="post" action="{{ route('notifications.open', $notification->id) }}" class="notice__open">
                            @csrf
                            <button type="submit">
                                <span class="notice__icon"><x-icon :name="$notification->data['icon'] ?? 'bell'" :size="20" /></span>
                                <span class="notice__text">
                                    <strong>{{ $notification->data['title'] }}</strong>
                                    <span>{{ $notification->data['body'] }}</span>
                                    <x-date :value="$notification->created_at" :time="true" class="notice__time" />
                                </span>
                                @if ($notification->unread())<span class="sr-only">Unread</span>@endif
                            </button>
                        </form>
                        <form method="post" action="{{ route('notifications.destroy', $notification->id) }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="icon-btn" aria-label="Remove notification"><x-icon name="x" :size="18" /></button>
                        </form>
                    </li>
                @endforeach
            </ul>

            <x-pagination :paginator="$notifications" />
        @endif
    </div>
@endsection
