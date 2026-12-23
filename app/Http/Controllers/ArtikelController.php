<?php

namespace App\Http\Controllers;

use App\Models\Artikel;
use App\Models\FeedbackArtikel;
use App\Models\KategoriArtikel;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArtikelController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $kategoriId = $request->integer('kategori_id');

        $artikelList = Artikel::query()
            ->terpublikasi()
            ->with(['kategori:kategori_id,nama_kategori', 'penulis:user_id,nama_tampilan'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('judul', 'like', "%{$search}%")
                        ->orWhere('isi', 'like', "%{$search}%");
                });
            })
            ->when($kategoriId > 0, function ($query) use ($kategoriId) {
                $query->where('kategori_id', $kategoriId);
            })
            ->latest('updated_at')
            ->latest('artikel_id')
            ->paginate(9)
            ->withQueryString();

        $kategoriList = $this->kategoriPublik();

        return view('artikel.index', [
            'title' => 'Artikel Edukasi KBG - RuangAman',
            'artikelList' => $artikelList,
            'search' => $search,
            'selectedKategori' => $kategoriId,
            'kategoriOptions' => $kategoriList->pluck('nama_kategori', 'kategori_id'),
            'kategoriList' => $kategoriList,
        ]);
    }

    public function byKategori(Request $request, string $slug): View
    {
        $kategori = KategoriArtikel::temukanDariSlug($slug);

        if (! $kategori) {
            abort(404);
        }

        $search = trim((string) $request->input('search', ''));

        $artikelList = Artikel::query()
            ->terpublikasi()
            ->where('kategori_id', $kategori->kategori_id)
            ->with(['kategori:kategori_id,nama_kategori', 'penulis:user_id,nama_tampilan'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('judul', 'like', "%{$search}%")
                        ->orWhere('isi', 'like', "%{$search}%");
                });
            })
            ->latest('updated_at')
            ->latest('artikel_id')
            ->paginate(9)
            ->withQueryString();

        $kategoriList = $this->kategoriPublik();

        if (! $kategoriList->contains('kategori_id', $kategori->kategori_id)) {
            $kategori->setAttribute('artikel_count', 0);
            $kategoriList->push($kategori);
            $kategoriList = $kategoriList->sortBy('nama_kategori')->values();
        }

        return view('artikel.kategori', [
            'title' => "Kategori {$kategori->nama_kategori} - Artikel Edukasi RuangAman",
            'kategori' => $kategori,
            'artikelList' => $artikelList,
            'kategoriList' => $kategoriList,
            'search' => $search,
        ]);
    }

    public function show(Artikel $artikel): View
    {
        $this->authorize('view', $artikel);

        $artikel->load(['kategori:kategori_id,nama_kategori', 'penulis:user_id,nama_tampilan']);

        $artikelTerkait = Artikel::query()
            ->terpublikasi()
            ->where('kategori_id', $artikel->kategori_id)
            ->where('artikel_id', '!=', $artikel->artikel_id)
            ->with(['kategori:kategori_id,nama_kategori', 'penulis:user_id,nama_tampilan'])
            ->latest('updated_at')
            ->latest('artikel_id')
            ->limit(3)
            ->get();

        $feedbackList = FeedbackArtikel::query()
            ->disetujui()
            ->where('artikel_id', $artikel->artikel_id)
            ->with(['user:user_id,nama_tampilan', 'user.profilPelapor:profil_id,user_id,alias'])
            ->latest('created_at')
            ->paginate(5);

        return view('artikel.show', [
            'title' => "{$artikel->judul} - Artikel Edukasi RuangAman",
            'artikel' => $artikel,
            'artikelTerkait' => $artikelTerkait,
            'feedbackList' => $feedbackList,
        ]);
    }

    /**
     * @return Collection<int, KategoriArtikel>
     */
    private function kategoriPublik(): Collection
    {
        return KategoriArtikel::query()
            ->withCount(['artikel' => fn ($query) => $query->terpublikasi()])
            ->whereHas('artikel', fn ($query) => $query->terpublikasi())
            ->orderBy('nama_kategori')
            ->get();
    }
}
