{{-- Modal Hapus FAQ (Figma Exact) --}}
<div x-show="deleteModalOpen"
     x-transition.opacity
     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-neutral-900/30"
     role="dialog"
     aria-modal="true"
     aria-labelledby="modal-hapus-faq-title"
     x-cloak>
    <div class="bg-white rounded-xl w-full max-w-[560px] p-8 shadow-xl relative"
         @click.away="closeDeleteModal()"
         @keydown.escape.window="closeDeleteModal()">
        <h2 id="modal-hapus-faq-title" class="text-lg font-bold tracking-tight text-neutral-900 leading-tight">
            Hapus FAQ ini?
        </h2>
        <div class="text-base font-semibold text-neutral-900 mt-4 leading-snug" x-text="deletePertanyaan"></div>
        <p class="text-sm text-neutral-600 mt-4 leading-relaxed">
            FAQ akan dihapus dari daftar admin dan tidak lagi ditampilkan pada pusat bantuan publik.
        </p>

        <div class="bg-surface rounded-lg p-4 text-xs text-neutral-600 mt-6 leading-relaxed">
            Tindakan ini tidak dapat dibatalkan. Untuk menyembunyikan FAQ sementara, ubah statusnya menjadi Draf.
        </div>

        <div class="flex items-center justify-end gap-3 mt-8">
            <button type="button"
                    @click="closeDeleteModal()"
                    class="font-medium rounded px-5 py-2.5 text-xs border border-neutral-300/70 bg-white text-neutral-800 hover:bg-neutral-50 transition duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2">
                Batal
            </button>
            <form :action="deleteActionUrl" method="POST" class="inline">
                @csrf
                @method('DELETE')
                <button type="submit"
                        class="text-white font-medium rounded px-5 py-2.5 text-xs bg-safety-rose text-white hover:bg-safety-alert transition duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2">
                    Ya, hapus FAQ
                </button>
            </form>
        </div>
    </div>
</div>
