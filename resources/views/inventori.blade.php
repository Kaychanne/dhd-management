<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DHD Interior - Dashboard Inventori & Stok</title>
    @vite(['resources/css/inventori.css'])
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>

{{-- SIDEBAR --}}
<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="brand-logo">DHD</div>
        <div class="brand-text">
            <strong>Interior</strong>
            <span>Management System</span>
        </div>
    </div>

    <nav class="sidebar-menu">
        <div class="menu-group">
            <a href="{{ route('inventori.index') }}"
               class="menu-item menu-toggle active">
                <i data-lucide="package"></i>
                <span>Inventori & Stok</span>
                <i data-lucide="chevron-up" class="arrow"></i>
            </a>

            <div class="submenu open">
                <a href="{{ route('masterharga.index') }}"
                   class="{{ request()->routeIs('masterharga.*') ? 'active' : '' }}">
                    Master Harga
                </a>
                <a href="{{ route('supplier.index') }}"
                   class="{{ request()->routeIs('supplier.*') ? 'active' : '' }}">
                    Supplier
                </a>
                <a href="{{ route('pembelianstok.index') }}"
                   class="{{ request()->routeIs('pembelianstok.*') ? 'active' : '' }}">
                    Pembelian & Stok
                </a>
                <a href="{{ route('stokgudang.index') }}"
                   class="{{ request()->routeIs('stokgudang.*') ? 'active' : '' }}">
                    Stok Gudang
                </a>
            </div>
        </div>

        <a href="{{ Route::has('laporan.index') ? route('laporan.index') : '#' }}" class="menu-item">
            <i data-lucide="file-text"></i>
            <span>Laporan</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="orange-line"></div>
        <p>DHD Interior<br>Management System</p>

        <div class="footer-actions">
            <button type="button" class="theme-button" onclick="changeTheme()">
                <i data-lucide="palette"></i>
                <span>Change Theme</span>
            </button>

            <form method="POST" action="{{ Route::has('logout') ? route('logout') : '#' }}" class="logout-form">
                @csrf
                <button type="submit" class="logout-button">
                    <i data-lucide="log-out"></i>
                    <span>Logout</span>
                </button>
            </form>
        </div>
    </div>
</aside>

{{-- MAIN CONTENT --}}
<main class="main-content">

    {{-- TOPBAR --}}
    <header class="topbar">
        <div class="search-box">
            <i data-lucide="search"></i>
            <input type="text" id="globalSearch" placeholder="Cari proyek, barang keluar, atau keterangan..." oninput="filterOutgoing()">
        </div>

        <div class="topbar-right">
            <div class="date-info">
                <i data-lucide="calendar-days"></i>
                <div>
                    <strong id="currentDate"></strong>
                    <span id="currentTime"></span>
                </div>
            </div>

            <button type="button" class="notification-button">
                <i data-lucide="bell"></i>
                <span class="notification-dot"></span>
            </button>

            <div class="admin-profile">
                <div class="admin-avatar">{{ strtoupper(substr(auth()->user()->name ?? 'ST', 0, 2)) }}</div>
                <span>{{ auth()->user()->name ?? 'Steven' }}</span>
                <i data-lucide="chevron-down"></i>
            </div>
        </div>
    </header>

    {{-- CONTENT --}}
    <section class="content">
        <div class="inventory-page">

            {{-- HEADER --}}
            <div class="inventory-header">
                <div class="inventory-title">
                    <h1>
                        <i data-lucide="layout-dashboard"></i> Dashboard Inventori & Stok
                    </h1>
                    <p>Ringkasan kondisi gudang dan riwayat pemakaian barang keluar untuk proyek.</p>
                </div>

                <div class="action-buttons" style="display:flex; gap:10px; flex-wrap:wrap;">
                    <a href="{{ route('pembelianstok.create') }}" class="btn btn-outline">
                        <i data-lucide="shopping-cart"></i> Catat Pembelian
                    </a>
                    <a href="{{ route('stokgudang.index') }}" class="btn btn-primary">
                        <i data-lucide="warehouse"></i> Kelola Stok Gudang
                    </a>
                </div>
            </div>

            {{-- STATISTIC CARDS --}}
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon purple"><i data-lucide="layers"></i></div>
                    <div class="stat-details">
                        <span class="stat-label">Total Jenis Material</span>
                        <h3 class="stat-value">{{ number_format($totalMaterials ?? 0, 0, ',', '.') }}</h3>
                        <span class="stat-subtext">Terdaftar di gudang</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon blue"><i data-lucide="archive"></i></div>
                    <div class="stat-details">
                        <span class="stat-label">Total Stok Tersedia</span>
                        <h3 class="stat-value">{{ number_format($totalStok ?? 0, 2, ',', '.') }}</h3>
                        <span class="stat-subtext">Akumulasi seluruh unit</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon green"><i data-lucide="wallet"></i></div>
                    <div class="stat-details">
                        <span class="stat-label">Estimasi Nilai Persediaan</span>
                        <h3 class="stat-value">Rp {{ number_format($nilaiPersediaan ?? 0, 0, ',', '.') }}</h3>
                        <span class="stat-subtext">Berdasarkan harga acuan</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon danger"><i data-lucide="alert-triangle"></i></div>
                    <div class="stat-details">
                        <span class="stat-label">Stok Menipis / Habis</span>
                        <h3 class="stat-value">{{ number_format(($stokMenipisCount ?? 0) + ($stokHabisCount ?? 0), 0, ',', '.') }}</h3>
                        <span class="stat-subtext danger">{{ $stokHabisCount ?? 0 }} habis, {{ $stokMenipisCount ?? 0 }} menipis</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon teal"><i data-lucide="arrow-down-left"></i></div>
                    <div class="stat-details">
                        <span class="stat-label">Barang Masuk (Bln Ini)</span>
                        <h3 class="stat-value">{{ number_format($barangMasukCount ?? 0, 2, ',', '.') }}</h3>
                        <span class="stat-subtext">Unit masuk bulan ini</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon warning"><i data-lucide="arrow-up-right"></i></div>
                    <div class="stat-details">
                        <span class="stat-label">Barang Keluar (Bln Ini)</span>
                        <h3 class="stat-value">{{ number_format($barangKeluarCount ?? 0, 2, ',', '.') }}</h3>
                        <span class="stat-subtext">Unit terpakai bulan ini</span>
                    </div>
                </div>
            </div>

            {{-- TABEL RIWAYAT BARANG KELUAR (PEMAKAIAN PROYEK) --}}
            <div class="table-card" style="margin-bottom: 24px;">
                <div class="table-header-action">
                    <div class="table-title">
                        <i data-lucide="clipboard-list"></i>
                        <div>
                            <h2 style="margin:0;">Riwayat Barang Keluar & Pemakaian Proyek</h2>
                            <small style="color:#64748b;">Catatan barang keluar dari Stok Gudang beserta proyek / tujuan pemakaiannya.</small>
                        </div>
                    </div>

                    <form method="GET" action="{{ route('inventori.index') }}" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                        <input type="month"
                               name="periode"
                               value="{{ request('periode') }}"
                               onchange="this.form.submit()"
                               style="padding:8px 10px; border:1px solid #cbd5e1; border-radius:8px;">
                        @if(request('periode'))
                            <a href="{{ route('inventori.index') }}" class="btn btn-outline">Semua Bulan</a>
                        @endif
                    </form>
                </div>

                <div class="table-toolbar">
                    <div class="search-input" style="max-width: 360px; width:100%;">
                        <i data-lucide="search"></i>
                        <input type="text"
                               id="outgoingSearch"
                               placeholder="Cari nama proyek, kode, atau material..."
                               oninput="filterOutgoing()">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="data-table" id="outgoingTable">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tanggal Keluar</th>
                                <th>No. Referensi</th>
                                <th>Kode</th>
                                <th>Nama Material</th>
                                <th>Kelompok Gudang</th>
                                <th>Jumlah Keluar</th>
                                <th>Proyek / Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($outgoingTransactions ?? [] as $index => $out)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ \Carbon\Carbon::parse($out->transaction_date)->translatedFormat('d M Y') }}</td>
                                    <td><strong>{{ $out->reference_number }}</strong></td>
                                    <td>{{ $out->material_code }}</td>
                                    <td>{{ $out->material_name }}</td>
                                    <td>{{ $out->warehouse_name ?? '-' }}</td>
                                    <td>
                                        <span class="badge badge-warning">
                                            -{{ number_format((float) $out->quantity, 2, ',', '.') }} {{ $out->material_unit }}
                                        </span>
                                    </td>
                                    <td>{{ $out->notes ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" style="text-align:center; padding:24px; color:#64748b;">
                                        Belum ada riwayat barang keluar{{ request('periode') ? ' pada periode ini' : '' }}.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- TABEL PERINGATAN STOK MENIPIS / HABIS --}}
            <div class="table-card">
                <div class="table-header-action">
                    <div class="table-title">
                        <i data-lucide="alert-circle"></i>
                        <div>
                            <h2 style="margin:0;">Material Perlu Restock (Menipis / Habis)</h2>
                            <small style="color:#64748b;">Daftar barang yang stok tersedianya sudah menyentuh atau di bawah minimum stok.</small>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama Material</th>
                                <th>Kategori</th>
                                <th>Stok Tersedia</th>
                                <th>Min. Stok</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($criticalMaterials ?? [] as $item)
                                <tr>
                                    <td>{{ $item->code }}</td>
                                    <td>{{ $item->name }}</td>
                                    <td>{{ $item->category_name ?? '-' }}</td>
                                    <td><strong>{{ number_format((float) $item->actual_stock, 2, ',', '.') }} {{ $item->unit }}</strong></td>
                                    <td>{{ number_format((float) $item->minimum_stock, 2, ',', '.') }} {{ $item->unit }}</td>
                                    <td>
                                        @if((float) $item->actual_stock <= 0)
                                            <span class="badge badge-danger">Habis</span>
                                        @else
                                            <span class="badge badge-warning">Menipis</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" style="text-align:center; padding:20px; color:#64748b;">
                                        Semua stok material dalam kondisi aman.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </section>
</main>

<script>
    lucide.createIcons();

    function filterOutgoing() {
        const q1 = (document.getElementById('outgoingSearch')?.value || '').toLowerCase().trim();
        const q2 = (document.getElementById('globalSearch')?.value || '').toLowerCase().trim();
        const filterText = q1 || q2;

        document.querySelectorAll('#outgoingTable tbody tr').forEach(row => {
            if (row.cells.length === 1) return;
            row.style.display = row.textContent.toLowerCase().includes(filterText) ? '' : 'none';
        });
    }

    function changeTheme() {
        document.body.classList.toggle('pink-theme');
        localStorage.setItem('dhd-theme', document.body.classList.contains('pink-theme') ? 'pink' : 'default');
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (localStorage.getItem('dhd-theme') === 'pink') {
            document.body.classList.add('pink-theme');
        }
        updateDateTime();
        setInterval(updateDateTime, 1000);
    });

    function updateDateTime() {
        const now = new Date();
        const dateEl = document.getElementById('currentDate');
        const timeEl = document.getElementById('currentTime');
        if (dateEl) {
            dateEl.textContent = now.toLocaleDateString('id-ID', {
                weekday: 'long', day: '2-digit', month: 'long', year: 'numeric'
            });
        }
        if (timeEl) {
            timeEl.textContent = now.toLocaleTimeString('id-ID', {
                hour: '2-digit', minute: '2-digit'
            }) + ' WIB';
        }
    }
</script>
</body>
</html>