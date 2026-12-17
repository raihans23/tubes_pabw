@extends('layouts.app')
@section('title', 'Notifikasi')
@section('heading', 'Notifikasi')
@section('content')
<div class="page-toolbar"><p>Informasi aktivitas sistem dan pembaruan persediaan.</p><form method="POST" action="{{ route('notifications.read-all') }}">@csrf @method('PATCH')<button class="button button-soft" type="submit">Tandai Semua Dibaca</button></form></div>
<div class="notification-list">@forelse($notifications as $item)<article class="panel notification-card {{ $item->status === 'BELUM_DIBACA' ? 'unread' : '' }}"><div class="notification-symbol">{{ $item->kategori === 'PENJUALAN' ? '↗' : ($item->kategori === 'DISTRIBUSI' ? '⇄' : '▣') }}</div><div class="notification-content"><div class="notification-top"><strong>{{ $item->judul }}</strong><span class="tag {{ $item->status === 'BELUM_DIBACA' ? 'tag-warning' : 'tag-muted' }}">{{ str_replace('_',' ',$item->status) }}</span></div><p>{{ $item->pesan }}</p><small>{{ \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y H:i') }} · {{ $item->kategori ?? 'INFO' }}</small></div>@if($item->status === 'BELUM_DIBACA')<form method="POST" action="{{ route('notifications.read',$item->id_notifikasi) }}">@csrf @method('PATCH')<button class="button button-small button-soft" type="submit">Tandai Dibaca</button></form>@endif</article>@empty<div class="panel empty-state roomy">Belum ada notifikasi.</div>@endforelse</div>
<div class="pagination-wrap">{{ $notifications->links() }}</div>
@endsection
