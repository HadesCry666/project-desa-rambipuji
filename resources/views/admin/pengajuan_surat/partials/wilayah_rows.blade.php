<div class="wilayah-group" data-group="{{ $group }}">
    <div class="form-row align-items-center mb-2">
        <label class="col-sm-3 col-form-label col-form-label-sm font-weight-bold text-sm-right">Propinsi{{ $colon ?? ':' }}</label>
        <div class="col-sm-5 mb-1 mb-sm-0">
            <select class="form-control form-control-sm sel-wilayah-propinsi sel-dom-propinsi-{{ $group }}" data-group="{{ $group }}" data-id="{{ $id }}">
                <option value="">- Pilih Propinsi -</option>
            </select>
        </div>
        <div class="col-sm-4">
            <input type="text" class="form-control form-control-sm inp-wilayah-propinsi inp-dom-propinsi-{{ $group }}" data-group="{{ $group }}" placeholder="Propinsi" style="background-color: #f9f7d9;">
        </div>
    </div>
    <div class="form-row align-items-center mb-2">
        <label class="col-sm-3 col-form-label col-form-label-sm font-weight-bold text-sm-right">Kota / Kabupaten{{ $colon ?? ':' }}</label>
        <div class="col-sm-5 mb-1 mb-sm-0">
            <select class="form-control form-control-sm sel-wilayah-kota sel-dom-kota-{{ $group }}" data-group="{{ $group }}" data-id="{{ $id }}" disabled>
                <option value="">- Pilih Kota / Kabupaten -</option>
            </select>
        </div>
        <div class="col-sm-4">
            <input type="text" class="form-control form-control-sm inp-wilayah-kota inp-dom-kota-{{ $group }}" data-group="{{ $group }}" placeholder="Kota" style="background-color: #f9f7d9;">
        </div>
    </div>
    <div class="form-row align-items-center mb-2">
        <label class="col-sm-3 col-form-label col-form-label-sm font-weight-bold text-sm-right">Kecamatan{{ $colon ?? ':' }}</label>
        <div class="col-sm-5 mb-1 mb-sm-0">
            <select class="form-control form-control-sm sel-wilayah-kecamatan sel-dom-kecamatan-{{ $group }}" data-group="{{ $group }}" data-id="{{ $id }}" disabled>
                <option value="">- Pilih Kecamatan -</option>
            </select>
        </div>
        <div class="col-sm-4">
            <input type="text" class="form-control form-control-sm inp-wilayah-kecamatan inp-dom-kecamatan-{{ $group }}" data-group="{{ $group }}" placeholder="Kecamatan" style="background-color: #f9f7d9;">
        </div>
    </div>
    <div class="form-row align-items-center">
        <label class="col-sm-3 col-form-label col-form-label-sm font-weight-bold text-sm-right">Kelurahan / Desa{{ $colon ?? ':' }}</label>
        <div class="col-sm-5 mb-1 mb-sm-0">
            <select class="form-control form-control-sm sel-wilayah-desa sel-dom-desa-{{ $group }}" data-group="{{ $group }}" data-id="{{ $id }}" disabled>
                <option value="">- Pilih Kelurahan / Desa -</option>
            </select>
        </div>
        <div class="col-sm-4">
            <input type="text" class="form-control form-control-sm inp-wilayah-desa inp-dom-desa-{{ $group }}" data-group="{{ $group }}" placeholder="Kelurahan / desa" style="background-color: #f9f7d9;">
        </div>
    </div>
</div>
