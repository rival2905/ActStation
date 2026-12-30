@extends($admin ? 'layouts.app' : 'layouts.panel')
@section('title', 'Wedding Planner · ActStation')
@section('content')
<div id="wedding-app" data-admin="{{ (int) $admin }}" data-wedding="{{ $wedding }}" class="mb-4">
    <div class="card p-4">Menyiapkan Wedding Planner…</div>
</div>
@endsection
@push('scripts')
    <script src="{{ asset('assets/vendors/fullcalendar/index.global.min.js') }}"></script>
    @vite('resources/js/wedding/main.js')
@endpush
