<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use App\Models\Genre;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class BukuController extends Controller
{
    public function index(): View
    {
        return view('buku.index', [
            'bukuList' => Buku::with('genre')->latest()->get(),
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

    public function buku(): View
    {
        return $this->index();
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
