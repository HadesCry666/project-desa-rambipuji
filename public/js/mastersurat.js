$(document).ready(function () {
    // =========================
    // BTN TAMBAH
    // =========================
    $("#btnTambahSurat").on("click", function () {
        // reset form
        $("#formSurat")[0].reset();

        // reset container berkas
        $("#containerBerkas").html("");

        // reset jumlah berkas
        jumlahBerkas = 0;

        // reset template inputs
        $("#inputJudulSurat").val("");
        $("#inputKalimatPembuka").val("");
        $("#inputIsiSurat").val("");
        $("#inputKalimatPenutup").val("");
        if ($("#collapseTemplateSurat").hasClass("show")) {
            bootstrap.Collapse.getInstance($("#collapseTemplateSurat"))?.hide();
        }

        // set form
        $("#formSurat").attr("action", $("#formSurat").data("store-url"));

        $("#formMethod").val("POST");

        // reset input
        $("#inputKodeSurat").val("");

        // title modal
        $("#modalTitle").text("Tambah Surat");

        // tampil modal
        $("#modalForm").modal("show");
    });

    // Auto-slug dari Nama Surat pada mode Tambah Surat
    $("#inputNamaSurat").on("input", function () {
        if ($("#formMethod").val() === "POST") {
            const val = $(this).val();
            const slugVal = val.toLowerCase().replace(/[^a-z0-9]/g, '-').replace(/-+/g, '-').replace(/^-|-$/g, '');
            $("#slug").val(slugVal);
        }
    });

    // =========================
    // BTN EDIT
    // =========================
    $(document).on("click", ".btnEditSurat", function () {
        const action = $(this).data("action");
        const id = $(this).data("id");
        const kodeSurat = $(this).data("kode_surat") || "";
        const nama = $(this).data("nama");
        const ket = $(this).data("keterangan");
        const slug = $(this).data("slug");
        const judul = $(this).data("judul") || "";
        const pembuka = $(this).data("pembuka") || "";
        const isi = $(this).data("isi") || "";
        const penutup = $(this).data("penutup") || "";

        // reset container berkas
        $("#containerBerkas").html("");
        jumlahBerkas = 0;

        // set form
        $("#formSurat").attr("action", action);
        $("#formMethod").val("PUT");

        // isi data
        $("#inputKodeSurat").val(kodeSurat);
        $("#inputNamaSurat").val(nama);
        $("#inputKetSurat").val(ket);
        $("#slug").val(slug);
        $("#inputJudulSurat").val(judul);
        $("#inputKalimatPembuka").val(pembuka);
        $("#inputIsiSurat").val(isi);
        $("#inputKalimatPenutup").val(penutup);

        // buka accordion jika salah satu field template terisi
        if (judul || pembuka || isi || penutup) {
            new bootstrap.Collapse($("#collapseTemplateSurat"), { toggle: false }).show();
        }

        // =========================
        // LOAD BERKAS
        // =========================
        for (let i = 1; i <= 8; i++) {
            let value = $(this).data("berkas" + i);

            if (value !== undefined && value !== null && value !== "") {
                jumlahBerkas++;

                $("#containerBerkas").append(`
                    <div class="mb-3 d-flex justify-content-between align-items-end item-berkas">
                        <div style="width: 82%;">
                            <label>
                                Berkas ${jumlahBerkas}
                            </label>
                            <input type="text"
                                   name="berkas${jumlahBerkas}"
                                   class="form-control"
                                   value="${value}"
                                   placeholder="Contoh: KTP">
                        </div>
                        <div style="width: 15%;">
                            <button type="button"
                                    class="btn btn-danger btnHapus w-100">
                                Hapus
                            </button>
                        </div>
                    </div>
                `);
            }
        }

        // title modal
        $("#modalTitle").text("Edit Surat");

        // show modal
        $("#modalForm").modal("show");
    });

    // =========================
    // BTN HAPUS DATA
    // =========================
    $(document).on("click", ".btnDeleteSurat", function (e) {
        e.preventDefault();

        const $btn = $(this);
        const $form = $btn.closest("form");
        const nama = $btn.attr("data-nama") || $btn.data("nama") || "";

        Swal.fire({
            title: "Yakin ingin menghapus?",
            text: "Data surat " + nama + " akan dihapus!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#6c757d",
            confirmButtonText: "Ya, hapus!",
            cancelButtonText: "Batal",
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: "Menghapus...",
                    text: "Mohon tunggu",
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    },
                });

                $form.submit();
            }
        });
    });

    // =========================
    // SEARCH AUTO SUBMIT
    // =========================
    let timeout = null;

    $("#searchInput").on("input", function () {
        clearTimeout(timeout);

        timeout = setTimeout(function () {
            $("#searchForm").submit();
        }, 500);
    });

    // =========================
    // INSERT PLACEHOLDER TAG
    // =========================
    $(document).on("click", ".tag-placeholder", function () {
        const tag = $(this).data("tag");
        const $target = $("#inputIsiSurat");
        const curVal = $target.val();
        $target.val(curVal + (curVal.length && !curVal.endsWith(" ") ? " " : "") + tag + " ");
        $target.focus();
    });
});