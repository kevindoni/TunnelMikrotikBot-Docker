<x-app-layout title="Manajemen User" icon="users">
    <x-slot name="header">
        <x-page-header title="Manajemen User" icon="users"
            subtitle="Kelola pengguna terverifikasi dan atur role akses."
            :breadcrumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Administrasi', 'url' => route('admin.dashboard')], ['label' => 'Manajemen User', 'url' => null]]">
            <x-slot name="actions">
                <a class="btn btn-light text-primary" href="{{ route('admin.dashboard') }}">
                    <i data-feather="arrow-left" class="me-1"></i> Dashboard Admin
                </a>
                <a class="btn btn-primary" href="{{ route('admin.tunnels') }}">
                    <i data-feather="server" class="me-1"></i> Semua Tunnel
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="card mb-4 shadow-sm">
        <div class="card-header">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <span class="fw-600"><i data-feather="user-check" class="me-1 text-primary"></i> Daftar Pengguna
                    <span class="badge bg-primary-soft text-primary ms-1">{{ $users->total() }}</span>
                </span>
                <form action="{{ route('users.index') }}" method="GET" class="app-toolbar">
                    <input class="form-control form-control-sm app-search-input" type="search" name="q" value="{{ $search }}"
                        placeholder="Cari nama / email / username..." aria-label="Cari pengguna" />
                    <button class="btn btn-sm btn-primary" type="submit"><i data-feather="search" class="me-1"></i> Cari</button>
                    @if ($search !== '')
                        <a class="btn btn-sm btn-light" href="{{ route('users.index') }}">Reset</a>
                    @endif
                </form>
            </div>
        </div>
        <div class="card-body p-0">
            @if ($users->isEmpty())
                <x-empty-state icon="users"
                    :title="$search !== '' ? 'Tidak ada pengguna yang cocok' : 'Belum ada pengguna'"
                    :text="$search !== '' ? 'Coba kata kunci lain atau reset pencarian.' : 'Pengguna yang mendaftar akan tampil di sini.'">
                    @if ($search !== '')
                        <a class="btn btn-sm btn-light text-primary" href="{{ route('users.index') }}">Reset Pencarian</a>
                    @endif
                </x-empty-state>
            @else
                <div class="table-responsive">
                    <table class="table table-hover app-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>User</th>
                                <th>Kontak</th>
                                <th>Role</th>
                                <th>Tunnel</th>
                                <th>Bergabung</th>
                                <th>Atur Role</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($users as $userItem)
                                <tr>
                                    <td class="small text-gray-500">{{ $users->firstItem() + $loop->index }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="app-avatar">{{ mb_substr($userItem->name, 0, 1) }}</span>
                                            <div class="min-w-0">
                                                <div class="fw-600">{{ $userItem->name }}</div>
                                                <div class="small text-gray-500">{{ $userItem->username ?? '-' }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="small">
                                        <div>{{ $userItem->email }}</div>
                                        <div class="text-gray-500">{{ $userItem->phone }}</div>
                                    </td>
                                    <td>
                                        <span class="badge rounded-pill {{ $userItem->isAdmin() ? 'bg-primary-soft text-primary' : ($userItem->isModerator() ? 'bg-info-soft text-info' : 'bg-light text-gray-700') }}">
                                            {{ $userItem->roleLabel() }}
                                        </span>
                                    </td>
                                    <td class="small">{{ $userItem->tunnels_count }}</td>
                                    <td class="small">{{ $userItem->created_at->format('d M Y') }}</td>
                                    <td>
                                        <form action="{{ route('roles.assign', $userItem) }}" method="POST"
                                            class="d-flex flex-wrap gap-1" data-loading>
                                            @csrf
                                            @foreach ($roles as $role)
                                                <button type="submit" name="role_id" value="{{ $role->id }}"
                                                    class="btn btn-sm {{ $userItem->roles->contains('id', $role->id) ? 'btn-primary' : 'btn-outline-secondary' }}"
                                                    title="{{ $userItem->roles->contains('id', $role->id) ? 'Klik untuk melepas role ' . $role->name : 'Klik untuk memberi role ' . $role->name }}">
                                                    {{ ucfirst($role->name) }}
                                                </button>
                                            @endforeach
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @if ($users->hasPages())
            <div class="card-footer">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="small text-gray-500">
                        Menampilkan {{ $users->firstItem() }}–{{ $users->lastItem() }} dari {{ $users->total() }} pengguna
                    </div>
                    {{ $users->links() }}
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
