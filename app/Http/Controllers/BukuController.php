<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use App\Models\Genre;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class BukuController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'genre_id' => ['nullable', 'integer', 'exists:genres,id'],
            'harga_min' => ['nullable', 'integer', 'min:0'],
            'harga_max' => ['nullable', 'integer', 'min:0'],
        ], [
            'q.string' => 'Kata kunci pencarian harus berupa teks.',
            'q.max' => 'Kata kunci maksimal 100 karakter.',
            'genre_id.integer' => 'Genre yang dipilih tidak valid.',
            'genre_id.exists' => 'Genre yang dipilih tidak tersedia.',
            'harga_min.integer' => 'Harga minimum harus berupa bilangan bulat.',
            'harga_min.min' => 'Harga minimum tidak boleh kurang dari 0.',
            'harga_max.integer' => 'Harga maksimum harus berupa bilangan bulat.',
            'harga_max.min' => 'Harga maksimum tidak boleh kurang dari 0.',
        ]);

        if (isset($filters['harga_min'], $filters['harga_max'])
            && $filters['harga_max'] < $filters['harga_min']) {
            throw ValidationException::withMessages([
                'harga_max' => 'Harga maksimum tidak boleh lebih kecil daripada harga minimum.',
            ]);
        }

        $keyword = trim($filters['q'] ?? '');
        $query = Buku::query()->with('genre');

        if ($keyword !== '') {
            $query->where(function ($search) use ($keyword) {
                $search->where('judul', 'like', '%' . $keyword . '%')
                    ->orWhere('deskripsi', 'like', '%' . $keyword . '%');
            });
        }

        if (!empty($filters['genre_id'])) {
            $query->where('genre_id', $filters['genre_id']);
        }
        if (isset($filters['harga_min']) && $filters['harga_min'] !== '') {
            $query->where('harga', '>=', $filters['harga_min']);
        }
        if (isset($filters['harga_max']) && $filters['harga_max'] !== '') {
            $query->where('harga', '<=', $filters['harga_max']);
        }

        $bukuList = $query->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(9)
            ->withQueryString();

        return view('buku.index', [
            'bukuList' => $bukuList,
            'genres' => Genre::orderBy('name')->get(),
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        return view('buku.create', [
            'genres' => Genre::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'harga' => ['required', 'integer', 'min:0'],
            'deskripsi' => ['required', 'string', 'max:255'],
            'genre_id' => ['required', 'integer', 'exists:genres,id'],
            'gambar_cover' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'genre_id.required' => 'Genre buku wajib dipilih.',
            'genre_id.exists' => 'Genre yang dipilih tidak tersedia.',
            'gambar_cover.required' => 'Cover buku wajib diunggah.',
            'gambar_cover.image' => 'File cover harus berupa gambar.',
            'gambar_cover.mimes' => 'Format cover harus JPG, JPEG, PNG, atau WebP.',
            'gambar_cover.max' => 'Ukuran cover maksimal 2 MB.',
        ]);

        $coverPath = $request->file('gambar_cover')->store('buku/cover', 'public');
        $data['gambar_cover'] = $coverPath;

        try {
            DB::transaction(fn () => Buku::create($data));
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($coverPath);
            throw $exception;
        }

        return redirect()->route('buku')->with('pesan-sukses', 'Buku berhasil ditambahkan.');
    }

    public function edit(Buku $buku): View
    {
        return view('buku.edit', [
            'buku' => $buku->load('genre'),
            'genres' => Genre::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Buku $buku)
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'harga' => ['required', 'integer', 'min:0'],
            'deskripsi' => ['required', 'string', 'max:255'],
            'genre_id' => ['required', 'integer', 'exists:genres,id'],
            'gambar_cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'genre_id.required' => 'Genre buku wajib dipilih.',
            'genre_id.exists' => 'Genre yang dipilih tidak tersedia.',
            'gambar_cover.image' => 'File cover harus berupa gambar.',
            'gambar_cover.mimes' => 'Format cover harus JPG, JPEG, PNG, atau WebP.',
            'gambar_cover.max' => 'Ukuran cover maksimal 2 MB.',
        ]);

       unset($data['gambar_cover']);

    $oldCoverPath = $buku->gambar_cover;
    $newCoverPath = null;

    if ($request->hasFile('gambar_cover')) {
        $newCoverPath = $request->file('gambar_cover')
            ->store('buku/cover', 'public');

        $data['gambar_cover'] = $newCoverPath;
    }

    try {
        DB::transaction(fn () => $buku->update($data));
    } catch (Throwable $exception) {
        if ($newCoverPath) {
            Storage::disk('public')->delete($newCoverPath);
        }

        throw $exception;
    }

    if ($newCoverPath && $oldCoverPath && $oldCoverPath !== $newCoverPath) {
        Storage::disk('public')->delete($oldCoverPath);
    }
            return redirect()->route('buku')->with('pesan-sukses', 'Data buku berhasil diperbarui.');
        }

    public function downloadCover(Buku $buku)
    {
        $disk = Storage::disk('public');
        $path = $buku->gambar_cover;

        if (!$path || !$disk->exists($path)) {
            abort(404);
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $slug = Str::slug($buku->judul) ?: 'buku-' . $buku->id;
        $filename = $slug . '-cover.' . $extension;

        return response()->download($disk->path($path), $filename);
    }

    public function buku(Request $request): View
    {
        return $this->index($request);
    }

    public function destroy(Buku $buku)
    {
        $coverPath = $buku->gambar_cover;
        $buku->delete();

        if ($coverPath) {
            Storage::disk('public')->delete($coverPath);
        }

        return redirect()->route('buku')->with('pesan-sukses', 'Buku berhasil dihapus.');
    }
}
