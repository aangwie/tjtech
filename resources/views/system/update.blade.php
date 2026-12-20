@extends('layouts.app2')

@section('title', 'System Update')
@section('header', 'System Update')
@section('subheader', 'Pembaruan sistem dan perawatan rutin.')

@section('content')

    <div class="max-w-3xl mx-auto">
        <!-- Version Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden mb-8">
            <div class="p-8 text-center">
                <div
                    class="inline-flex items-center justify-center h-20 w-20 rounded-full bg-slate-100 text-slate-800 mb-6">
                    <i class="fab fa-github text-4xl"></i>
                </div>

                <h2 class="text-base font-semibold text-slate-500 uppercase tracking-wide mb-2">Versi Terinstall Saat Ini
                </h2>
                <div
                    class="inline-block bg-indigo-50 text-indigo-700 px-6 py-2 rounded-lg font-mono text-xl font-bold border border-indigo-100 mb-6">
                    {{ $currentVersion ?? 'v1.0.0' }}
                </div>

                Pastikan Anda telah membackup database dan file konfigurasi sebelum melakukan update.
                Sumber: <a href="#" class="text-indigo-600 hover:text-indigo-500 font-medium">Repository GitHub</a>
                </p>

                <!-- GitHub Token Form -->
                <div
                    class="mb-8 w-full mx-auto bg-slate-50 dark:bg-slate-800 p-6 rounded-xl border border-slate-200 dark:border-slate-700">
                    <form action="{{ route('system.saveToken') }}" method="POST" class="space-y-4">
                        @csrf
                        <div class="text-left">
                            <label for="github_token"
                                class="block text-sm font-bold text-slate-900 dark:text-white mb-1">GitHub Personal
                                Access Token</label>
                            <div class="relative rounded-md shadow-sm">
                                <input type="password" name="github_token" id="github_token"
                                    class="block w-full pr-10 rounded-md border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm text-slate-900 dark:bg-slate-900 dark:border-slate-600 dark:text-white dark:placeholder-slate-400"
                                    placeholder="github_pat_..." value="{{ $setting->github_token ?? '' }}">
                                <button type="button" data-toggle-password="github_token"
                                    aria-label="Tampilkan token" title="Tampilkan token"
                                    class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 focus:outline-none">
                                    <i class="fas fa-eye sm:text-sm"></i>
                                </button>
                            </div>
                            <p class="mt-1 text-xs text-slate-600 dark:text-slate-300">Token digunakan untuk autentikasi
                                private repository.</p>
                        </div>
                        <button type="submit"
                            class="w-full inline-flex justify-center rounded-md border border-transparent bg-slate-800 py-2 px-4 text-sm font-medium text-white shadow-sm hover:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2 transition-all">
                            <i class="fas fa-save mr-2 mt-0.5"></i> Simpan Token
                        </button>
                    </form>
                </div>

                <div class="flex flex-col sm:flex-row justify-center gap-4">
                    <form id="updateForm" action="{{ route('system.update') }}" method="POST">
                        @csrf
                        <button type="button" onclick="confirmUpdateSystem()"
                            class="w-full sm:w-auto inline-flex items-center justify-center rounded-lg bg-primary-600 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-primary-600/30 hover:bg-primary-500 hover:shadow-primary-600/40 transition-all transform hover:-translate-y-0.5">
                            <i class="fas fa-cloud-download-alt mr-2"></i> Cek & Update Sistem
                        </button>
                    </form>

                    <form id="migrateForm" action="{{ route('system.migrate') }}" method="POST">
                        @csrf
                        <button type="button" onclick="confirmRunMigration()"
                            class="w-full sm:w-auto inline-flex items-center justify-center rounded-lg bg-amber-400 px-6 py-3 text-sm font-bold text-white shadow-sm hover:bg-slate-700 transition-all transform hover:-translate-y-0.5">
                            <i class="fas fa-database mr-2 text-indigo-400"></i> Run Migration
                        </button>
                    </form>

                    <form action="{{ route('system.clear-cache') }}" method="POST">
                        @csrf
                        <button type="submit"
                            class="w-full sm:w-auto inline-flex items-center justify-center rounded-lg bg-white border border-slate-300 px-6 py-3 text-sm font-bold text-slate-700 shadow-sm hover:bg-slate-50 hover:text-slate-900 transition-all transform hover:-translate-y-0.5">
                            <i class="fas fa-broom mr-2 text-amber-500"></i> Clear Cache
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Database Tools Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden mb-8">
            <div class="p-6 border-b border-slate-100 flex items-center gap-3">
                <div class="p-2 bg-indigo-50 rounded-lg text-indigo-600">
                    <i class="fas fa-database text-xl"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-800">Database Tools</h3>
                    <p class="text-xs text-slate-500">Backup and restore your database files.</p>
                </div>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <!-- Backup Section -->
                    <div class="space-y-4">
                        <h4 class="text-sm font-semibold text-slate-700 flex items-center">
                            <i class="fas fa-download mr-2 text-indigo-500"></i> Backup Database
                        </h4>
                        <p class="text-xs text-slate-500 italic">Unduh salinan basis data Anda saat ini dalam format .sql.
                        </p>
                        <a href="{{ route('system.backup') }}"
                            class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-bold text-white shadow-md hover:bg-indigo-500 transition-all">
                            <i class="fas fa-file-export mr-2"></i> Download Backup (.sql)
                        </a>
                    </div>

                    <!-- Restore Section -->
                    <div class="space-y-4">
                        <h4 class="text-sm font-semibold text-slate-700 flex items-center">
                            <i class="fas fa-upload mr-2 text-amber-500"></i> Restore Database
                        </h4>
                        <form id="restoreForm" action="{{ route('system.restore') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="space-y-3">
                                <input type="file" name="backup_file" required accept=".sql"
                                    class="block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 transition-all">
                                <button type="button" onclick="confirmRestoreDatabase()"
                                    class="inline-flex items-center justify-center rounded-lg bg-amber-500 px-4 py-2 text-sm font-bold text-white shadow-md hover:bg-amber-400 transition-all">
                                    <i class="fas fa-file-import mr-2"></i> Upload & Restore
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Log Terminal -->
        @if(session('log'))
            <div class="bg-slate-900 rounded-2xl shadow-lg border border-slate-800 overflow-hidden font-mono text-sm">
                <div class="bg-slate-800 px-4 py-2 border-b border-slate-700 flex items-center gap-2">
                    <div class="flex gap-1.5">
                        <div class="w-3 h-3 rounded-full bg-red-500"></div>
                        <div class="w-3 h-3 rounded-full bg-yellow-500"></div>
                        <div class="w-3 h-3 rounded-full bg-green-500"></div>
                    </div>
                    <span class="ml-2 text-slate-400 text-xs text-center flex-1">Update Log Terminal</span>
                </div>
                <div
                    class="p-4 text-green-400 max-h-[400px] overflow-y-auto whitespace-pre-wrap leading-relaxed custom-scrollbar">
                    {{ session('log') }}
                </div>
                <div class="bg-slate-800 px-4 py-3 border-t border-slate-700">
                    @if(session('status') == 'success')
                        <div class="text-green-400 font-bold flex items-center"><i class="fas fa-check-circle mr-2"></i>
                            {{ session('message') }}</div>
                    @elseif(session('status') == 'info')
                        <div class="text-blue-400 font-bold flex items-center"><i class="fas fa-info-circle mr-2"></i>
                            {{ session('message') }}</div>
                    @else
                        <div class="text-red-400 font-bold flex items-center"><i class="fas fa-exclamation-triangle mr-2"></i>
                            {{ session('message') }}</div>
                    @endif
                </div>
            </div>
        @endif
    </div>

@endsection

@push('styles')
    <style>
        .custom-scrollbar::-webkit-scrollbar {
            width: 8px;
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            bg: #1e293b;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            bg: #334155;
            border-radius: 4px;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            bg: #475569;
        }
    </style>
@endpush

@push('scripts')
    <script>
        function confirmUpdateSystem() {
            Swal.fire({
                title: 'Update Sistem?',
                text: 'Pastikan Anda telah membackup database dan file konfigurasi sebelum melanjutkan. File yang diedit manual di hosting mungkin akan tertimpa.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#4f46e5',
                cancelButtonColor: '#64748b',
                confirmButtonText: '<i class="fas fa-cloud-download-alt mr-2"></i> Ya, Update Sekarang',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Memproses Update...',
                        text: 'Harap tunggu, sistem sedang melakukan pull data, migrasi database, dan membersihkan cache.',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    document.getElementById('updateForm').submit();
                }
            });
        }

        function confirmRunMigration() {
            Swal.fire({
                title: 'Jalankan Migrasi?',
                text: 'Apakah Anda yakin ingin menjalankan migrasi database secara manual?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#fbbf24',
                cancelButtonColor: '#64748b',
                confirmButtonText: '<i class="fas fa-database mr-2"></i> Ya, Jalankan',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Menjalankan Migrasi...',
                        text: 'Harap tunggu, proses migrasi sedang berjalan.',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    document.getElementById('migrateForm').submit();
                }
            });
        }

        function confirmRestoreDatabase() {
            const fileInput = document.querySelector('input[name="backup_file"]');
            if (!fileInput.files || fileInput.files.length === 0) {
                Swal.fire({
                    title: 'File Belum Dipilih',
                    text: 'Silakan pilih file backup (.sql) terlebih dahulu.',
                    icon: 'warning',
                    confirmButtonColor: '#4f46e5'
                });
                return;
            }

            Swal.fire({
                title: 'Peringatan Restore!',
                text: 'Proses restore akan menghapus seluruh data saat ini dan menggantinya dengan isi file backup. Tindakan ini tidak dapat dibatalkan! Lanjutkan?',
                icon: 'error',
                showCancelButton: true,
                confirmButtonColor: '#f43f5e',
                cancelButtonColor: '#64748b',
                confirmButtonText: '<i class="fas fa-file-import mr-2"></i> Ya, Restore Sekarang',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Mengembalikan Database...',
                        text: 'Harap tunggu, database sedang di-restore.',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    document.getElementById('restoreForm').submit();
                }
            });
        }
    </script>
@endpush