{{-- Info Box Kuning --}}
<div class="p-3 mb-3 rounded" style="background-color: #fffbe6; border: 1px solid #f0e2a8; font-size: 0.85rem; color: #333;">
    Apabila <span class="text-danger font-weight-bold">propinsi, kabupaten, kecamatan atau desa</span> tidak ada atau tidak sama dengan identitas, isi data propinsi, kabupaten, kecamatan atau desa sesuaikan dengan identitas disebelahnya.
</div>

{{-- Input Wilayah (Dropdown + Input Manual di Sebelahnya) --}}
<div class="mb-3">
    @include('admin.pengajuan_surat.partials.wilayah_rows', ['group' => 'dom-' . $id, 'id' => $id])
</div>

{{-- Editor Teks Keterangan --}}
<div class="p-3 rounded mb-2" style="background-color: #fffbe6; border: 1px solid #f0e2a8;">
    <div class="border rounded bg-white overflow-hidden">
        <div class="bg-light border-bottom px-2 py-1 d-flex align-items-center">
            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 mr-1 btn-dom-format" data-id="{{ $id }}" data-tag="b" title="Tebal (Bold)"><strong>B</strong></button>
            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 btn-dom-format" data-id="{{ $id }}" data-tag="i" title="Miring (Italic)"><em>I</em></button>
        </div>
        <textarea class="form-control border-0 rounded-0 auto-resize-textarea inp-dom-teks-{{ $id }}" rows="5" style="resize: none; overflow: hidden; font-size: 0.9rem; line-height: 1.5;">{{ $defaultTeks }}</textarea>
    </div>
</div>
