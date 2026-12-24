<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Books;
use App\Models\Reservation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OuvrageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('search'));
        $perPage = max(1, min((int) $request->input('per_page', 10), 100));

        $books = Books::query()
            ->withCount([
                'prets as active_loans_count' => fn ($query) => $query->whereIn('statut', ['en_cours', 'en_retard']),
                'reservations as active_reservations_count' => fn ($query) => $query->whereIn('statut', ['en_attente', 'confirmee']),
            ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('titre', 'like', "%{$search}%")
                        ->orWhere('auteur', 'like', "%{$search}%")
                        ->orWhere('ISBN', 'like', "%{$search}%");
                });
            })
            ->orderBy('id', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        $adherentId = Auth::guard('sanctum')->user()?->adherent?->id_adherent;
        $reservationsByBook = collect();

        if ($adherentId) {
            $reservationsByBook = Reservation::where('id_adherent', $adherentId)
                ->whereIn('id_ouvrage', $books->pluck('id'))
                ->whereIn('statut', ['en_attente', 'confirmee'])
                ->get()
                ->keyBy('id_ouvrage');
        }

        $items = collect($books->items())->map(function (Books $book) use ($reservationsByBook) {
            $book->setAttribute('available', $book->active_loans_count === 0 && $book->active_reservations_count === 0);
            $book->setAttribute('my_reservation', $reservationsByBook->get($book->id)?->only([
                'id_reservation',
                'statut',
                'duree_demandee',
                'duree_approuvee',
                'reponse_staff',
            ]));

            return $book;
        })->all();

        return response()->json([
            'data' => $items,
            'meta' => [
                'current_page' => $books->currentPage(),
                'last_page' => $books->lastPage(),
                'per_page' => $books->perPage(),
                'total' => $books->total(),
                'from' => $books->firstItem(),
                'to' => $books->lastItem(),
            ],
            'links' => [
                'first' => $books->url(1),
                'last' => $books->url($books->lastPage()),
                'prev' => $books->previousPageUrl(),
                'next' => $books->nextPageUrl(),
            ],
        ]);
    }

    public function show(Books $book): JsonResponse
    {
        return response()->json([
            'data' => $book,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateBook($request);
        $attributes = $this->bookAttributes($validated);

        if ($request->hasFile('image')) {
            $attributes['image_path'] = $this->storeImage($request->file('image'));
        }

        if (empty($attributes['image_path'])) {
            throw ValidationException::withMessages([
                'image' => ['Choose an image file or enter an image path/URL.'],
            ]);
        }

        $book = Books::create($attributes);

        return response()->json([
            'message' => 'The book was added successfully.',
            'data' => $book,
        ], 201);
    }

    public function update(Request $request, Books $book): JsonResponse
    {
        $validated = $this->validateBook($request, $book);
        $attributes = $this->bookAttributes($validated);

        if ($request->hasFile('image')) {
            $attributes['image_path'] = $this->storeImage($request->file('image'));
        }

        $book->update($attributes);

        return response()->json([
            'message' => 'The book was updated successfully.',
            'data' => $book->fresh(),
        ]);
    }

    public function destroy(Books $book): JsonResponse
    {
        if ($book->prets()->whereIn('statut', ['en_cours', 'en_retard'])->exists()) {
            return response()->json([
                'message' => 'This book cannot be deleted while it has active or late loans.',
            ], 422);
        }

        $book->delete();

        return response()->json([
            'message' => 'The book was deleted successfully.',
        ]);
    }

    private function validateBook(Request $request, ?Books $book = null): array
    {
        $uniqueIsbn = Rule::unique('books', 'ISBN');

        if ($book !== null) {
            $uniqueIsbn->ignore($book->id, 'id');
        }

        $presence = $request->isMethod('patch') ? 'sometimes' : 'required';

        return $request->validate([
            'titre' => [$presence, 'string', 'max:255'],
            'image_path' => ['sometimes', 'nullable', 'string', 'max:255'],
            'image' => ['sometimes', 'nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'auteur' => [$presence, 'string', 'max:255'],
            'isbn' => ['sometimes', 'nullable', 'string', 'max:20', 'regex:/^[0-9Xx -]+$/', $uniqueIsbn],
        ], [
            'titre.required' => 'The book title is required.',
            'auteur.required' => 'The author is required.',
            'image.image' => 'The uploaded file must be a valid image.',
            'image.mimes' => 'The image must be JPG, JPEG, PNG, or WebP.',
            'image.max' => 'The image must not be larger than 5 MB.',
            'image_path.max' => 'The image path may not exceed 255 characters.',
            'isbn.regex' => 'The ISBN may contain digits, X, spaces, and hyphens only.',
            'isbn.max' => 'The ISBN may not exceed 20 characters.',
            'isbn.unique' => 'This ISBN is already used by another book.',
        ]);
    }

    private function bookAttributes(array $validated): array
    {
        $attributes = [];

        foreach (['titre', 'auteur'] as $field) {
            if (array_key_exists($field, $validated)) {
                $attributes[$field] = $validated[$field];
            }
        }

        if (! empty($validated['image_path'])) {
            $attributes['image_path'] = $validated['image_path'];
        }

        if (array_key_exists('isbn', $validated)) {
            $attributes['ISBN'] = $validated['isbn'];
        }

        return $attributes;
    }

    private function storeImage(UploadedFile $image): string
    {
        $extension = strtolower($image->extension() ?: 'jpg');
        $filename = 'book-'.Str::uuid()->toString().'.'.$extension;
        $directory = public_path('book-covers');

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $image->move($directory, $filename);

        return url('book-covers/'.$filename);
    }
}
