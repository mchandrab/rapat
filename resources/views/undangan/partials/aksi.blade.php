<button type="button" class="btn btn-primary" onclick="document.title = @js($namaBerkas); window.print();">
    <i class="ti ti-file-type-pdf me-1"></i>Cetak Undangan
</button>
{{-- Simpan PDF: tombol kedua memakai dialog cetak yang sama; pengguna memilih
     "Simpan sebagai PDF" pada tujuan cetak. --}}
<button type="button" class="btn btn-outline-secondary" onclick="document.title = @js($namaBerkas); window.print();">
    <i class="ti ti-download me-1"></i>Simpan PDF
</button>
<a href="{{ url()->previous() }}" class="btn btn-link">Kembali</a>
