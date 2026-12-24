<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Adherent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdherentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('search'));
        $statut = $request->input('statut');
        $perPage = max(1, min((int) $request->input('per_page', 15), 100));

        $query = Adherent::query()
            ->with('utilisateur')
            ->withCount(['prets', 'reservations'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('nom', 'like', "%{$search}%")
                        ->orWhere('prenom', 'like', "%{$search}%")
                        ->orWhere('matricule', 'like', "%{$search}%")
                        ->orWhereHas('utilisateur', function ($userQuery) use ($search) {
                            $userQuery->where('email', 'like', "%{$search}%");
                        });
                });
            })
            ->when($statut !== null && $statut !== '', function ($query) use ($statut) {
                $query->where('statut', $statut);
            })
            ->orderBy('id_adherent', 'desc');

        $adherents = $query->paginate($perPage)->withQueryString();

        return response()->json([
            'data' => $adherents->items(),
            'meta' => [
                'current_page' => $adherents->currentPage(),
                'last_page' => $adherents->lastPage(),
                'per_page' => $adherents->perPage(),
                'total' => $adherents->total(),
                'from' => $adherents->firstItem(),
                'to' => $adherents->lastItem(),
            ],
            'links' => [
                'first' => $adherents->url(1),
                'last' => $adherents->url($adherents->lastPage()),
                'prev' => $adherents->previousPageUrl(),
                'next' => $adherents->nextPageUrl(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_utilisateur' => ['nullable', 'integer', 'exists:utilisateurs,id_utilisateur'],
            'email' => [
                'required_without:id_utilisateur',
                'nullable',
                'email',
                'max:150',
                Rule::unique('utilisateurs', 'email'),
            ],
            'password' => ['required_without:id_utilisateur', 'nullable', 'string', 'min:6'],
            'nom' => ['required_without:id_utilisateur', 'nullable', 'string', 'max:100'],
            'prenom' => ['required_without:id_utilisateur', 'nullable', 'string', 'max:100'],
            'telephone' => ['nullable', 'string', 'max:25'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'matricule' => ['nullable', 'string', 'max:50', Rule::unique('adherents', 'matricule')],
            'date_inscription' => ['nullable', 'date'],
            'date_expiration' => ['nullable', 'date'],
            'statut' => ['nullable', Rule::in(['actif', 'inactif', 'suspendu', 'expire'])],
        ], [
            'id_utilisateur.exists' => 'L’utilisateur sélectionné est invalide.',
            'email.required_without' => 'L’adresse e-mail est obligatoire lors de la création d’un compte.',
            'email.email' => 'Veuillez saisir une adresse e-mail valide.',
            'email.unique' => 'Cette adresse e-mail est déjà utilisée.',
            'password.required_without' => 'Le mot de passe est obligatoire lors de la création d’un compte.',
            'password.min' => 'Le mot de passe doit contenir au moins 6 caractères.',
            'nom.required_without' => 'Le nom est obligatoire lors de la création d’un compte.',
            'prenom.required_without' => 'Le prénom est obligatoire lors de la création d’un compte.',
            'matricule.unique' => 'Ce matricule est déjà utilisé.',
            'statut.in' => 'Le statut doit être : actif, inactif, suspendu ou expire.',
        ]);

        $dateInscription = isset($validated['date_inscription'])
            ? Carbon::parse($validated['date_inscription'])->toDateString()
            : now()->toDateString();

        $dateExpiration = isset($validated['date_expiration'])
            ? Carbon::parse($validated['date_expiration'])->toDateString()
            : Carbon::parse($dateInscription)->addYear()->toDateString();

        if ($dateExpiration < $dateInscription) {
            throw ValidationException::withMessages([
                'date_expiration' => ['La date d’expiration doit être supérieure ou égale à la date d’inscription.'],
            ]);
        }

        $adherent = DB::transaction(function () use ($validated, $dateInscription, $dateExpiration) {
            if (! empty($validated['id_utilisateur'])) {
                $user = User::findOrFail($validated['id_utilisateur']);

                if ($user->adherent()->exists()) {
                    throw ValidationException::withMessages([
                        'id_utilisateur' => ['Cet utilisateur est déjà associé à un adhérent.'],
                    ]);
                }
            } else {
                $user = User::create([
                    'nom' => $validated['nom'],
                    'prenom' => $validated['prenom'],
                    'email' => $validated['email'],
                    'mot_de_passe' => Hash::make($validated['password']),
                    'role' => 'adherent',
                    'statut' => 'actif',
                ]);
            }

            $matricule = $validated['matricule'] ?? $this->generateMatricule();

            return Adherent::create([
                'id_utilisateur' => $user->id_utilisateur,
                'matricule' => $matricule,
                'nom' => $validated['nom'] ?? $user->nom,
                'prenom' => $validated['prenom'] ?? $user->prenom,
                'telephone' => $validated['telephone'] ?? null,
                'adresse' => $validated['adresse'] ?? null,
                'date_inscription' => $dateInscription,
                'date_expiration' => $dateExpiration,
                'statut' => $validated['statut'] ?? 'actif',
            ]);
        });

        return response()->json([
            'message' => 'L’adhérent a été ajouté avec succès.',
            'data' => $adherent->load('utilisateur'),
        ], 201);
    }

    public function show(Request $request, Adherent $adherent): JsonResponse
    {
        $this->ensureCanView($request, $adherent);

        return response()->json([
            'data' => $adherent->load([
                'utilisateur',
                'prets' => fn ($query) => $query->orderByDesc('id_pret'),
                'prets.ouvrage',
                'reservations' => fn ($query) => $query->orderByDesc('id_reservation'),
                'reservations.ouvrage',
            ]),
        ]);
    }

    public function update(Request $request, Adherent $adherent): JsonResponse
    {
        $user = $request->user();
        $isSelfAdherent = $user->role === 'adherent'
            && (int) ($user->adherent?->id_adherent) === (int) $adherent->id_adherent;

        if ($user->role === 'adherent' && ! $isSelfAdherent) {
            return response()->json([
                'message' => 'Accès refusé. Vous ne pouvez modifier que votre propre profil.',
            ], 403);
        }

        if ($isSelfAdherent) {
            $forbiddenFields = ['statut', 'date_expiration', 'date_inscription', 'matricule', 'id_utilisateur',  'role'];
            foreach ($forbiddenFields as $field) {
                if ($request->exists($field)) {
                    return response()->json([
                        'message' => 'Accès refusé. Vous ne pouvez pas modifier ce champ de votre profil.',
                    ], 403);
                }
            }
        }

        $uniqueMatricule = Rule::unique('adherents', 'matricule')->ignore($adherent->id_adherent, 'id_adherent');
        $uniqueEmail = Rule::unique('utilisateurs', 'email')->ignore($adherent->id_utilisateur, 'id_utilisateur');

        $validated = $request->validate([
            'nom' => ['sometimes', 'string', 'max:100'],
            'prenom' => ['sometimes', 'string', 'max:100'],
            'telephone' => ['sometimes', 'nullable', 'string', 'max:25'],
            'adresse' => ['sometimes', 'nullable', 'string', 'max:255'],
            'matricule' => ['sometimes', 'string', 'max:50', $uniqueMatricule],
            'date_inscription' => ['sometimes', 'date'],
            'date_expiration' => ['sometimes', 'date'],
            'statut' => ['sometimes', Rule::in(['actif', 'inactif', 'suspendu', 'expire'])],
            'email' => ['sometimes', 'email', 'max:150', $uniqueEmail],
            'password' => ['sometimes', 'nullable', 'string', 'min:6'],
            'image' => ['sometimes', 'nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
        ], [
            'nom.max' => 'Le nom ne doit pas dépasser 100 caractères.',
            'prenom.max' => 'Le prénom ne doit pas dépasser 100 caractères.',
            'matricule.unique' => 'Ce matricule est déjà utilisé.',
            'date_expiration.date' => 'La date d’expiration est invalide.',
            'statut.in' => 'Le statut doit être : actif, inactif, suspendu ou expire.',
            'email.unique' => 'This email address is already used by another account.',
            'password.min' => 'The password must contain at least 6 characters.',
            'image.image' => 'The uploaded file must be a valid image.',
            'image.mimes' => 'The profile image must be JPG, JPEG, PNG, or WebP.',
            'image.max' => 'The profile image must not be larger than 2 MB.',
        ]);

        $effectiveInscription = isset($validated['date_inscription'])
            ? Carbon::parse($validated['date_inscription'])->toDateString()
            : ($adherent->date_inscription ? Carbon::parse($adherent->date_inscription)->toDateString() : null);

        $effectiveExpiration = isset($validated['date_expiration'])
            ? Carbon::parse($validated['date_expiration'])->toDateString()
            : ($adherent->date_expiration ? Carbon::parse($adherent->date_expiration)->toDateString() : null);

        if ($effectiveInscription && $effectiveExpiration && $effectiveExpiration < $effectiveInscription) {
            throw ValidationException::withMessages([
                'date_expiration' => ['La date d’expiration doit être supérieure ou égale à la date d’inscription.'],
            ]);
        }

        DB::transaction(function () use ($adherent, $validated, $request) {
            $adherentFields = array_intersect_key($validated, array_flip([
                'nom',
                'prenom',
                'telephone',
                'adresse',
                'matricule',
                'date_inscription',
                'date_expiration',
                'statut',
            ]));

            if ($request->hasFile('image')) {
                $path = $request->file('image')->store('avatars', 'public');
                if (! $path) {
                    throw ValidationException::withMessages([
                        'image' => ['The image could not be saved. Please try again.'],
                    ]);
                }

                if ($adherent->image && Storage::disk('public')->exists($adherent->image)) {
                    Storage::disk('public')->delete($adherent->image);
                }

                $adherentFields['image'] = $path;
            }

            if (! empty($adherentFields)) {
                $adherent->update($adherentFields);
            }

            $linkedUser = $adherent->utilisateur;
            if ($linkedUser) {
                $userUpdates = [];
                if (array_key_exists('nom', $validated)) {
                    $userUpdates['nom'] = $validated['nom'];
                }
                if (array_key_exists('prenom', $validated)) {
                    $userUpdates['prenom'] = $validated['prenom'];
                }
                if (array_key_exists('email', $validated)) {
                    $userUpdates['email'] = $validated['email'];
                }
                if (array_key_exists('statut', $validated)) {
                    $userUpdates['statut'] = $validated['statut'];
                }
                if (! empty($validated['password'])) {
                    $userUpdates['mot_de_passe'] = Hash::make($validated['password']);
                }
                if (! empty($userUpdates)) {
                    $linkedUser->update($userUpdates);
                }
            }
        });

        return response()->json([
            'message' => 'Your account was updated successfully.',
            'data' => $adherent->fresh()->load('utilisateur'),
        ]);
    }

    public function destroy(Adherent $adherent): JsonResponse
    {
        if ($adherent->prets()->whereIn('statut', ['en_cours', 'en_retard'])->exists()) {
            return response()->json([
                'message' => 'Impossible de supprimer cet adhérent car des prêts sont encore en cours.',
            ], 422);
        }

        DB::transaction(function () use ($adherent) {
            $linkedUser = $adherent->utilisateur;

            $adherent->prets()->delete();
            $adherent->reservations()->delete();
            $adherent->delete();

            if ($linkedUser && $linkedUser->role === 'adherent') {
                $linkedUser->tokens()->delete();
                $linkedUser->delete();
            }
        });

        return response()->json([
            'message' => 'L’adhérent a été supprimé avec succès.',
        ]);
    }

    private function ensureCanView(Request $request, Adherent $adherent): void
    {
        $user = $request->user();

        if ($user->role === 'adherent') {
            if ((int) ($user->adherent?->id_adherent) !== (int) $adherent->id_adherent) {
                abort(response()->json([
                    'message' => 'Accès refusé. Vous ne pouvez consulter que votre propre profil.',
                ], 403));
            }
        }
    }

    private function generateMatricule(): string
    {
        do {
            $matricule = 'ADH-'.strtoupper(uniqid());
        } while (Adherent::where('matricule', $matricule)->exists());

        return $matricule;
    }
}
