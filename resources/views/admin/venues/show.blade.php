@extends('layouts.app')

@section('title', 'Detail Venue: ' . $venue->name . ' - ActStation')

@section('content')
@php
    $courtToRetry = $courts->first(fn ($court) => $errors->hasBag('courtEdit'.$court->id));
    $courtOldValues = array_filter(session()->getOldInput(), 'is_scalar');
    $courtSurfaces = \App\Contracts\VenueCatalog::SURFACES;
    $courtConditions = \App\Contracts\VenueCatalog::CONDITIONS;
@endphp
<div class="row gy-3 mb-3">
    <div class="col-12 d-flex justify-content-between align-items-center">
        <div>
            <h4 class="mb-1 text-900 fw-bold">{{ $venue->name }}</h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 fs-11">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.venues.index') }}">Venue</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $venue->name }}</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2">
            @can('venue.update')
            <a href="{{ route('admin.venues.edit', $venue) }}" class="btn btn-sm btn-primary">
                <span class="fas fa-edit me-1"></span> Edit Venue
            </a>
            @endcan
            <a href="{{ route('admin.venues.index') }}" class="btn btn-sm btn-falcon-default">
                <span class="fas fa-arrow-left me-1"></span> Kembali
            </a>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    {{-- Info Venue --}}
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header bg-body-tertiary d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fs-10 text-900 fw-bold">Informasi Venue</h6>
                @if($venue->is_active)
                    <span class="badge rounded-pill badge-subtle-success">Aktif</span>
                @else
                    <span class="badge rounded-pill badge-subtle-danger">Nonaktif</span>
                @endif
            </div>
            <div class="card-body">
                @if($venue->image)
                    <div class="mb-3 text-center">
                        <img src="{{ asset('storage/' . $venue->image) }}" alt="{{ $venue->name }}" class="img-fluid rounded" style="max-height: 200px; width: 100%; object-fit: cover;">
                    </div>
                @endif

                <table class="table table-sm table-borderless fs-10 mb-0">
                    <tbody>
                        <tr>
                            <td class="text-600 text-nowrap" style="width: 120px;">Nama Venue</td>
                            <td class="fw-semi-bold text-900">: {{ $venue->name }}</td>
                        </tr>
                        <tr>
                            <td class="text-600 text-nowrap">Alamat</td>
                            <td class="text-800">: {{ $venue->address ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="text-600 text-nowrap">Wilayah</td>
                            <td class="text-800">:
                                {{ implode(', ', array_filter([$venue->subdistrict?->nama, $venue->city?->nama, $venue->province?->nama])) ?: '-' }}
                            </td>
                        </tr>
                        <tr>
                            <td class="text-600 text-nowrap">Koordinat</td>
                            <td class="text-800 font-monospace">:
                                @if($venue->latitude && $venue->longitude)
                                    {{ $venue->latitude }}, {{ $venue->longitude }}
                                    <a href="https://maps.google.com/?q={{ $venue->latitude }},{{ $venue->longitude }}" target="_blank" class="ms-1 fs-11" title="Buka di Google Maps">
                                        <span class="fas fa-external-link-alt"></span>
                                    </a>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="text-600 text-nowrap">Kapasitas</td>
                            <td class="text-800">: {{ $venue->capacity ? number_format($venue->capacity) . ' penonton' : '-' }}</td>
                        </tr>
                        <tr>
                            <td class="text-600 text-nowrap">Fasilitas</td>
                            <td>:
                                @if(is_array($venue->facilities) && count($venue->facilities) > 0)
                                    <div class="d-inline-flex flex-wrap gap-1 align-items-center">
                                        @foreach($venue->facilities as $facility)
                                            <span class="badge badge-subtle-secondary fs-11">{{ $facility }}</span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-500">-</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="text-600 text-nowrap">Jumlah Lapangan</td>
                            <td class="fw-semi-bold text-primary">: {{ $courts->count() }} Lapangan</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Manajemen Lapangan (Courts) --}}
    <div class="col-lg-7">
        {{-- Card Form Tambah Lapangan --}}
        @can('venue-court.create')
        <div class="card mb-3">
            <div class="card-header bg-body-tertiary">
                <h6 class="mb-0 fs-10 text-900 fw-bold">
                    <span class="fas fa-plus-circle me-1 text-primary"></span> Tambah Lapangan Baru
                </h6>
            </div>
            <div class="card-body">
                <form id="createCourtForm" method="POST" action="{{ route('admin.venues.courts.store', $venue) }}">
                    @csrf
                    @include('events.venues._court-fields', [
                        'courtPrefix' => 'admin-new-court', 'courtNameField' => 'name', 'courtAdmin' => true,
                        'courtValues' => $errors->hasBag('default') ? $courtOldValues : [], 'courtErrors' => $errors->getBag('default'),
                    ])
                    <div class="d-flex justify-content-end mt-3">
                        <button type="submit" class="btn btn-primary">
                            <span class="fas fa-plus me-1"></span> Simpan Lapangan
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @endcan

        {{-- Tabel Daftar Lapangan --}}
        <div class="card">
            <div class="card-header bg-body-tertiary d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fs-10 text-900 fw-bold">Daftar Lapangan ({{ $courts->count() }})</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive scrollbar">
                    <table class="table table-hover table-striped fs-10 mb-0">
                        <thead class="bg-200 text-900">
                            <tr>
                                <th class="py-2">Nama Lapangan</th>
                                <th class="py-2">Permukaan</th>
                                <th class="py-2 text-center">Kondisi fisik</th>
                                <th class="py-2 text-center">Lokasi</th>
                                <th class="py-2 text-center">Status penggunaan</th>
                                <th class="py-2 text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="list">
                            @forelse($courts as $court)
                            <tr>
                                <td class="align-middle fw-semi-bold text-900">
                                    {{ $court->name }}
                                </td>
                                <td class="align-middle text-600">
                                    {{ $courtSurfaces[$court->surface] ?? $court->surface ?? 'Belum diisi' }}
                                </td>
                                <td class="align-middle text-center">
                                    {{ $courtConditions[$court->condition] ?? 'Belum dinilai' }}
                                </td>
                                <td class="align-middle text-center">
                                    @if($court->is_indoor)
                                        <span class="badge rounded-pill badge-subtle-info">Dalam ruangan</span>
                                    @else
                                        <span class="badge rounded-pill badge-subtle-warning">Luar ruangan</span>
                                    @endif
                                </td>
                                <td class="align-middle text-center">
                                    @if($court->is_active)
                                        <span class="badge rounded-pill badge-subtle-success">Aktif</span>
                                    @else
                                        <span class="badge rounded-pill badge-subtle-danger">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="align-middle text-end text-nowrap">
                                    <div class="d-inline-flex gap-1">
                                        @can('venue-court.update')
                                        <button type="button"
                                                class="btn btn-sm btn-falcon-default text-primary"
                                                title="Edit Lapangan"
                                                data-bs-toggle="modal"
                                                data-bs-target="#editCourtModal"
                                                data-action="{{ route('admin.venues.courts.update', [$venue, $court]) }}"
                                                data-name="{{ $court->name }}"
                                                data-surface="{{ $court->surface }}"
                                                data-condition="{{ $court->condition }}"
                                                data-indoor="{{ $court->is_indoor ? '1' : '0' }}"
                                                data-active="{{ $court->is_active ? '1' : '0' }}">
                                            <span class="fas fa-edit"></span>
                                        </button>
                                        @endcan
                                        @can('venue-court.delete')
                                        <button type="button"
                                                class="btn btn-sm btn-falcon-default text-danger"
                                                title="Hapus Lapangan"
                                                data-bs-toggle="modal"
                                                data-bs-target="#deleteCourtModal"
                                                data-action="{{ route('admin.venues.courts.destroy', [$venue, $court]) }}">
                                            <span class="fas fa-trash-alt"></span>
                                        </button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-600">
                                    <span class="fas fa-border-all fs-6 d-block mb-2 text-400"></span>
                                    Belum ada lapangan yang ditambahkan pada venue ini.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Edit Lapangan --}}
@can('venue-court.update')
<div class="modal fade" id="editCourtModal" tabindex="-1" aria-labelledby="editCourtModalLabel" aria-hidden="true" @if($courtToRetry) data-reopen="true" @endif>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" id="editCourtForm" method="POST" action="{{ $courtToRetry ? route('admin.venues.courts.update', [$venue, $courtToRetry]) : '' }}">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fs-10 fw-bold" id="editCourtModalLabel">Edit Data Lapangan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                @include('events.venues._court-fields', [
                    'courtPrefix' => 'admin-edit-court', 'courtNameField' => 'name', 'courtAdmin' => true,
                    'courtValues' => $courtToRetry ? $courtOldValues : [], 'courtErrors' => $errors->getBag('courtEdit'.$courtToRetry?->id),
                ])
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endcan

<x-modal-delete id="deleteCourtModal" title="Hapus Lapangan" message="Apakah Anda yakin ingin menghapus data lapangan ini?" />

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('editCourtModal');
    if (!modal) return;
    const form = document.getElementById('editCourtForm');
    modal.addEventListener('show.bs.modal', ({relatedTarget}) => {
        if (!relatedTarget) return;
        const {action, name, surface, condition, indoor, active} = relatedTarget.dataset;
        form.action = action;
        const surfaceSelect = form.elements.surface;
        surfaceSelect.querySelector('[data-legacy]')?.remove();
        if (surface && !Array.from(surfaceSelect.options).some(option => option.value === surface)) {
            const option = new Option(surface, surface);
            option.dataset.legacy = '';
            surfaceSelect.add(option);
        }
        for (const [field, value] of Object.entries({name, surface, condition, is_indoor: indoor, is_active: active})) {
            form.elements[field].value = value;
        }
        form.querySelectorAll('.is-invalid').forEach(input => input.classList.remove('is-invalid'));
    });
    if (modal.dataset.reopen) bootstrap.Modal.getOrCreateInstance(modal).show();
});
</script>
@endpush
@endsection
