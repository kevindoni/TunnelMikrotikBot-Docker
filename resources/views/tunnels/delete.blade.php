<div class="modal fade" id="modalDeleteTunnel" tabindex="-1" role="dialog"
    aria-labelledby="modalDeleteTunnelTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header">
                <h5 class="modal-title d-flex align-items-center" id="modalDeleteTunnelTitle">
                    <span class="icon-stack bg-danger-soft text-danger me-2"><i data-feather="trash-2"></i></span>
                    Hapus Tunnel {{ $tunnel->username }}?
                </h5>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0 small text-gray-600">
                    Anda yakin akan menghapus tunnel <strong>{{ $tunnel->username }}</strong>? Tindakan ini akan
                    menghapus akun tunnel beserta port aksesnya dan tidak dapat dibatalkan.
                </p>
            </div>
            <form action="{{ route('tunnels.delete', $tunnel) }}" method="post" data-loading
                data-confirm="Hapus tunnel {{ $tunnel->username }}? Tindakan ini tidak dapat dibatalkan."
                data-confirm-ok="Ya, Hapus Tunnel">
                @method('delete')
                @csrf
                <div class="modal-footer">
                    <button class="btn btn-sm btn-secondary" type="button" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-sm btn-danger" type="submit" data-loading-text="Menghapus...">
                        <i data-feather="trash-2" class="me-1"></i> Ya, Hapus Tunnel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
