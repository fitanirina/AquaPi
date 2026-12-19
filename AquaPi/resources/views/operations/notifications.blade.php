@extends('layouts.app')

@section('title', 'Centre de notifications')

@section('content')
    <div class="page-heading compact-heading">
        <div>
            <span class="eyebrow">CENTRE DE SUIVI</span>
            <h1>Notifications</h1>
            <p>Alertes de qualité de l’eau et signaux de stock de cette exploitation.</p>
        </div>
        @if (auth()->user()->unreadNotifications()->exists())
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button class="button button-secondary" type="submit">Tout marquer comme lu</button>
            </form>
        @endif
    </div>

    <section class="panel data-panel">
        <form class="filter-bar" method="GET">
            <select name="etat" aria-label="Filtrer les notifications">
                <option value="toutes" {{ request('etat', 'toutes') === 'toutes' ? 'selected' : '' }}>Toutes</option>
                <option value="non_lues" {{ request('etat') === 'non_lues' ? 'selected' : '' }}>Non lues</option>
                <option value="lues" {{ request('etat') === 'lues' ? 'selected' : '' }}>Lues</option>
            </select>
            <button class="button button-dark" type="submit">Filtrer la liste</button>
            @if (request('etat'))
                <a class="clear-filter" href="{{ route('notifications.index') }}">Réinitialiser</a>
            @endif
        </form>

        <div class="table-meta">
            <span>{{ $items->total() }} notification(s)</span>
            <span>Page {{ $items->currentPage() }} / {{ max(1, $items->lastPage()) }}</span>
        </div>

        <div class="notification-list">
            @forelse ($items as $notification)
                @php
                    $data = $notification->data;
                    $isStockNotification = ($data['type'] ?? '') === 'stock_critique';
                    $isUnread = ! $notification->read_at;
                    $isResolved = ! empty($data['resolved_at']);
                @endphp
                <article class="notification-row {{ $isUnread ? 'is-unread' : 'is-read' }}">
                    <span class="notification-mark" aria-hidden="true">{{ $isStockNotification ? 'S' : '!' }}</span>
                    <div class="notification-copy">
                        <div class="notification-title">
                            <strong>{{ $data['title'] ?? ($isStockNotification ? 'Stock critique' : 'Alerte qualité de l’eau') }}</strong>
                            <span class="priority-tag {{ ($data['gravite'] ?? '') === 'critique' ? 'priority-high' : '' }}">{{ ucfirst($data['gravite'] ?? 'suivi') }}</span>
                            @if ($isUnread)
                                <span class="unread-dot">Non lue</span>
                            @endif
                        </div>
                        <p>
                            {{ $data['message'] ?? 'Une nouvelle notification est disponible.' }}
                            @if (! empty($data['bassin']))
                                <br><strong>Bassin :</strong> {{ $data['bassin'] }}
                            @endif
                            @if (! empty($data['recommendation']))
                                <br><strong>À faire :</strong> {{ $data['recommendation'] }}
                            @endif
                            @if ($isResolved && ! empty($data['alerte_id']))
                                <br><strong>État :</strong> Alerte résolue
                            @endif
                            @if ($isResolved && ! empty($data['intrant_id']))
                                <br><strong>État :</strong> Stock réapprovisionné
                            @endif
                        </p>
                        <small>{{ optional($notification->created_at)->format('d/m/Y à H:i') }}</small>
                    </div>
                    <div class="notification-actions">
                        @if (! empty($data['alerte_id']))
                            <a class="table-action" href="{{ $data['url'] ?? route('operations.alertes', ['statut' => $isResolved ? 'resolue' : 'actives', 'alerte_id' => $data['alerte_id']]) }}">Voir l’alerte →</a>
                        @endif
                        @if (! empty($data['intrant_id']))
                            <a class="table-action" href="{{ route('operations.stocks', ['q' => $data['nom_intrant'] ?? '']) }}">Voir les stocks →</a>
                        @endif
                        @if ($isUnread)
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                @csrf
                                <button class="button button-secondary" type="submit">Marquer comme lue</button>
                            </form>
                        @endif
                    </div>
                </article>
            @empty
                <div class="empty-state table-empty">
                    <strong>Aucune notification dans cette vue</strong>
                    <p>Les alertes de capteurs et de stocks apparaîtront ici.</p>
                </div>
            @endforelse
        </div>
        <div class="pagination-wrap">{{ $items->links() }}</div>
    </section>
@endsection
