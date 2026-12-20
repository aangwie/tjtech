{{--
    Bahasa Indonesia untuk DataTables (inline, tanpa fetch file eksternal).
    Menghindari error: "DataTables warning: i18n file loading error" (tn/21).
    Dipakai dengan: language: window.DATATABLES_LANG_ID  (atau spread + override).
--}}
<script>
    window.DATATABLES_LANG_ID = {
        search: "Cari:",
        searchPlaceholder: "Cari...",
        lengthMenu: "Tampilkan _MENU_ data",
        info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
        infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
        infoFiltered: "(disaring dari _MAX_ total data)",
        zeroRecords: "Tidak ada data yang ditemukan",
        emptyTable: "Tidak ada data tersedia pada tabel",
        loadingRecords: "Memuat...",
        processing: "Sedang memproses...",
        paginate: {
            first: "Pertama",
            last: "Terakhir",
            next: "Berikutnya",
            previous: "Sebelumnya"
        },
        aria: {
            sortAscending: ": aktifkan untuk mengurutkan kolom naik",
            sortDescending: ": aktifkan untuk mengurutkan kolom turun"
        }
    };
</script>
