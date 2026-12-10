@extends('layouts.public')

@section('title', 'Jadwal Pertandingan &amp; Lapangan — ' . $event->title . ' — ActStation')
@section('meta_description', 'Jadwal pertandingan lengkap, jam tanding, dan penempatan lapangan untuk turnamen ' . $event->title . ' di ActStation.')
@section('meta_keywords', 'jadwal pertandingan, jam tanding, jadwal laga, ' . $event->title . ', jadwal lapangan')
@section('og_title', 'Jadwal Pertandingan — ' . $event->title)
@section('og_description', 'Jadwal pertandingan lengkap turnamen ' . $event->title . '.')

@section('content')
@include('public.events._header-and-tabs', [
    'event' => $event,
    'activeTab' => 'schedule',
    'h1Class' => 'h2 fw-bolder mb-1',
    'subtitle' => 'Jadwal Pertandingan Lengkap & Plotting Lapangan',
])

<div class="card mb-4">
    <div class="card-header bg-body-tertiary">
        <h6 class="mb-0">Daftar Pertandingan ({{ $games->count() }} Laga)</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-striped align-middle mb-0 fs-10">
                <thead class="bg-200">
                    <tr>
                        <th style="width: 140px;">Waktu & Jam</th>
                        <th>Kategori</th>
                        <th class="text-end" style="width: 30%;">Tim A</th>
                        <th class="text-center" style="width: 80px;">VS</th>
                        <th style="width: 30%;">Tim B</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($games as $game)
                    <tr>
                        <td>
                            <div class="fw-bold">{{ $game->game_time?->format('d M Y') ?? 'TBA' }}</div>
                            <small class="text-muted">{{ $game->game_time?->format('H:i') ?? '-' }} WIB</small>
                        </td>
                        <td>
                            <span class="badge badge-subtle-secondary border">{{ $game->category?->name ?? '-' }}</span>
                        </td>
                        <td class="text-end fw-bold">
                            {{ $game->teamA?->team_name ?? $game->team_a_label ?? 'TBD' }}
                        </td>
                        <td class="text-center">
                            @if($game->game_status === 'finished')
                                <span class="badge bg-dark fs-10">{{ $game->score_a ?? 0 }} - {{ $game->score_b ?? 0 }}</span>
                            @else
                                <span class="badge badge-subtle-secondary">VS</span>
                            @endif
                        </td>
                        <td class="fw-bold">
                            {{ $game->teamB?->team_name ?? $game->team_b_label ?? 'TBD' }}
                        </td>
                        <td class="text-center">
                            @php
                                $statusBadge = match($game->game_status) {
                                    'finished' => 'success',
                                    'live' => 'danger',
                                    default => 'secondary',
                                };
                            @endphp
                            <span class="badge badge-subtle-{{ $statusBadge }}">
                                {{ strtoupper($game->game_status) }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">
                            Belum ada jadwal pertandingan yang diterbitkan.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
