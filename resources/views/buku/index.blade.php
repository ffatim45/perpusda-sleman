<x-layout>
    <main class="min-h-[calc(100vh-4.5rem)] bg-slate-50">
        <div class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16 lg:px-12">
            <header class="mb-10 max-w-2xl">
                <h1 class="text-3xl font-semibold tracking-tight text-slate-900 sm:text-4xl">Ini adalah buku</h1>
                <p class="mt-3 text-base leading-7 text-slate-600">Jelajahi koleksi buku pilihan kami di Perpusda Sleman</p>
                <div aria-hidden="true" class="mt-6 h-1 w-16 rounded-full bg-gradient-to-r from-sky-600 to-sky-300"></div>
            </header>
            @if (session('pesan-sukses'))
                <div role="status" class="mb-5 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('pesan-sukses') }}</div>
            @endif
            <div class="mb-6 flex justify-end"><a href="{{ route('buku.create') }}" class="rounded-2xl bg-blue-500 px-4 py-2 font-bold text-white transition hover:bg-blue-600">Tambah Buku</a></div>

            <section aria-label="Pencarian dan filter katalog" class="mb-8 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <form method="GET" action="{{ route('buku') }}" class="space-y-5">
                    <div>
                        <label for="q" class="mb-2 block text-sm font-semibold text-slate-700">Cari buku</label>
                        <input id="q" name="q" type="search" maxlength="100" value="{{ old('q', $filters['q'] ?? '') }}" placeholder="Masukkan judul atau deskripsi buku..." class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
                        @error('q') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                        <div>
                            <label for="genre_id" class="mb-2 block text-sm font-semibold text-slate-700">Genre</label>
                            <select id="genre_id" name="genre_id" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
                                <option value="">Semua Genre</option>
                                @foreach ($genres as $genre)
                                    <option value="{{ $genre->id }}" @selected((string) old('genre_id', $filters['genre_id'] ?? '') === (string) $genre->id)>{{ $genre->name }}</option>
                                @endforeach
                            </select>
                            @error('genre_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="harga_min" class="mb-2 block text-sm font-semibold text-slate-700">Harga minimum (Rp)</label>
                            <input id="harga_min" name="harga_min" type="number" min="0" step="1" value="{{ old('harga_min', $filters['harga_min'] ?? '') }}" placeholder="Contoh: 70000" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
                            @error('harga_min') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="harga_max" class="mb-2 block text-sm font-semibold text-slate-700">Harga maksimum (Rp)</label>
                            <input id="harga_max" name="harga_max" type="number" min="0" step="1" value="{{ old('harga_max', $filters['harga_max'] ?? '') }}" placeholder="Contoh: 120000" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
                            @error('harga_max') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                        <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-sky-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:ring-offset-2">Cari dan Filter</button>
                        <a href="{{ route('buku') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Reset Filter</a>
                    </div>
                </form>
            </section>

            <div class="mb-5 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm text-slate-600" aria-live="polite">
                    @if ($bukuList->total() > 0)
                        Menampilkan <span class="font-semibold text-slate-900">{{ $bukuList->firstItem() }}–{{ $bukuList->lastItem() }}</span> dari <span class="font-semibold text-slate-900">{{ $bukuList->total() }}</span> buku
                    @else
                        Tidak ada buku yang ditemukan.
                    @endif
                </p>
                @if (request()->hasAny(['q', 'genre_id', 'harga_min', 'harga_max']))<p class="text-xs text-slate-500">Hasil berdasarkan pencarian atau filter aktif</p>@endif
            </div>
            @if ($bukuList->isNotEmpty())
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($bukuList as $buku)<x-card :buku="$buku" />@endforeach
                </div>
                @if ($bukuList->hasPages())
                    <nav class="mt-8" aria-label="Navigasi halaman katalog">{{ $bukuList->links() }}</nav>
                @endif
            @else
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                    <h2 class="text-lg font-semibold text-slate-900">Buku tidak ditemukan</h2>
                    <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-600">Coba gunakan kata kunci lain atau sesuaikan genre dan rentang harga untuk menemukan buku yang tersedia.</p>
                    <a href="{{ route('buku') }}" class="mt-5 inline-flex rounded-xl bg-sky-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-sky-700">Hapus semua filter</a>
                </div>
            @endif
        </div>
    </main>
</x-layout>
