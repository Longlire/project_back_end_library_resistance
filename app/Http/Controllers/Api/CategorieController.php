<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Books;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategorieController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('search'));

        $query = Categorie::query()
            ->withCount('ouvrages')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('nom_categorie', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->orderBy('id_categorie', 'desc');

        if ($request->filled('per_page')) {
            $perPage = max(1, min((int) $request->input('per_page', 15), 100));
            $paginated = $query->paginate($perPage)->withQueryString();

            return response()->json([
                'data' => $paginated->items(),
                'meta' => [
                    'current_page' => $paginated->currentPage(),
                    'last_page' => $paginated->lastPage(),
                    'per_page' => $paginated->perPage(),
                    'total' => $paginated->total(),
                    'from' => $paginated->firstItem(),
                    'to' => $paginated->lastItem(),
                ],
            ]);
        }

        return response()->json([
            'data' => $query->get(),
        ]);
    }

    public function show(Categorie $categorie): JsonResponse
    {
        return response()->json([
            'data' => $categorie->loadCount('books'),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateCategorie($request);

        $categorie = Categorie::create($validated);

        return response()->json([
            'message' => 'La catégorie a été ajoutée avec succès.',
            'data' => $categorie->loadCount('ouvrages'),
        ], 201);
    }

    public function update(Request $request, Categorie $categorie): JsonResponse
    {
        $validated = $this->validateCategorie($request, $categorie);

        $categorie->update($validated);

        return response()->json([
            'message' => 'La catégorie a été modifiée avec succès.',
            'data' => $categorie->fresh()->loadCount('ouvrages'),
        ]);
    }

    public function destroy(Categorie $categorie): JsonResponse
    {
        if ($categorie->ouvrages()->exists()) {
            return response()->json([
                'message' => 'Impossible de supprimer cette catégorie car elle contient des ouvrages.',
            ], 422);
        }

        $categorie->delete();

        return response()->json([
            'message' => 'La catégorie a été supprimée avec succès.',
        ]);
    }

    private function validateCategorie(Request $request, ?Categorie $categorie = null): array
    {
        $uniqueRule = Rule::unique('categories', 'nom_categorie');

        if ($categorie !== null) {
            $uniqueRule->ignore($categorie->id_categorie, 'id_categorie');
        }

        $isPatch = $request->isMethod('patch');
        $presence = $isPatch ? 'sometimes' : 'required';

        return $request->validate([
            'nom_categorie' => [$presence, 'string', 'max:255', $uniqueRule],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'nom_categorie.required' => 'Le nom de la catégorie est obligatoire.',
            'nom_categorie.max' => 'Le nom de la catégorie ne doit pas dépasser 255 caractères.',
            'nom_categorie.unique' => 'Cette catégorie existe déjà.',
            'description.max' => 'La description ne doit pas dépasser 1000 caractères.',
        ]);
    }
}
