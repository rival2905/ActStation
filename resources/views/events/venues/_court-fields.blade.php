@php
    $surfaces = \App\Contracts\VenueCatalog::SURFACES;
    $conditions = \App\Contracts\VenueCatalog::CONDITIONS;
    $surface = $courtValues['surface'] ?? '';
@endphp
<div class="row g-3">
    <div class="col-12">
        <label class="form-label" for="{{ $courtPrefix }}-name">Nama lapangan <span class="text-danger">*</span></label>
        <input class="form-control {{ $courtErrors->has($courtNameField) ? 'is-invalid' : '' }}" id="{{ $courtPrefix }}-name" name="{{ $courtNameField }}" value="{{ $courtValues[$courtNameField] ?? '' }}" placeholder="Contoh: Lapangan 1" maxlength="255" required>
        @if($courtErrors->has($courtNameField))<div class="invalid-feedback">{{ $courtErrors->first($courtNameField) }}</div>@endif
    </div>
    <div class="col-sm-6">
        <label class="form-label" for="{{ $courtPrefix }}-surface">Jenis permukaan @unless($courtAdmin)<span class="text-danger">*</span>@endunless</label>
        <select class="form-select {{ $courtErrors->has('surface') ? 'is-invalid' : '' }}" id="{{ $courtPrefix }}-surface" name="surface" @required(! $courtAdmin)>
            <option value="">{{ $courtAdmin ? 'Belum diisi' : 'Pilih permukaan' }}</option>
            @foreach($surfaces as $value => $label)<option value="{{ $value }}" @selected($surface === $value)>{{ $label }}</option>@endforeach
            @if($courtAdmin && $surface !== '' && ! array_key_exists($surface, $surfaces))
                <option value="{{ $surface }}" data-legacy selected>{{ $surface }}</option>
            @endif
        </select>
        @if($courtErrors->has('surface'))<div class="invalid-feedback">{{ $courtErrors->first('surface') }}</div>@endif
    </div>
    <div class="col-sm-6">
        <label class="form-label" for="{{ $courtPrefix }}-condition">Kondisi fisik @unless($courtAdmin)<span class="text-danger">*</span>@endunless</label>
        <select class="form-select {{ $courtErrors->has('condition') ? 'is-invalid' : '' }}" id="{{ $courtPrefix }}-condition" name="condition" @required(! $courtAdmin)>
            @if($courtAdmin)<option value="">Belum dinilai</option>@endif
            @foreach($conditions as $value => $label)<option value="{{ $value }}" @selected(($courtValues['condition'] ?? ($courtAdmin ? '' : 'Good')) === $value)>{{ $label }}</option>@endforeach
        </select>
        @if($courtErrors->has('condition'))<div class="invalid-feedback">{{ $courtErrors->first('condition') }}</div>@endif
    </div>
    <div class="col-sm-6">
        <label class="form-label" for="{{ $courtPrefix }}-indoor">Lokasi lapangan</label>
        <select class="form-select" id="{{ $courtPrefix }}-indoor" name="is_indoor" required>
            <option value="1" @selected((int) ($courtValues['is_indoor'] ?? 1) === 1)>Dalam ruangan</option>
            <option value="0" @selected((int) ($courtValues['is_indoor'] ?? 1) === 0)>Luar ruangan</option>
        </select>
    </div>
    @if($courtAdmin)
        <div class="col-sm-6">
            <label class="form-label" for="{{ $courtPrefix }}-active">Status penggunaan</label>
            <select class="form-select" id="{{ $courtPrefix }}-active" name="is_active" required>
                <option value="1" @selected((int) ($courtValues['is_active'] ?? 1) === 1)>Aktif</option>
                <option value="0" @selected((int) ($courtValues['is_active'] ?? 1) === 0)>Nonaktif</option>
            </select>
        </div>
    @endif
</div>
