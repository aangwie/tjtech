@extends('layouts.app2')

@section('title', 'Manajemen Pelanggan')
@section('header', 'Manajemen Pelanggan')
@section('subheader', 'Kelola data pelanggan, paket, dan lokasi.')

@section('content')

    @if ($errors->any())
        <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4">
            <div class="flex items-start gap-3">
                <i class="fas fa-exclamation-circle text-red-500 mt-0.5"></i>
                <div>
                    <p class="text-sm font-bold text-red-700">Data belum bisa disimpan:</p>
                    <ul class="mt-1 list-disc list-inside text-sm text-red-600">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    <div x-data="{ 
                                            showAddModal: false, 
                                            showEditModal: false, 
                                            showImportModal: false, 
                                            showSyncModal: false,
                                            showDeleteAllModal: false,
                                            showTopupHistoryModal: false,
                                            deleteMethod: '0'
                                        }" @open-edit-modal.window="showEditModal = true"
                                           @open-topup-history.window="showTopupHistoryModal = true">

        <!-- Toolbar -->
        <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex flex-wrap gap-2">
                    <button @click="showAddModal = true"
                        class="inline-flex items-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-500 transition-all">
                        <i class="fas fa-plus mr-2"></i> Tambah Baru
                    </button>
                    <button @click="showSyncModal = true"
                        class="inline-flex items-center rounded-lg bg-white dark:bg-slate-700 border border-slate-300 dark:border-slate-600 px-4 py-2 text-sm font-medium text-slate-700 dark:text-slate-200 shadow-sm hover:bg-slate-50 dark:hover:bg-slate-600 transition-all">
                        <i class="fas fa-sync mr-2 text-slate-400"></i> Sinkron
                    </button>

                @if(Auth::user()->isSuperAdmin())
                    <form action="{{ route('customers.index') }}" method="GET" class="flex items-center gap-2">
                        <select name="admin_id" onchange="this.form.submit()" 
                            class="block w-48 rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white text-sm focus:ring-primary-500 transition-all shadow-sm py-2">
                            <option value="">-- Semua Admin --</option>
                            @foreach($admins as $adm)
                                <option value="{{ $adm->id }}" {{ $selectedAdmin == $adm->id ? 'selected' : '' }}>
                                    {{ $adm->name }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif
            </div>
            
            <div class="flex gap-2">
                <button @click="showImportModal = true"
                    class="inline-flex items-center rounded-lg bg-white dark:bg-slate-700 border border-slate-300 dark:border-slate-600 px-3 py-2 text-sm font-medium text-slate-700 dark:text-slate-200 shadow-sm hover:bg-slate-50 dark:hover:bg-slate-600 transition-all">
                    <i class="fas fa-file-upload mr-2 text-blue-500"></i> Impor
                </button>
                <a href="{{ route('customers.export') }}"
                    class="inline-flex items-center rounded-lg bg-white dark:bg-slate-700 border border-slate-300 dark:border-slate-600 px-3 py-2 text-sm font-medium text-slate-700 dark:text-slate-200 shadow-sm hover:bg-slate-50 dark:hover:bg-slate-600 transition-all">
                    <i class="fas fa-file-excel mr-2 text-green-600"></i> Ekspor
                </a>
                <button @click="showDeleteAllModal = true"
                    class="inline-flex items-center rounded-lg bg-rose-50 dark:bg-rose-900/20 border border-rose-200 dark:border-rose-900/50 px-3 py-2 text-sm font-medium text-rose-600 dark:text-rose-400 shadow-sm hover:bg-rose-100 dark:hover:bg-rose-900/40 transition-all">
                    <i class="fas fa-trash-alt mr-2"></i> Hapus Semua
                </button>
            </div>
        </div>

        <!-- Summary Card: Total Saldo -->
        <div class="mb-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm ring-1 ring-slate-900/5 dark:ring-slate-700/50 p-5">
                <div class="flex items-center gap-3">
                    <div class="flex-shrink-0 flex items-center justify-center w-11 h-11 rounded-xl bg-green-100 dark:bg-green-900/30">
                        <i class="fas fa-wallet text-green-600 dark:text-green-400 text-lg"></i>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Total Saldo</p>
                        <p class="text-xl font-bold text-green-600 dark:text-green-400">Rp {{ number_format($totalBalance, 0, ',', '.') }}</p>
                    </div>
                </div>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm ring-1 ring-slate-900/5 dark:ring-slate-700/50 p-5">
                <div class="flex items-center gap-3">
                    <div class="flex-shrink-0 flex items-center justify-center w-11 h-11 rounded-xl bg-blue-100 dark:bg-blue-900/30">
                        <i class="fas fa-users text-blue-600 dark:text-blue-400 text-lg"></i>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Total Pelanggan</p>
                        <p class="text-xl font-bold text-slate-800 dark:text-white">{{ $totalCustomers }}</p>
                    </div>
                </div>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm ring-1 ring-slate-900/5 dark:ring-slate-700/50 p-5">
                <div class="flex items-center gap-3">
                    <div class="flex-shrink-0 flex items-center justify-center w-11 h-11 rounded-xl bg-amber-100 dark:bg-amber-900/30">
                        <i class="fas fa-coins text-amber-600 dark:text-amber-400 text-lg"></i>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Memiliki Saldo</p>
                        <p class="text-xl font-bold text-slate-800 dark:text-white">{{ $customersWithBalance }} <span class="text-sm font-normal text-slate-400">pelanggan</span></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Table Card -->
        <div
            class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm ring-1 ring-slate-900/5 dark:ring-slate-700/50 overflow-hidden">
            <div class="overflow-x-auto p-4">
                <table id="tableCust" class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th
                                class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider py-3 px-4 bg-slate-50 dark:bg-slate-700/50 rounded-l-lg">
                                No. Internet</th>
                            <th
                                class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider py-3 px-4 bg-slate-50 dark:bg-slate-700/50">
                                Nama Pelanggan</th>
                            <th
                                class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider py-3 px-4 bg-slate-50 dark:bg-slate-700/50 hidden sm:table-cell">
                                Operator (PJ)</th>
                            <th
                                class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider py-3 px-4 bg-slate-50 dark:bg-slate-700/50 hidden sm:table-cell">
                                No. HP</th>
                            <th
                                class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider py-3 px-4 bg-slate-50 dark:bg-slate-700/50">
                                Harga Paket</th>
                            <th
                                class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider py-3 px-4 bg-slate-50 dark:bg-slate-700/50">
                                Saldo</th>
                            <th
                                class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider py-3 px-4 bg-slate-50 dark:bg-slate-700/50 rounded-r-lg text-right">
                                Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                        @foreach($customers as $c)
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors group">
                                <td class="px-4 py-3 align-middle">
                                    <span
                                        class="inline-flex items-center rounded-md bg-slate-100 dark:bg-slate-700 px-2 py-1 text-xs font-medium text-slate-700 dark:text-slate-300 font-mono">
                                        {{ $c->internet_number ?? '-' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 align-middle">
                                    <div class="font-medium {{ $c->is_active ? 'text-slate-900 dark:text-white' : 'text-red-600 dark:text-red-400' }}">{{ $c->name }}</div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400 flex flex-col gap-0.5">
                                        <div class="flex items-center gap-1">
                                            <i class="fas fa-user-circle"></i> {{ $c->pppoe_username }}
                                            @if(!empty($c->notes))
                                                <span class="ml-2 text-amber-500 cursor-help" title="{{ $c->notes }}">
                                                    <i class="fas fa-sticky-note"></i>
                                                </span>
                                            @endif
                                        </div>
                                        @if(Auth::user()->isSuperAdmin())
                                            <div class="text-[10px] text-primary-500 font-semibold uppercase tracking-tight">
                                                Milik: {{ $c->admin->name ?? 'System' }}
                                            </div>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-middle hidden sm:table-cell">
                                    @if($c->operator)
                                        <span
                                            class="inline-flex items-center rounded-full bg-indigo-50 dark:bg-indigo-900/30 px-2 py-1 text-xs font-medium text-indigo-700 dark:text-indigo-300">
                                            {{ $c->operator->name }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 align-middle hidden sm:table-cell">
                                    @if($c->phone)
                                        <a href="https://wa.me/{{ $c->phone }}" target="_blank"
                                            class="text-green-600 dark:text-green-400 hover:text-green-800 dark:hover:text-green-300 text-sm flex items-center gap-1">
                                            <i class="fab fa-whatsapp"></i> {{ $c->phone }}
                                        </a>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 align-middle font-medium text-slate-700 dark:text-slate-300">
                                    Rp {{ number_format($c->monthly_price, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 align-middle">
                                    <span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-semibold {{ (float)$c->balance > 0 ? 'bg-green-50 dark:bg-green-900/30 text-green-700 dark:text-green-300' : 'bg-slate-100 dark:bg-slate-700 text-slate-500 dark:text-slate-400' }}">
                                        Rp {{ number_format($c->balance, 0, ',', '.') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 align-middle text-right">
                                    <div class="flex justify-end gap-2">
                                        <button type="button"
                                            onclick="choosePrintFormat({{ $c->id }})"
                                            class="p-1.5 text-blue-600 hover:text-blue-700 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-md transition-colors"
                                            title="Cetak Kartu Router">
                                            <i class="fas fa-print"></i>
                                        </button>
                                        <button type="button"
                                            onclick="openTopUpSwal({{ $c->id }}, '{{ addslashes($c->name) }}', {{ (float)$c->balance }})"
                                            class="p-1.5 text-green-600 hover:text-green-700 hover:bg-green-50 dark:hover:bg-green-900/20 rounded-md transition-colors"
                                            title="Top Up Saldo">
                                            <i class="fas fa-wallet"></i>
                                        </button>
                                        <button
                                            class="btn-edit p-1.5 text-amber-500 hover:text-amber-600 hover:bg-amber-50 dark:hover:bg-amber-900/20 rounded-md transition-colors"
                                            data-id="{{ $c->id }}" data-internet="{{ $c->internet_number }}"
                                            data-name="{{ $c->name }}" data-phone="{{ $c->phone }}"
                                            data-price="{{ $c->monthly_price }}" data-operator="{{ $c->operator_id }}"
                                            data-address="{{ $c->address }}" data-lat="{{ $c->latitude }}"
                                            data-lng="{{ $c->longitude }}" data-profile="{{ $c->profile }}"
                                            data-notes="{{ $c->notes }}" data-active="{{ $c->is_active ? '1' : '0' }}">
                                            <i class="fas fa-pencil-alt"></i>
                                        </button>
                                        <button type="button" onclick="confirmDelete('{{ $c->id }}', '{{ $c->name }}')"
                                            class="p-1.5 text-red-600 hover:text-red-700 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-md transition-colors">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MODAL ADD (Tailwind + Alpine) -->
        <div x-show="showAddModal" class="relative z-500" aria-labelledby="modal-title" role="dialog" aria-modal="true"
            style="display: none;">
            <div x-show="showAddModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                class="fixed inset-0 bg-slate-900/75 backdrop-blur-sm transition-opacity"></div>

            <div class="fixed inset-0 z-10 w-screen overflow-y-auto">
                <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
                    <div x-show="showAddModal" x-transition:enter="ease-out duration-300"
                        x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                        x-transition:leave="ease-in duration-200"
                        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                        x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                        class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-4xl"
                        @click.away="showAddModal = false">

                        <form action="{{ route('customers.store') }}" method="POST">
                            @csrf
                            <div class="bg-white px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
                                <h3 class="text-xl font-bold leading-6 text-slate-900 mb-6" id="modal-title">Tambah
                                    Pelanggan Baru</h3>

                                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                                    <!-- Col 1: Administratif -->
                                    <div>
                                        <h4
                                            class="text-sm font-bold text-primary-600 uppercase tracking-widest mb-4 border-b border-primary-100 pb-2">
                                            Administratif</h4>

                                        <div class="space-y-4">
                                            <div>
                                                <label class="block text-sm font-medium leading-6 text-slate-900">Nomor
                                                    Internet (ID)</label>
                                                <div class="mt-1 flex rounded-md shadow-sm">
                                                    <input type="text" name="internet_number" id="addInetNum"
                                                        class="block w-full rounded-l-md border-0 py-1.5 text-slate-900 ring-1 ring-inset ring-slate-300 placeholder:text-slate-400 focus:ring-2 focus:ring-inset focus:ring-primary-600 sm:text-sm sm:leading-6"
                                                        required maxlength="8">
                                                    <button type="button" onclick="generateRandomInet()"
                                                        class="relative -ml-px inline-flex items-center gap-x-1.5 rounded-r-md px-3 py-2 text-sm font-semibold text-slate-600 ring-1 ring-inset ring-slate-300 hover:bg-slate-50">
                                                        <i class="fas fa-random"></i>
                                                    </button>
                                                </div>
                                            </div>

                                            <div>
                                                <label class="block text-sm font-medium text-slate-900">Nama
                                                    Pelanggan</label>
                                                <input type="text" name="name"
                                                    class="mt-1 block w-full rounded-md border-0 py-1.5 text-slate-900 ring-1 ring-inset ring-slate-300 placeholder:text-slate-400 focus:ring-2 focus:ring-inset focus:ring-primary-600 sm:text-sm sm:leading-6"
                                                    required>
                                            </div>

                                            <div class="grid grid-cols-2 gap-4">
                                                <div>
                                                    <label class="block text-sm font-medium text-slate-900">No. HP
                                                        (WhatsApp)</label>
                                                    <input type="text" name="phone"
                                                        class="mt-1 block w-full rounded-md border-0 py-1.5 text-slate-900 ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-inset focus:ring-primary-600 sm:text-sm sm:leading-6"
                                                        placeholder="628xxx">
                                                </div>
                                                <div>
                                                    <label class="block text-sm font-medium text-slate-900">Harga Paket
                                                        (Rp)</label>
                                                    <input type="number" name="monthly_price"
                                                        class="mt-1 block w-full rounded-md border-0 py-1.5 text-slate-900 ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-inset focus:ring-primary-600 sm:text-sm sm:leading-6"
                                                        value="150000" required>
                                                </div>
                                            </div>

                                            <div>
                                                <label class="block text-sm font-medium text-slate-900">Operator
                                                    (PJ)</label>
                                                <select name="operator_id"
                                                    class="mt-1 block w-full rounded-md border-0 py-1.5 text-slate-900 ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-primary-600 sm:text-sm sm:leading-6">
                                                    <option value="">-- Admin Langsung --</option>
                                                    @if(isset($operators)) @foreach($operators as $op) <option
                                                    value="{{ $op->id }}">{{ $op->name }}</option> @endforeach @endif
                                                </select>
                                            </div>

                                            <div>
                                                <label class="block text-sm font-medium text-slate-700">Catatan</label>
                                                <textarea name="notes" rows="2"
                                                    class="mt-1 block w-full rounded-md border-0 py-1.5 text-slate-900 ring-1 ring-inset ring-slate-300 placeholder:text-slate-400 focus:ring-2 focus:ring-inset focus:ring-primary-600 sm:text-sm sm:leading-6"></textarea>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Col 2: Teknis & Lokasi -->
                                    <div>
                                        <h4
                                            class="text-sm font-bold text-red-600 uppercase tracking-widest mb-4 border-b border-red-100 pb-2">
                                            Teknis (Mikrotik)</h4>

                                        <div class="grid grid-cols-2 gap-4 mb-4">
                                            <div>
                                                <label class="block text-sm font-medium text-slate-900">Username
                                                    PPPoE</label>
                                                <input type="text" name="pppoe_username"
                                                    class="mt-1 block w-full rounded-md border-0 py-1.5 text-slate-900 ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-inset focus:ring-primary-600 sm:text-sm sm:leading-6"
                                                    required>
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-slate-900">Password
                                                    PPPoE</label>
                                                <div class="relative mt-1">
                                                    <input type="password" name="pppoe_password" id="pppoe_password"
                                                        class="block w-full rounded-md border-0 py-1.5 pr-10 text-slate-900 ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-inset focus:ring-primary-600 sm:text-sm sm:leading-6"
                                                        required>
                                                    <button type="button" data-toggle-password="pppoe_password"
                                                        aria-label="Tampilkan password" title="Tampilkan password"
                                                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 focus:outline-none">
                                                        <i class="fas fa-eye sm:text-sm"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="mb-6">
                                            <label class="block text-sm font-medium text-slate-900">Server Profile</label>
                                            <select name="profile"
                                                class="mt-1 block w-full rounded-md border-0 py-1.5 text-slate-900 ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-primary-600 sm:text-sm sm:leading-6">
                                                @if(!empty($profiles))
                                                    @foreach($profiles as $p)
                                                        <option value="{{ $p['name'] }}">{{ $p['name'] }}</option>
                                                    @endforeach
                                                @else
                                                    <option value="default">Default (Router belum terhubung)</option>
                                                @endif
                                            </select>
                                            @if(empty($profiles))
                                                <p class="mt-1 text-[10px] text-amber-600">
                                                    Daftar profile belum tersedia karena router belum terhubung.
                                                    Data tetap bisa disimpan dengan profile "Default".
                                                </p>
                                            @endif
                                        </div>

                                        <h4
                                            class="text-sm font-bold text-green-600 uppercase tracking-widest mb-4 border-b border-green-100 pb-2">
                                            Lokasi</h4>
                                        <div id="mapAdd" class="h-48 w-full rounded-lg border border-slate-300 mb-4 z-10">
                                        </div>
                                        <div class="grid grid-cols-2 gap-4 mb-4">
                                            <input type="text" name="latitude" id="latAdd"
                                                class="block w-full rounded-md border-0 py-1.5 text-xs text-slate-500 bg-slate-50 ring-1 ring-inset ring-slate-200"
                                                placeholder="Latitude">
                                            <input type="text" name="longitude" id="lngAdd"
                                                class="block w-full rounded-md border-0 py-1.5 text-xs text-slate-500 bg-slate-50 ring-1 ring-inset ring-slate-200"
                                                placeholder="Longitude">
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-slate-900">Alamat Lengkap</label>
                                            <textarea name="address" rows="2"
                                                class="mt-1 block w-full rounded-md border-0 py-1.5 text-slate-900 ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-inset focus:ring-primary-600 sm:text-sm sm:leading-6"></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="bg-slate-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                                <button type="submit"
                                    class="inline-flex w-full justify-center rounded-md bg-primary-600 px-3 py-2 text-sm font-bold text-white shadow-sm hover:bg-primary-500 sm:ml-3 sm:w-auto">Simpan
                                    Data</button>
                                <button type="button" @click="showAddModal = false"
                                    class="mt-3 inline-flex w-full justify-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-slate-900 shadow-sm ring-1 ring-inset ring-slate-300 hover:bg-slate-50 sm:mt-0 sm:w-auto">Batal</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL EDIT (Tailwind + Alpine) -->
        <div x-show="showEditModal" class="relative z-500" aria-labelledby="modal-title" role="dialog" aria-modal="true"
            style="display: none;">
            <div x-show="showEditModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                class="fixed inset-0 bg-slate-900/75 backdrop-blur-sm transition-opacity"></div>
            <div class="fixed inset-0 z-10 w-screen overflow-y-auto">
                <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
                    <div x-show="showEditModal" x-transition:enter="ease-out duration-300"
                        x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                        x-transition:leave="ease-in duration-200"
                        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                        x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                        class="relative transform overflow-hidden rounded-2xl bg-white dark:bg-slate-800 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-4xl"
                        @click.away="showEditModal = false">

                        <form id="formEdit" method="POST">
                            @csrf @method('PUT')
                            <div class="bg-white dark:bg-slate-800 px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
                                <h3 class="text-xl font-bold leading-6 text-slate-900 dark:text-white mb-6">Edit Data
                                    Pelanggan</h3>
                                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                                    <!-- Col 1 -->
                                    <div>
                                        <h4
                                            class="text-sm font-bold text-amber-600 uppercase tracking-widest mb-4 border-b border-amber-100 pb-2">
                                            Data Utama</h4>
                                        <div class="space-y-4">
                                            <div>
                                                <label
                                                    class="block text-sm font-medium text-slate-900 dark:text-white">Nomor
                                                    Internet</label>
                                                <div class="mt-1 flex rounded-md shadow-sm">
                                                    <input type="text" name="internet_number" id="editInet"
                                                        class="block w-full rounded-l-md border-0 py-1.5 text-slate-900 dark:text-white dark:bg-slate-700 ring-1 ring-inset ring-slate-300 dark:ring-slate-600 sm:text-sm"
                                                        required>
                                                    <button type="button" onclick="generateRandomInetEdit()"
                                                        class="relative -ml-px inline-flex items-center gap-x-1.5 rounded-r-md px-3 py-2 text-sm font-semibold text-slate-600 dark:text-slate-300 ring-1 ring-inset ring-slate-300 dark:ring-slate-600 hover:bg-slate-50 dark:hover:bg-slate-700"><i
                                                            class="fas fa-random"></i></button>
                                                </div>
                                            </div>
                                            <div><label
                                                    class="block text-sm font-medium text-slate-900 dark:text-white">Nama
                                                    Pelanggan</label><input type="text" name="name" id="editName"
                                                    class="mt-1 block w-full rounded-md border-0 py-1.5 ring-1 ring-inset ring-slate-300 dark:ring-slate-600 text-slate-900 dark:text-white bg-white dark:bg-slate-700 sm:text-sm">
                                            </div>
                                            <div><label class="block text-sm font-medium text-slate-900 dark:text-white">No.
                                                    HP</label><input type="text" name="phone" id="editPhone"
                                                    class="mt-1 block w-full rounded-md border-0 py-1.5 ring-1 ring-inset ring-slate-300 dark:ring-slate-600 text-slate-900 dark:text-white bg-white dark:bg-slate-700 sm:text-sm">
                                            </div>
                                            <div><label
                                                    class="block text-sm font-medium text-slate-900 dark:text-white">Harga
                                                    Paket</label><input type="number" name="monthly_price" id="editPrice"
                                                    class="mt-1 block w-full rounded-md border-0 py-1.5 ring-1 ring-inset ring-slate-300 dark:ring-slate-600 text-slate-900 dark:text-white bg-white dark:bg-slate-700 sm:text-sm">
                                            </div>
                                            <div>
                                                <label
                                                    class="block text-sm font-medium text-slate-900 dark:text-white">Operator</label>
                                                <select name="operator_id" id="editOperator"
                                                    class="mt-1 block w-full rounded-md border-0 py-1.5 ring-1 ring-inset ring-slate-300 dark:ring-slate-600 text-slate-900 dark:text-white bg-white dark:bg-slate-700 sm:text-sm">
                                                    <option value="">-- Admin Langsung --</option>
                                                    @if(isset($operators)) @foreach($operators as $op) <option
                                                    value="{{ $op->id }}">{{ $op->name }}</option> @endforeach @endif
                                                </select>
                                            </div>
                                            <div><label
                                                    class="block text-sm font-medium text-slate-700 dark:text-slate-300">Catatan</label><textarea
                                                    name="notes" id="editNotes" rows="2"
                                                    class="mt-1 block w-full rounded-md border-0 py-1.5 ring-1 ring-inset ring-slate-300 dark:ring-slate-600 text-slate-900 dark:text-white bg-white dark:bg-slate-700 sm:text-sm"></textarea>
                                            </div>
                                        </div>
                                        <div class="mt-6 pt-4 border-t border-slate-100 dark:border-slate-700">
                                            <label class="block text-sm font-bold text-slate-900 dark:text-white">Paket
                                                Internet
                                                (Profile)</label>
                                            <select name="profile" id="editProfile"
                                                class="mt-2 block w-full rounded-md border-0 py-1.5 pl-3 pr-10 ring-1 ring-inset ring-slate-300 dark:ring-slate-600 text-slate-900 dark:text-white bg-white dark:bg-slate-700 focus:ring-2 focus:ring-primary-600 sm:text-sm sm:leading-6">
                                                @if(!empty($profiles))
                                                    @foreach($profiles as $p)
                                                        <option value="{{ $p['name'] }}">{{ $p['name'] }}</option>
                                                    @endforeach
                                                @else
                                                    <option value="default">Default (Router belum terhubung)</option>
                                                @endif
                                            </select>
                                            <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">Perubahan profile
                                                akan langsung
                                                diterapkan ke Router Mikrotik.</p>
                                        </div>
                                        <div class="mt-4 pt-4 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                                            <div>
                                                <label class="block text-sm font-bold text-slate-900 dark:text-white">Status Aktif</label>
                                                <p class="text-xs text-slate-500 dark:text-slate-400">Jika diaktifkan, koneksi PPPoE akan diaktifkan di Mikrotik.</p>
                                            </div>
                                            <div>
                                                <label class="relative inline-flex items-center cursor-pointer">
                                                    <input type="hidden" name="is_active" value="0">
                                                    <input type="checkbox" name="is_active" id="editIsActive" value="1" class="sr-only peer">
                                                    <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-primary-300 dark:peer-focus:ring-primary-800 rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-primary-600"></div>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Col 2 -->
                                    <div>
                                        <h4
                                            class="text-sm font-bold text-green-600 uppercase tracking-widest mb-4 border-b border-green-100 pb-2">
                                            Update Lokasi</h4>
                                        <div id="mapEdit"
                                            class="h-64 w-full rounded-lg border border-slate-300 mb-4 z-10 relative"></div>
                                        <div class="grid grid-cols-2 gap-4 mb-4">
                                            <input type="text" name="latitude" id="editLat"
                                                class="block w-full rounded-md border-0 py-1.5 text-xs bg-slate-50 dark:bg-slate-700 dark:text-white ring-1 ring-inset ring-slate-200 dark:ring-slate-600">
                                            <input type="text" name="longitude" id="editLng"
                                                class="block w-full rounded-md border-0 py-1.5 text-xs bg-slate-50 dark:bg-slate-700 dark:text-white ring-1 ring-inset ring-slate-200 dark:ring-slate-600">
                                        </div>
                                        <div><label class="block text-sm font-medium text-slate-900 dark:text-white">Alamat
                                                Lengkap</label><textarea name="address" id="editAddress" rows="3"
                                                class="mt-1 block w-full rounded-md border-0 py-1.5 ring-1 ring-inset ring-slate-300 dark:ring-slate-600 text-slate-900 dark:text-white bg-white dark:bg-slate-700 sm:text-sm"></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="bg-amber-50 dark:bg-slate-700/50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                                    <button type="submit"
                                        class="inline-flex w-full justify-center rounded-md bg-amber-600 px-3 py-2 text-sm font-bold text-white shadow-sm hover:bg-amber-500 sm:ml-3 sm:w-auto">Update
                                        Data</button>
                                <button type="button" @click="showEditModal = false"
                                    class="mt-3 inline-flex w-full justify-center rounded-md bg-white dark:bg-slate-700 px-3 py-2 text-sm font-semibold text-slate-900 dark:text-slate-200 shadow-sm ring-1 ring-inset ring-slate-300 dark:ring-slate-600 hover:bg-slate-50 dark:hover:bg-slate-600 sm:mt-0 sm:w-auto">
                                    {{ Auth::user()->role === 'superadmin' ? 'Tutup' : 'Batal' }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL IMPORT (Alpine) -->
        <div x-show="showImportModal" class="relative z-500" style="display:none;">
            <div class="fixed inset-0 bg-slate-900/75 backdrop-blur-sm"></div>
            <div class="fixed inset-0 z-10 overflow-y-auto">
                <div class="flex min-h-full items-center justify-center p-4">
                    <div class="relative transform overflow-hidden rounded-lg bg-white dark:bg-slate-800 text-left shadow-xl transition-all sm:w-full sm:max-w-lg"
                        @click.away="showImportModal = false">
                        <form action="{{ route('customers.import') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="bg-white dark:bg-slate-800 px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
                                <h3 class="text-lg font-semibold leading-6 text-slate-900 dark:text-white mb-2">Impor Data
                                    Excel</h3>
                                <p class="text-sm text-slate-500 dark:text-slate-400 mb-4">Pastikan format file sesuai
                                    template.</p>
                                <input type="file" name="file"
                                    class="block w-full text-sm text-slate-500 dark:text-slate-400 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-primary-50 dark:file:bg-primary-900/50 file:text-primary-700 dark:file:text-primary-300 hover:file:bg-primary-100 dark:hover:file:bg-primary-900"
                                    required accept=".xlsx, .xls, .csv">
                                <div class="mt-4"><a href="{{ route('customers.template') }}"
                                        class="text-sm text-primary-600 dark:text-primary-400 hover:underline">Download
                                        Template Excel</a></div>
                            </div>
                            <div class="bg-slate-50 dark:bg-slate-700/50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                                <button type="submit"
                                    class="inline-flex w-full justify-center rounded-md bg-primary-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-500 sm:ml-3 sm:w-auto">Upload</button>
                                <button type="button" @click="showImportModal = false"
                                    class="mt-3 inline-flex w-full justify-center rounded-md bg-white dark:bg-slate-700 px-3 py-2 text-sm font-semibold text-slate-900 dark:text-slate-200 shadow-sm ring-1 ring-inset ring-slate-300 dark:ring-slate-600 hover:bg-slate-50 dark:hover:bg-slate-600 sm:mt-0 sm:w-auto">Batal</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL SYNC (Alpine) -->
        <div x-show="showSyncModal" class="relative z-500" style="display:none;">
            <div class="fixed inset-0 bg-slate-900/75 backdrop-blur-sm"></div>
            <div class="fixed inset-0 z-10 overflow-y-auto">
                <div class="flex min-h-full items-center justify-center p-4">
                    <div class="relative transform overflow-hidden rounded-lg bg-white dark:bg-slate-800 text-left shadow-xl transition-all sm:w-full sm:max-w-lg"
                        @click.away="showSyncModal = false">
                        <div class="bg-white dark:bg-slate-800 px-4 pb-4 pt-5 sm:p-6">
                            <div
                                class="mx-auto flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-blue-100 dark:bg-blue-900/50 mb-4">
                                <i class="fas fa-sync text-blue-600 dark:text-blue-400 text-xl"></i>
                            </div>
                            <div class="text-center">
                                <h3 class="text-base font-semibold leading-6 text-slate-900 dark:text-white">Sinkronisasi
                                    Database</h3>
                                <p class="text-sm text-slate-500 dark:text-slate-400 mt-2">Proses ini akan mencocokkan data
                                    lokal dengan data di
                                    Router Mikrotik.</p>

                                <!-- Initial -->
                                <div id="syncInitial" class="mt-6">
                                    <button onclick="startSync()"
                                        class="inline-flex w-full justify-center rounded-md bg-primary-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-500">Mulai
                                        Sinkronisasi</button>
                                </div>

                                <!-- Progress -->
                                <div id="syncProgress" style="display:none;" class="mt-6 space-y-4">
                                    <div class="w-full bg-slate-200 dark:bg-slate-700 rounded-full h-2.5">
                                        <div id="progressBar" class="bg-primary-600 h-2.5 rounded-full" style="width: 0%">
                                        </div>
                                    </div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400 font-mono" id="syncStatusText">
                                        Waiting...</div>
                                    <ul id="syncLog"
                                        class="h-40 overflow-y-auto text-left text-xs bg-slate-50 dark:bg-slate-900 p-2 rounded border border-slate-200 dark:border-slate-700 space-y-1 text-slate-600 dark:text-slate-400">
                                    </ul>
                                </div>

                                <!-- Done -->
                                <div id="syncDone" style="display:none;" class="mt-6">
                                    <button onclick="location.reload()"
                                        class="inline-flex w-full justify-center rounded-md bg-green-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-green-500">Selesai
                                        & Refresh</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL DELETE ALL (Alpine) -->
        <div x-show="showDeleteAllModal" class="relative z-500" style="display:none;" x-cloak>
            <div class="fixed inset-0 bg-slate-900/75 backdrop-blur-sm"></div>
            <div class="fixed inset-0 z-10 overflow-y-auto">
                <div class="flex min-h-full items-center justify-center p-4">
                    <div class="relative transform overflow-hidden rounded-lg bg-white dark:bg-slate-800 text-left shadow-xl transition-all sm:w-full sm:max-w-lg"
                        @click.away="showDeleteAllModal = false">
                        <form action="{{ route('customers.destroyAll') }}" method="POST">
                            @csrf
                            <div class="bg-white dark:bg-slate-800 px-4 pb-4 pt-5 sm:p-6">
                                <div
                                    class="mx-auto flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-rose-100 dark:bg-rose-900/50 mb-4">
                                    <i class="fas fa-exclamation-triangle text-rose-600 dark:text-rose-400 text-xl"></i>
                                </div>
                                <div class="text-center">
                                    <h3 class="text-lg font-bold leading-6 text-slate-900 dark:text-white">Hapus Seluruh
                                        Pelanggan</h3>
                                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-2">
                                        Pilih metode penghapusan data pelanggan. Tindakan ini tidak dapat dibatalkan!
                                    </p>
                                </div>

                                <div class="mt-6 space-y-3">
                                    <!-- Option 1: DB Only -->
                                    <label
                                        :class="deleteMethod == '0' ? 'border-primary-500 ring-1 ring-primary-500 bg-primary-50/30 dark:bg-primary-900/10' : 'border-slate-200 dark:border-slate-600'"
                                        class="relative flex cursor-pointer rounded-lg border p-4 shadow-sm focus:outline-none hover:border-primary-500 transition-all bg-white dark:bg-slate-700">
                                        <input type="radio" name="delete_mikrotik" value="0" x-model="deleteMethod"
                                            class="sr-only">
                                        <span class="flex flex-1">
                                            <span class="flex flex-col">
                                                <span
                                                    class="block text-sm font-bold text-slate-900 dark:text-white">Database
                                                    Web Saja</span>
                                                <span
                                                    class="mt-1 flex items-center text-xs text-slate-500 dark:text-slate-400">
                                                    Hanya menghapus data dari panel ini. Data di Mikrotik tetap aman.
                                                </span>
                                            </span>
                                        </span>
                                        <div class="ml-4 flex items-center">
                                            <div :class="deleteMethod == '0' ? 'border-primary-500 bg-primary-500' : 'border-slate-300 dark:border-slate-500 bg-transparent'"
                                                class="h-4 w-4 rounded-full border flex items-center justify-center transition-all">
                                                <div x-show="deleteMethod == '0'" class="h-1.5 w-1.5 rounded-full bg-white">
                                                </div>
                                            </div>
                                            <i class="fas fa-database text-slate-400 ml-3"></i>
                                        </div>
                                    </label>

                                    <!-- Option 2: DB + Mikrotik -->
                                    <label
                                        :class="deleteMethod == '1' ? 'border-rose-500 ring-1 ring-rose-500 bg-rose-50/30 dark:bg-rose-900/10' : 'border-slate-200 dark:border-slate-600'"
                                        class="relative flex cursor-pointer rounded-lg border p-4 shadow-sm focus:outline-none hover:border-rose-500 transition-all bg-white dark:bg-slate-700">
                                        <input type="radio" name="delete_mikrotik" value="1" x-model="deleteMethod"
                                            class="sr-only">
                                        <span class="flex flex-1">
                                            <span class="flex flex-col">
                                                <span
                                                    class="block text-sm font-bold text-rose-600 dark:text-rose-400">Database
                                                    & Mikrotik</span>
                                                <span
                                                    class="mt-1 flex items-center text-xs text-slate-500 dark:text-slate-400">
                                                    Hapus data dari Database DAN hapus PPPoE Secret dari Router Mikrotik.
                                                </span>
                                            </span>
                                        </span>
                                        <div class="ml-4 flex items-center">
                                            <div :class="deleteMethod == '1' ? 'border-rose-500 bg-rose-500' : 'border-slate-300 dark:border-slate-500 bg-transparent'"
                                                class="h-4 w-4 rounded-full border flex items-center justify-center transition-all">
                                                <div x-show="deleteMethod == '1'" class="h-1.5 w-1.5 rounded-full bg-white">
                                                </div>
                                            </div>
                                            <i class="fas fa-network-wired text-rose-400 ml-3"></i>
                                        </div>
                                    </label>
                                </div>
                            </div>
                            <div class="bg-slate-50 dark:bg-slate-700/50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                                <button type="submit"
                                    onclick="return confirm('KONFIRMASI AKHIR: Anda yakin ingin menghapus SEMUA data?')"
                                    class="inline-flex w-full justify-center rounded-md bg-rose-600 px-3 py-2 text-sm font-bold text-white shadow-sm hover:bg-rose-500 sm:ml-3 sm:w-auto">
                                    Ya, Hapus Sekarang
                                </button>
                                <button type="button" @click="showDeleteAllModal = false"
                                    class="mt-3 inline-flex w-full justify-center rounded-md bg-white dark:bg-slate-700 px-3 py-2 text-sm font-semibold text-slate-900 dark:text-slate-200 shadow-sm ring-1 ring-inset ring-slate-300 dark:ring-slate-600 hover:bg-slate-50 dark:hover:bg-slate-600 sm:mt-0 sm:w-auto">
                                    Batal
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL RIWAYAT TOP UP (Alpine + DataTable) -->
        <div x-show="showTopupHistoryModal" class="relative z-500" style="display:none;">
            <div x-show="showTopupHistoryModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                class="fixed inset-0 bg-slate-900/75 backdrop-blur-sm transition-opacity"></div>
            <div class="fixed inset-0 z-10 w-screen overflow-y-auto">
                <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
                    <div x-show="showTopupHistoryModal" x-transition:enter="ease-out duration-300"
                        x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                        x-transition:leave="ease-in duration-200"
                        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                        x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                        class="relative transform overflow-hidden rounded-2xl bg-white dark:bg-slate-800 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-3xl"
                        @click.away="showTopupHistoryModal = false">

                        <div class="bg-white dark:bg-slate-800 px-4 pb-4 pt-5 sm:p-6">
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2">
                                    <i class="fas fa-history text-blue-500"></i>
                                    <span>Riwayat Top Up — <span id="topupHistoryCustomerName" class="text-primary-600"></span></span>
                                </h3>
                                <div class="text-right">
                                    <span class="text-xs text-slate-500 dark:text-slate-400">Saldo Saat Ini:</span>
                                    <span id="topupHistoryBalance" class="ml-1 text-sm font-bold text-green-600 dark:text-green-400"></span>
                                </div>
                            </div>

                            <div class="overflow-x-auto">
                                <table id="tableTopupHistory" class="w-full text-left border-collapse text-sm">
                                    <thead>
                                        <tr>
                                            <th class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider py-3 px-3 bg-slate-50 dark:bg-slate-700/50 rounded-l-lg">Tanggal</th>
                                            <th class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider py-3 px-3 bg-slate-50 dark:bg-slate-700/50">Nominal</th>
                                            <th class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider py-3 px-3 bg-slate-50 dark:bg-slate-700/50">Catatan</th>
                                            <th class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider py-3 px-3 bg-slate-50 dark:bg-slate-700/50 rounded-r-lg text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700"></tbody>
                                </table>
                            </div>
                        </div>

                        <div class="bg-slate-50 dark:bg-slate-700/50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                            <button type="button" @click="showTopupHistoryModal = false"
                                class="inline-flex w-full justify-center rounded-md bg-slate-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-slate-500 sm:w-auto">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Hidden Form for Enhanced Deletion -->
    <form id="enhancedDeleteForm" method="POST" style="display:none;">
        @csrf @method('DELETE')
        <input type="hidden" name="delete_mikrotik" id="deleteMikrotikFlag" value="0">
    </form>

@endsection

@push('styles')
    <link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.tailwindcss.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter {
            margin-bottom: 1rem;
            margin-top: 1rem;
            padding-left: 1rem;
            padding-right: 1rem;
        }

        .dataTables_wrapper .dataTables_info {
            padding-left: 1rem;
            padding-bottom: 1rem;
        }

        .dataTables_wrapper .dataTables_paginate {
            padding-right: 1rem;
            padding-bottom: 1rem;
        }
    </style>
@endpush

@push('scripts')
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/2.1.8/js/dataTables.js"></script>
    <script src="https://cdn.datatables.net/2.1.8/js/dataTables.tailwindcss.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <script>
        var mapAdd, markerAdd, mapEdit, markerEdit;
        var defaultLat = -6.200000, defaultLng = 106.816666;

        $(document).ready(function () {
            var dt = $('#tableCust').DataTable({ responsive: true });

            // Menambahkan tombol cetak semua di sebelah kotak search (bisa untuk versi dt-search atau dataTables_filter)
            $('.dt-search, .dataTables_filter').prepend(`
                <button type="button" onclick="choosePrintAllFormat()" class="mr-4 inline-flex items-center rounded-lg bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-200 dark:border-indigo-900/50 px-3 py-1.5 text-sm font-medium text-indigo-600 dark:text-indigo-400 shadow-sm hover:bg-indigo-100 dark:hover:bg-indigo-900/40 transition-all">
                    <i class="fas fa-print mr-2"></i> Cetak Semua Kartu
                </button>
            `);

            // Logic Open Modal Edit via jQuery -> Alpine
            $('#tableCust').on('click', '.btn-edit', function () {
                let id = $(this).data('id');
                let rawLat = $(this).data('lat');
                let rawLng = $(this).data('lng');
                let lat = rawLat ? rawLat : defaultLat;
                let lng = rawLng ? rawLng : defaultLng;

                $('#editInet').val($(this).data('internet'));
                $('#editName').val($(this).data('name'));
                $('#editPhone').val($(this).data('phone'));
                $('#editPrice').val($(this).data('price'));
                $('#editOperator').val($(this).data('operator'));

                // Pastikan profile pelanggan tetap tersedia di dropdown,
                // meskipun router sedang offline / profile tidak terdaftar.
                let currentProfile = $(this).data('profile');
                if (currentProfile) {
                    let exists = $('#editProfile option').filter(function () {
                        return this.value === String(currentProfile);
                    }).length > 0;

                    if (!exists) {
                        $('#editProfile').append(new Option(currentProfile, currentProfile));
                    }

                    $('#editProfile').val(currentProfile);
                }

                $('#editAddress').val($(this).data('address'));
                $('#editNotes').val($(this).data('notes'));
                $('#editLat').val(rawLat);
                $('#editLng').val(rawLng);
                $('#editIsActive').prop('checked', $(this).data('active') == 1);
                $('#formEdit').attr('action', '/customers/' + id);

                // Trigger Alpine Modal
                window.dispatchEvent(new CustomEvent('open-edit-modal'));

                // Init Map with delay for modal animation
                setTimeout(function () {
                    if (mapEdit) { mapEdit.remove(); mapEdit = null; }
                    mapEdit = L.map('mapEdit').setView([lat, lng], 13);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(mapEdit);
                    markerEdit = L.marker([lat, lng], { draggable: true }).addTo(mapEdit);
                    markerEdit.on('dragend', function (e) { var latlng = markerEdit.getLatLng(); $('#editLat').val(latlng.lat); $('#editLng').val(latlng.lng); });
                    mapEdit.on('click', function (e) { markerEdit.setLatLng(e.latlng); $('#editLat').val(e.latlng.lat); $('#editLng').val(e.latlng.lng); });
                    mapEdit.invalidateSize();
                }, 350);
            });

            // Watch Alpine Modal State Changes for Add Map
            // We use a small interval or Alpine's @click to init map, but cleaner is to listen to the button click that sets showAddModal = true
            $('[x-on\\:click="showAddModal = true"], button:contains("Tambah Baru")').click(function () {
                setTimeout(function () {
                    if (!mapAdd) {
                        mapAdd = L.map('mapAdd').setView([defaultLat, defaultLng], 13);
                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(mapAdd);
                        markerAdd = L.marker([defaultLat, defaultLng], { draggable: true }).addTo(mapAdd);
                        markerAdd.on('dragend', function (e) { var latlng = markerAdd.getLatLng(); $('#latAdd').val(latlng.lat); $('#lngAdd').val(latlng.lng); });
                        mapAdd.on('click', function (e) { markerAdd.setLatLng(e.latlng); $('#latAdd').val(e.latlng.lat); $('#lngAdd').val(e.latlng.lng); });
                    }
                    mapAdd.invalidateSize();
                }, 350);
            });

            // Map Edit Lat/Lng Sync
            $('#editLat, #editLng').on('change', function () {
                let inputLat = $('#editLat').val(), inputLng = $('#editLng').val();
                if (inputLat && inputLng && mapEdit && markerEdit) {
                    let newLatLng = new L.LatLng(inputLat, inputLng);
                    markerEdit.setLatLng(newLatLng);
                    mapEdit.panTo(newLatLng);
                }
            });
        });

        function generateRandomInet() { document.getElementById('addInetNum').value = Math.floor(10000000 + Math.random() * 90000000); }
        function generateRandomInetEdit() { document.getElementById('editInet').value = Math.floor(10000000 + Math.random() * 90000000); }
        function startSync() {
            let adminId = $('select[name="admin_id"]').val() || '';
            $('#syncInitial').hide(); $('#syncProgress').show();
            $.ajax({
                url: "{{ route('sync.list') }}", type: "GET",
                data: { admin_id: adminId },
                success: function (res) {
                    if (res.status === 'success') processQueue(res.data, res.total, 0, adminId);
                    else { alert(res.message); location.reload(); }
                },
                error: function () { alert("Koneksi Error"); }
            });
        }
        function processQueue(secrets, total, index, adminId) {
            if (index >= total) { $('#progressBar').css('width', '100%'); $('#syncProgress').hide(); $('#syncDone').show(); return; }
            let item = secrets[index];
            let percent = Math.round(((index + 1) / total) * 100);
            $('#progressBar').css('width', percent + '%');
            $('#syncStatusText').text("Memproses: " + item.name);
            $.ajax({
                url: "{{ route('sync.process') }}", type: "POST",
                data: { 
                    _token: $('meta[name="csrf-token"]').attr('content'), 
                    secret: item,
                    admin_id: adminId
                },
                success: function (res) {
                    let badge = res.status === 'created' 
                        ? '<span class="inline-flex items-center rounded-md bg-emerald-50 dark:bg-emerald-950/30 px-2 py-0.5 text-xs font-bold text-emerald-700 dark:text-emerald-400 ring-1 ring-inset ring-emerald-600/20 mr-1.5">[DATA BARU]</span>' 
                        : '<span class="inline-flex items-center rounded-md bg-blue-50 dark:bg-blue-950/30 px-2 py-0.5 text-xs font-bold text-blue-700 dark:text-blue-400 ring-1 ring-inset ring-blue-600/20 mr-1.5">[DATA LAMA]</span>';
                    $(`#syncLog`).prepend(`<li class="flex items-center py-1">` + badge + `<span class="text-slate-700 dark:text-slate-300">` + res.name + `</span></li>`);
                    processQueue(secrets, total, index + 1, adminId);
                },
                error: function (xhr) {
                    let res = xhr.responseJSON;
                    let errorMsg = (res && res.message) ? res.message : "Error " + xhr.status;
                    if (res && res.stop) {
                        $(`#syncLog`).prepend(`<li class="text-rose-600 font-bold">[STOP] ` + errorMsg + `</li>`);
                        $(`#syncStatusText`).text(`Sinkronisasi Terhenti: ` + errorMsg).addClass(`text-rose-600`);
                        $(`#syncDone`).show();
                        return;
                    }
                    // Log the failure to the user clearly
                    let badge = '<span class="inline-flex items-center rounded-md bg-rose-50 dark:bg-rose-950/30 px-2 py-0.5 text-xs font-bold text-rose-700 dark:text-rose-400 ring-1 ring-inset ring-rose-600/20 mr-1.5">[GAGAL]</span>';
                    $(`#syncLog`).prepend(`<li class="flex items-center py-1">` + badge + `<span class="text-rose-600 font-semibold mr-1.5">` + item.name + `</span><span class="text-xs text-slate-500">(` + errorMsg + `)</span></li>`);
                    processQueue(secrets, total, index + 1, adminId);
                }
            });
        }

        // Enhanced Delete with SweetAlert2
        function confirmDelete(id, name) {
            Swal.fire({
                title: 'Hapus Pelanggan?',
                text: "Anda akan menghapus " + name + ". Pilih metode penghapusan:",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#4f46e5', // Primary
                cancelButtonColor: '#f43f5e', // Rose
                confirmButtonText: '<i class="fas fa-database mr-2"></i> Database Saja',
                cancelButtonText: '<i class="fas fa-network-wired mr-2"></i> DB + Mikrotik',
                showDenyButton: true,
                denyButtonText: 'Batal',
                reverseButtons: false
            }).then((result) => {
                if (result.isConfirmed) {
                    // Database Only
                    submitDelete(id, '0');
                } else if (result.dismiss === Swal.DismissReason.cancel) {
                    // DB + Mikrotik
                    Swal.fire({
                        title: 'Konfirmasi Akhir',
                        text: "Secret PPPoE di Mikrotik juga akan dihapus. Lanjutkan?",
                        icon: 'error',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, Hapus Keduanya',
                        cancelButtonText: 'Batal',
                        confirmButtonColor: '#f43f5e'
                    }).then((final) => {
                        if (final.isConfirmed) submitDelete(id, '1');
                    });
                }
            });
        }

        function submitDelete(id, mikrotikFlag) {
            let form = $('#enhancedDeleteForm');
            form.attr('action', '/customers/' + id);
            $('#deleteMikrotikFlag').val(mikrotikFlag);
            form.submit();
        }

        // === TOP UP SALDO SWEETALERT ===
        function openTopUpSwal(customerId, customerName, currentBalance) {
            Swal.fire({
                title: '<i class="fas fa-wallet text-green-500 mr-2"></i> Top Up Saldo',
                html: `
                    <div class="text-left mb-4 p-3 bg-gray-50 rounded-lg border border-gray-200 text-sm">
                        <div class="flex justify-between mb-1"><span class="text-gray-500">Pelanggan:</span> <span class="font-semibold">${customerName}</span></div>
                        <div class="flex justify-between"><span class="text-gray-500">Saldo Saat Ini:</span> <span class="font-bold ${currentBalance > 0 ? 'text-green-600' : 'text-gray-600'}">Rp ${Number(currentBalance).toLocaleString('id-ID')}</span></div>
                    </div>
                    <div class="text-left mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nominal Top Up (Rp)</label>
                        <input type="number" id="swal_topup_amount" class="swal2-input !m-0 w-full" placeholder="0" min="1" style="height: 40px; font-size: 1rem;">
                    </div>
                    <div class="text-left mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Catatan (opsional)</label>
                        <input type="text" id="swal_topup_notes" class="swal2-input !m-0 w-full" placeholder="Keterangan top up..." style="height: 36px; font-size: 0.875rem;">
                    </div>
                    <button type="button" onclick="showTopupHistory(${customerId})" class="w-full text-left text-sm text-blue-600 hover:text-blue-800 font-medium py-2 flex items-center gap-2">
                        <i class="fas fa-history"></i> Lihat Riwayat Top Up
                    </button>
                `,
                showCancelButton: true,
                confirmButtonText: '<i class="fas fa-plus-circle mr-1"></i> Top Up',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#16a34a',
                cancelButtonColor: '#64748b',
                width: '480px',
                preConfirm: () => {
                    const amount = document.getElementById('swal_topup_amount').value;
                    if (!amount || amount <= 0) {
                        Swal.showValidationMessage('Nominal top up harus lebih dari 0');
                        return false;
                    }
                    const notes = document.getElementById('swal_topup_notes').value;
                    return { amount: parseFloat(amount), notes: notes };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    processTopUp(customerId, result.value.amount, result.value.notes);
                }
            });
        }

        function processTopUp(customerId, amount, notes) {
            Swal.fire({ title: 'Memproses...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });

            $.ajax({
                url: '{{ route("billing.topup") }}',
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                data: JSON.stringify({ customer_id: customerId, amount: amount, notes: notes }),
                contentType: 'application/json',
                success: function(res) {
                    if (res.status) {
                        Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message }).then(() => { location.reload(); });
                    } else {
                        Swal.fire('Gagal', res.message, 'error');
                    }
                },
                error: function(err) {
                    let msg = 'Terjadi kesalahan';
                    if (err.responseJSON && err.responseJSON.message) msg = err.responseJSON.message;
                    Swal.fire('Gagal', msg, 'error');
                }
            });
        }

        function showTopupHistory(customerId) {
            Swal.fire({ title: 'Memuat riwayat...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });

            $.ajax({
                url: `/customers/${customerId}/topup-history`,
                method: 'GET',
                success: function(data) {
                    Swal.close();

                    // Set header info
                    $('#topupHistoryCustomerName').text(data.customer_name);
                    $('#topupHistoryBalance').text(data.balance_formatted);

                    // Destroy existing DataTable if any
                    if ($.fn.DataTable.isDataTable('#tableTopupHistory')) {
                        $('#tableTopupHistory').DataTable().destroy();
                        $('#tableTopupHistory tbody').empty();
                    }

                    // Populate rows
                    let rows = '';
                    data.topups.forEach(function(t) {
                        rows += `<tr class="hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                            <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300">
                                <i class="far fa-calendar-alt mr-1 text-slate-400"></i>${t.date}
                            </td>
                            <td class="px-3 py-2.5">
                                <span class="font-bold text-green-600 dark:text-green-400">+${t.amount_formatted}</span>
                            </td>
                            <td class="px-3 py-2.5 text-slate-500 dark:text-slate-400 text-xs">${t.notes || '<span class="italic text-slate-400">—</span>'}</td>
                            <td class="px-3 py-2.5 text-right">
                                <div class="flex justify-end gap-1">
                                    <button onclick="editTopup(${t.id}, ${t.amount}, '${(t.notes || '').replace(/'/g, "\\'")}')"
                                        class="p-1.5 text-amber-500 hover:text-amber-600 hover:bg-amber-50 dark:hover:bg-amber-900/20 rounded-md transition-colors" title="Edit">
                                        <i class="fas fa-pencil-alt text-xs"></i>
                                    </button>
                                    <button onclick="deleteTopup(${t.id}, ${customerId})"
                                        class="p-1.5 text-red-500 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-md transition-colors" title="Hapus">
                                        <i class="fas fa-trash-alt text-xs"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>`;
                    });
                    $('#tableTopupHistory tbody').html(rows);

                    // Init DataTable
                    $('#tableTopupHistory').DataTable({
                        responsive: true,
                        order: [[0, 'desc']],
                        language: {
                            emptyTable: 'Belum ada riwayat top up',
                            info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                            search: 'Cari:',
                            lengthMenu: 'Tampilkan _MENU_ data',
                            paginate: { previous: '‹', next: '›' }
                        },
                        pageLength: 10,
                    });

                    // Store customerId for refresh
                    window._topupHistoryCustomerId = customerId;

                    // Open the modal
                    window.dispatchEvent(new CustomEvent('open-topup-history'));
                },
                error: function() {
                    Swal.fire('Error', 'Gagal memuat riwayat top up', 'error');
                }
            });
        }

        function editTopup(topupId, currentAmount, currentNotes) {
            Swal.fire({
                title: '<i class="fas fa-pencil-alt text-amber-500 mr-2"></i> Edit Top Up',
                html: `
                    <div class="text-left mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nominal (Rp)</label>
                        <input type="number" id="swal_edit_topup_amount" class="swal2-input !m-0 w-full" value="${currentAmount}" min="1" style="height: 40px; font-size: 1rem;">
                    </div>
                    <div class="text-left">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Catatan</label>
                        <input type="text" id="swal_edit_topup_notes" class="swal2-input !m-0 w-full" value="${currentNotes}" style="height: 36px; font-size: 0.875rem;">
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: '<i class="fas fa-save mr-1"></i> Simpan',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#f59e0b',
                cancelButtonColor: '#64748b',
                width: '420px',
                preConfirm: () => {
                    const amount = document.getElementById('swal_edit_topup_amount').value;
                    if (!amount || amount <= 0) {
                        Swal.showValidationMessage('Nominal harus lebih dari 0');
                        return false;
                    }
                    return { amount: parseFloat(amount), notes: document.getElementById('swal_edit_topup_notes').value };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({ title: 'Menyimpan...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });

                    $.ajax({
                        url: `/customers/topup/${topupId}`,
                        method: 'PUT',
                        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                        data: JSON.stringify({ amount: result.value.amount, notes: result.value.notes }),
                        contentType: 'application/json',
                        success: function(res) {
                            if (res.status) {
                                Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message, timer: 1500, showConfirmButton: false });
                                // Refresh the DataTable
                                setTimeout(() => { showTopupHistory(window._topupHistoryCustomerId); }, 1600);
                            } else {
                                Swal.fire('Gagal', res.message, 'error');
                            }
                        },
                        error: function(err) {
                            Swal.fire('Gagal', err.responseJSON?.message || 'Terjadi kesalahan', 'error');
                        }
                    });
                }
            });
        }

        function deleteTopup(topupId, customerId) {
            Swal.fire({
                title: 'Hapus Top Up?',
                text: 'Saldo pelanggan akan dikurangi sesuai nominal top up ini.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({ title: 'Menghapus...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });

                    $.ajax({
                        url: `/customers/topup/${topupId}`,
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                        success: function(res) {
                            if (res.status) {
                                Swal.fire({ icon: 'success', title: 'Dihapus!', text: res.message, timer: 1500, showConfirmButton: false });
                                setTimeout(() => { showTopupHistory(customerId); }, 1600);
                            } else {
                                Swal.fire('Gagal', res.message, 'error');
                            }
                        },
                        error: function(err) {
                            Swal.fire('Gagal', err.responseJSON?.message || 'Terjadi kesalahan', 'error');
                        }
                    });
                }
            });
        }

        function choosePrintFormat(id) {
            Swal.fire({
                title: 'Pilih Format Cetak',
                text: 'Kartu Informasi Router',
                icon: 'question',
                showDenyButton: true,
                showCancelButton: true,
                confirmButtonText: '<i class="fas fa-file-pdf mr-1"></i> Cetak PDF',
                denyButtonText: '<i class="fas fa-image mr-1"></i> Cetak JPG',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#352f99',
                denyButtonColor: '#10b981',
            }).then((result) => {
                if (result.isConfirmed) {
                    window.open(`/customers/${id}/print-card?type=pdf`, '_blank');
                } else if (result.isDenied) {
                    window.open(`/customers/${id}/print-card?type=jpg`, '_blank');
                }
            })
        }

        function choosePrintAllFormat() {
            Swal.fire({
                title: 'Cetak Semua Kartu',
                text: 'Pilih format keluaran untuk mencetak seluruh pelanggan.',
                icon: 'question',
                showDenyButton: true,
                showCancelButton: true,
                confirmButtonText: '<i class="fas fa-file-pdf mr-1"></i> PDF (Folio)',
                denyButtonText: '<i class="fas fa-file-archive mr-1"></i> JPG (.zip)',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#352f99',
                denyButtonColor: '#10b981',
            }).then((result) => {
                let adminId = $('select[name="admin_id"]').val() || '';
                let queryStr = adminId ? `?admin_id=${adminId}&` : '?';
                
                if (result.isConfirmed) {
                    window.open(`/customers/print-all-card${queryStr}type=pdf`, '_blank');
                } else if (result.isDenied) {
                    window.open(`/customers/print-all-card${queryStr}type=jpg`, '_blank');
                }
            })
        }
    </script>
@endpush