<article class="group relative flex h-full flex-col overflow-hidden rounded-2xl border border-sky-100 bg-white shadow-sm shadow-slate-900/5 transition duration-300 hover:-translate-y-1 hover:border-sky-200 hover:shadow-xl hover:shadow-sky-900/5">
    <div class="aspect-[3/4] w-full overflow-hidden bg-slate-100">
        @if ($buku->gambar_cover && \Illuminate\Support\Facades\Storage::disk('public')->exists($buku->gambar_cover))
            <img src="{{ asset('storage/' . $buku->gambar_cover) }}" alt="Cover buku {{ $buku->judul }}" loading="lazy" class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.02]">
        @else
            <div class="flex h-full w-full flex-col items-center justify-center gap-3 bg-gradient-to-br from-sky-50 to-slate-100 text-slate-400">
                <svg class="h-16 w-16" fill="none" stroke="currentColor" stroke-width="1.3" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                <span class="text-sm font-medium">Cover belum tersedia</span>
            </div>
        @endif
    </div>

    <div class="flex flex-1 flex-col p-5">
        <div class="flex items-start justify-between gap-3">
            <h2 class="min-w-0 text-lg font-semibold leading-6 tracking-tight text-slate-900">{{ $buku->judul }}</h2>
            <span class="shrink-0 rounded-lg border border-sky-100 bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-800">Rp {{ number_format($buku->harga, 0, ',', '.') }}</span>
        </div>
        <p class="mt-3 text-sm font-semibold text-sky-700">{{ $buku->genre?->name ?? 'Genre tidak tersedia' }}</p>
        <p class="mt-2 flex-1 text-sm leading-7 text-slate-600">{{ $buku->deskripsi }}</p>

        <div class="mt-5 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4">
            <a href="{{ route('buku.edit', $buku->id) }}" class="rounded-lg bg-amber-400 px-3 py-2 text-sm font-semibold text-white transition hover:bg-amber-500">Edit</a>
            @if ($buku->gambar_cover)
                <a href="{{ route('buku.cover.download', $buku) }}" class="rounded-lg bg-sky-600 px-3 py-2 text-sm font-semibold text-white transition hover:bg-sky-700">Unduh Cover</a>
            @endif
            <form action="{{ route('buku.destroy', $buku->id) }}" method="POST" class="ml-auto" onsubmit="return confirm('Yakin ingin menghapus buku ini?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded-lg bg-red-500 px-3 py-2 text-sm font-semibold text-white transition hover:bg-red-600">Hapus</button>
            </form>
        </div>
    </div>
</article>
