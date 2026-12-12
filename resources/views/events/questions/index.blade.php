@extends('layouts.panel')
@section('title','Pertanyaan Tambahan — '.$event->title)
@section('content')
@include('events._workspace_nav',['activeTab'=>'questions'])
@php
    $targetLabels = ['institution'=>'Sekali per sekolah / instansi', 'team'=>'Setiap tim olahraga', 'participant'=>'Setiap peserta kegiatan'];
@endphp
<div class="d-flex flex-wrap justify-content-between gap-2 mb-3"><div><h1 class="h4">Pertanyaan Tambahan</h1><p class="mb-0 text-body-secondary">Kumpulkan informasi yang diperlukan panitia tanpa menanyakan hal yang tidak relevan.</p></div><a class="btn btn-outline-primary align-self-start" href="{{ route('panel.organizer.questions.report',$event) }}">Lihat rekap jawaban</a></div>
<div class="alert alert-info"><strong>Contoh alur sekolah:</strong> punya kesenian? Jika <strong>Ya</strong>, tanyakan kesediaan tampil pembukaan. Pilih pengisi <strong>Pengurus instansi</strong> agar cukup dijawab sekali per sekolah, bukan setiap tim. Minat bukan penetapan penampil.</div>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
<details class="card my-3" @if(old('_form_key') === 'new' || count($questions) === 0) open @endif><summary class="card-header text-primary fw-bold">+ Tambah pertanyaan</summary><div class="card-body"><form data-question-form data-form-key="new" method="POST" action="{{ route('panel.organizer.questions.store',$event) }}">@csrf @include('events.questions._fields',['question'=>null,'key'=>'new'])<button class="btn btn-primary">Simpan pertanyaan</button></form></div></details>
@forelse($questions as $question)
@php
    $isEditing = old('_form_key') === 'q-'.$question['id'];
    $hasDependents = ! empty($question['has_dependents']);
@endphp
<section class="card mb-3">
    <div class="card-body text-break">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
            <div>
                <h2 class="h6 mb-1">{{ $question['order'] }}. {{ $question['label'] }}</h2>
                <p class="small text-body-secondary mb-0">
                    {{ $targetLabels[$question['target']] }}
                    · {{ $question['is_required'] ? 'Wajib jika tampil' : 'Opsional' }}
                    · {{ empty($question['institution_types']) ? 'Semua jenis instansi' : implode(', ',array_map(fn($t)=>['school'=>'Sekolah','university'=>'Kampus','club'=>'Klub'][$t] ?? $t,$question['institution_types'])) }}
                    @if(! empty($question['school_levels']))
                    · Jenjang: {{ implode(', ', array_map('strtoupper', $question['school_levels'])) }}
                    @endif
                </p>
            </div>
            @if(! $question['has_answers'])
            <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                <button type="button" class="btn btn-sm btn-falcon-default" data-bs-toggle="collapse" data-bs-target="#edit-question-{{ $question['id'] }}" aria-expanded="{{ $isEditing ? 'true' : 'false' }}" aria-controls="edit-question-{{ $question['id'] }}">
                    <span class="fas fa-edit me-1" aria-hidden="true"></span>Ubah
                </button>
                @if($hasDependents)
                <button type="button" class="btn btn-sm btn-outline-danger" disabled title="Hapus atau ubah pertanyaan lanjutannya terlebih dahulu">
                    <span class="fas fa-trash-alt me-1" aria-hidden="true"></span>Hapus
                </button>
                @else
                <form method="POST" action="{{ route('panel.organizer.questions.destroy', [$event, $question['id']]) }}" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus pertanyaan ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger">
                        <span class="fas fa-trash-alt me-1" aria-hidden="true"></span>Hapus
                    </button>
                </form>
                @endif
            </div>
            @endif
        </div>
        @if(! empty($question['help_text']))
        <p class="small text-body-secondary mb-2">{{ $question['help_text'] }}</p>
        @endif
        @if($question['depends_on_question_id'])
        <p class="rounded bg-100 p-2 small mb-2">Tampil jika “{{ collect($questions)->firstWhere('id',$question['depends_on_question_id'])['label'] ?? 'Pertanyaan sebelumnya' }}” dijawab <strong>{{ $question['conditional_value'] }}</strong>.</p>
        @else
        <p class="small text-body-secondary mb-2">Tampil untuk semua pengisi yang sesuai sasaran.</p>
        @endif
        @if($question['type'] === 'select')
        <p class="small mb-2">Pilihan: {{ implode(' / ',$question['options'] ?? []) }}</p>
        @endif
        @if($question['has_answers'])
        <p class="small text-body-secondary mb-0"><span class="fas fa-lock me-1" aria-hidden="true"></span>Terkunci karena sudah ada jawaban dari kelompok pengisi ini.</p>
        @else
        @if($hasDependents)
        <p class="small text-body-secondary mb-0"><span class="fas fa-link me-1" aria-hidden="true"></span>Dipakai sebagai syarat pertanyaan lanjutan. Hapus atau ubah pertanyaan lanjutannya terlebih dahulu jika ingin menghapus pertanyaan ini.</p>
        @endif
        <div id="edit-question-{{ $question['id'] }}" class="collapse mt-3 border-top pt-3 @if($isEditing) show @endif">
            <form data-question-form data-form-key="q-{{ $question['id'] }}" method="POST" action="{{ route('panel.organizer.questions.update',[$event,$question['id']]) }}">
                @csrf
                @method('PUT')
                @include('events.questions._fields',['key'=>'q-'.$question['id']])
                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary btn-sm"><span class="fas fa-save me-1" aria-hidden="true"></span>Simpan perubahan</button>
                    <button type="button" class="btn btn-falcon-default btn-sm" data-bs-toggle="collapse" data-bs-target="#edit-question-{{ $question['id'] }}">Batal</button>
                </div>
            </form>
        </div>
        @endif
    </div>
</section>
@empty<p class="text-body-secondary">Belum ada pertanyaan. Tambahkan pertanyaan pertama, lalu buat pertanyaan lanjutan jika diperlukan.</p>@endforelse
<script type="application/json" id="event-questions-json">{!! json_encode($questions, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
<script type="module" src="{{ asset('assets/js/event-organizer-forms.js') }}"></script>
@endsection
