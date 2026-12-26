
@extends('layouts.app')

@section('title', 'Manajemen Pengguna')
@section('heading', 'Manajemen Pengguna')

@push('styles')
<style>
    .user-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        margin-bottom: 20px;
        flex-wrap: wrap;
    }

    .user-toolbar p {
        margin: 0;
        color: #777;
    }

    .user-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 20px;
    }

    .user-stat {
        background: #fff;
        border: 1px solid #eee;
        border-radius: 14px;
        padding: 20px;
    }

    .user-stat span {
        display: block;
        color: #777;
        font-size: 13px;
        margin-bottom: 8px;
    }

    .user-stat strong {
        font-size: 26px;
    }

    .user-form {
        margin-bottom: 20px;
    }

    .user-form h3 {
        margin: 0 0 18px;
    }

    .user-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 18px;
    }

    .user-form-grid label {
        display: flex;
        flex-direction: column;
        gap: 7px;
        font-size: 13px;
        font-weight: 600;
    }

    .user-form-grid input,
    .user-form-grid select,
    .filter-row input,
    .filter-row select {
        width: 100%;
        min-width: 0;
        padding: 11px 13px;
        border: 1px solid #e5e7eb;
        border-radius: 9px;
        background: #fff;
        font: inherit;
        font-size: 14px;
        outline: none;
    }

    .user-form-grid input:focus,
    .user-form-grid select:focus,
    .filter-row input:focus,
    .filter-row select:focus {
        border-color: #8b78e6;
        box-shadow: 0 0 0 3px rgba(139, 120, 230, .12);
    }

    .user-filter {
        margin-bottom: 18px;
    }

    .user-actions {
        display: flex;
        gap: 7px;
        flex-wrap: wrap;
    }

    .user-edit-row td {
        background: #faf9ff;
        padding: 20px;
    }

    .user-edit-row h4 {
        margin: 0 0 16px;
    }

    .user-edit-form {
        max-width: 850px;
    }

    .user-edit-form .user-form-grid {
        margin-bottom: 16px;
    }

    .user-date {
        white-space: nowrap;
        font-size: 13px;
    }

    .hidden {
        display: none !important;
    }

    @media (max-width: 700px) {
        .user-stats {
            grid-template-columns: 1fr;
        }

        .user-form-grid {
            grid-template-columns: 1fr;
        }

        .user-toolbar {
            align-items: flex-start;
        }
    }
</style>
@endpush

@section('content')

<div class="user-toolbar">
    <p>Kelola akun admin, manager, dan kasir TransiStock.</p>

    <button type="button" class="button button-primary"
        onclick="document.getElementById('formTambah').classList.toggle('hidden')">
        + Tambah Pengguna
    </button>
</div>

<div class="user-stats">
    <div class="user-stat">
        <span>Total Pengguna</span>
        <strong>{{ $totalPengguna }}</strong>
    </div>

    <div class="user-stat">
        <span>Pengguna Aktif</span>
        <strong>{{ $penggunaAktif }}</strong>
    </div>

    <div class="user-stat">
        <span>Pengguna Nonaktif</span>
        <strong>{{ $penggunaNonaktif }}</strong>
    </div>
</div>

<section id="formTambah" class="panel user-form hidden">
    <h3>Tambah Pengguna Baru</h3>

    <form method="POST" action="{{ route('manager.users.store') }}">
        @csrf

        <div class="user-form-grid">
            <label>
                Nama Lengkap
                <input type="text" name="nama"
                    value="{{ old('nama') }}" placeholder="Masukkan nama lengkap" required>
            </label>

            <label>
                Email
                <input type="email" name="email"
                    value="{{ old('email') }}" placeholder="nama@email.com" required>
            </label>

            <label>
                Password
                <input type="password" name="password"
                    placeholder="Minimal 8 karakter" required minlength="8">
            </label>

            <label>
                Konfirmasi Password
                <input type="password" name="password_confirmation"
                    placeholder="Ulangi password" required minlength="8">
            </label>

            <label>
                Role Pengguna
                <select name="role" required>
                    <option value="">Pilih Role</option>
                    <option value="admin">Admin</option>
                    <option value="manager">Manager</option>
                    <option value="kasir">Kasir</option>
                </select>
            </label>
        </div>

        <button class="button button-primary" type="submit">
            Simpan Pengguna
        </button>

        <button class="button button-light" type="button"
            onclick="document.getElementById('formTambah').classList.add('hidden')">
            Batal
        </button>
    </form>
</section>

<section class="panel">

    <form method="GET" action="{{ route('manager.users') }}"
        class="filter-row user-filter">

        <input type="text" name="q" value="{{ request('q') }}"
            placeholder="Cari nama atau email...">

        <select name="role">
            <option value="">Semua Role</option>
            <option value="admin" @selected(request('role') === 'admin')>Admin</option>
            <option value="manager" @selected(request('role') === 'manager')>Manager</option>
            <option value="kasir" @selected(request('role') === 'kasir')>Kasir</option>
        </select>

        <button class="button button-primary" type="submit">Cari</button>

        <a class="button button-light" href="{{ route('manager.users') }}">
            Reset
        </a>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Tanggal Dibuat</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($rows as $user)
                    <tr>
                        <td><strong>{{ $user->nama }}</strong></td>
                        <td>{{ $user->email }}</td>
                        <td>{{ ucfirst($user->role) }}</td>

                        <td>
                            @if($user->status === 'aktif')
                                <span class="tag tag-success">Aktif</span>
                            @else
                                <span class="tag tag-danger">Nonaktif</span>
                            @endif
                        </td>

                        <td class="user-date">
                            {{ \Carbon\Carbon::parse($user->created_at)->format('d/m/Y H:i') }}
                        </td>

                        <td>
                            <div class="user-actions">
                                <button type="button" class="button button-light"
                                    onclick="document.getElementById('edit-{{ $user->id_user }}').classList.toggle('hidden')">
                                    Edit
                                </button>

                                @if((int) session('auth_user.id_user') !== (int) $user->id_user)
                                    <form method="POST"
                                        action="{{ route('manager.users.status', $user->id_user) }}">
                                        @csrf
                                        @method('PATCH')

                                        <button class="button button-light" type="submit"
                                            onclick="return confirm('Yakin ingin mengubah status pengguna ini?')">
                                            {{ $user->status === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>

                    <tr id="edit-{{ $user->id_user }}" class="hidden user-edit-row">
                        <td colspan="6">
                            <div class="user-edit-form">
                                <h4>Edit Pengguna: {{ $user->nama }}</h4>

                                <form method="POST"
                                    action="{{ route('manager.users.update', $user->id_user) }}">
                                    @csrf
                                    @method('PUT')

                                    <div class="user-form-grid">
                                        <label>
                                            Nama Lengkap
                                            <input type="text" name="nama"
                                                value="{{ $user->nama }}" required>
                                        </label>

                                        <label>
                                            Email
                                            <input type="email" name="email"
                                                value="{{ $user->email }}" required>
                                        </label>

                                        <label>
                                            Role
                                            <select name="role" required>
                                                <option value="admin" @selected($user->role === 'admin')>Admin</option>
                                                <option value="manager" @selected($user->role === 'manager')>Manager</option>
                                                <option value="kasir" @selected($user->role === 'kasir')>Kasir</option>
                                            </select>
                                        </label>

                                        <label>
                                            Password Baru (Opsional)
                                            <input type="password" name="password"
                                                placeholder="Kosongkan jika tidak diubah" minlength="8">
                                        </label>

                                        <label>
                                            Konfirmasi Password Baru
                                            <input type="password" name="password_confirmation"
                                                placeholder="Ulangi password baru" minlength="8">
                                        </label>
                                    </div>

                                    <button class="button button-primary" type="submit">
                                        Simpan Perubahan
                                    </button>

                                    <button class="button button-light" type="button"
                                        onclick="document.getElementById('edit-{{ $user->id_user }}').classList.add('hidden')">
                                        Batal
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>

                @empty
                    <tr>
                        <td colspan="6" class="empty-state">
                            Belum ada data pengguna.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination-wrap">
        {{ $rows->links() }}
    </div>
</section>

@endsection
