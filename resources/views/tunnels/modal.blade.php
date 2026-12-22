<div class="modal fade" id="modalTunnel" tabindex="-1" role="dialog" aria-labelledby="modalTunnelTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg">
            <form action="{{ route('tunnels.update', $tunnel) }}" method="post" data-loading>
                @method('put')
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title d-flex align-items-center" id="modalTunnelTitle">
                        <span class="icon-stack bg-warning-soft text-warning me-2"><i data-feather="edit"></i></span>
                        Edit Tunnel {{ $tunnel->username }}
                    </h5>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="small mb-1" for="edit_username">Username</label>
                        <input disabled class="form-control" id="edit_username" name="username" type="text"
                            value="{{ $tunnel->username }}" />
                        <div class="form-text">Username tidak dapat diubah.</div>
                    </div>
                    <div class="mb-3">
                        <label class="small mb-1" for="edit_password">Password</label>
                        <div class="input-group">
                            <input class="form-control @error('password') is-invalid @enderror" id="edit_password"
                                name="password" type="password" value="{{ old('password', $tunnel->protocolKey() === 'wireguard' ? '' : $tunnel->password) }}"
                                placeholder="{{ $tunnel->protocolKey() === 'wireguard' ? 'Opsional (tidak dipakai WireGuard)' : 'Password' }}"
                                autocomplete="new-password" {{ $tunnel->protocolKey() === 'wireguard' ? '' : 'required' }} />
                            <button class="btn btn-outline-secondary" type="button" data-toggle-password="#edit_password"
                                aria-label="Tampilkan password"><i data-feather="eye"></i></button>
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        @if ($tunnel->protocolKey() === 'wireguard')
                            <div class="form-text">Koneksi WireGuard memakai keypair; password tidak diperlukan.</div>
                        @endif
                    </div>
                    <div class="row gx-3">
                        <div class="col-sm-4">
                            <div class="mb-3">
                                <label class="small mb-1" for="edit_winbox">Port Winbox</label>
                                <input class="form-control @error('winbox') is-invalid @enderror" id="edit_winbox" name="winbox"
                                    type="number" min="1" max="65535" value="{{ old('winbox', $tunnel->to_ports_winbox) }}" />
                                @error('winbox')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="mb-3">
                                <label class="small mb-1" for="edit_api">Port API</label>
                                <input class="form-control @error('api') is-invalid @enderror" id="edit_api" name="api"
                                    type="number" min="1" max="65535" value="{{ old('api', $tunnel->to_ports_api) }}" />
                                @error('api')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="mb-3">
                                <label class="small mb-1" for="edit_web">Port Web</label>
                                <input class="form-control @error('web') is-invalid @enderror" id="edit_web" name="web"
                                    type="number" min="1" max="65535" value="{{ old('web', $tunnel->to_ports_web) }}" />
                                @error('web')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                    <div class="alert alert-light border small mb-0" role="note">
                        <i data-feather="info" class="me-1 text-primary"></i>
                        Perubahan port akan diterapkan ke firewall NAT di RouterOS.
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-sm btn-secondary" type="button" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-sm btn-primary" type="submit" data-loading-text="Menyimpan...">
                        <i data-feather="save" class="me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
