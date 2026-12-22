<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Adherent;
use App\Models\Books;
use App\Models\Pret;
use App\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PretController extends Controller
{
    private const ACTIVE_STATUSES = ['en_cours', 'en_retard'];

    private const RETURNED_STATUSES = ['rendu', 'retourne'];

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $search = trim((string) $request->input('search'));
        $statut = $request->input('statut');
        $perPage = max(1, min((int) $request->input('per_page', 10), 100));

        $query = Pret::query()
            ->with(['ouvrage', 'adherent', 'bibliothecaire'])
            ->when($user->role === 'adherent', function ($query) use ($user) {
                $adherentId = $user->adherent?->id_adherent;
                if (! $adherentId) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->where('id_adherent', $adherentId);
                }
            })
            ->when($user->role !== 'adherent' && $request->filled('id_adherent'), function ($query) use ($request) {
                $query->where('id_adherent', $request->input('id_adherent'));
            })
            ->when($request->filled('id_ouvrage'), function ($query) use ($request) {
                $query->where('id_ouvrage', $request->input('id_ouvrage'));
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('remarques', 'like', "%{$search}%")
                        ->orWhereHas('ouvrage', function ($bookQuery) use ($search) {
                            $bookQuery->where('titre', 'like', "%{$search}%")
                                ->orWhere('auteur', 'like', "%{$search}%")
                                ->orWhere('ISBN', 'like', "%{$search}%");
                        })
                        ->orWhereHas('adherent', function ($adherentQuery) use ($search) {
                            $adherentQuery->where('nom', 'like', "%{$search}%")
                                ->orWhere('prenom', 'like', "%{$search}%")
                                ->orWhere('matricule', 'like', "%{$search}%");
                        });
                });
            })
            ->when($statut !== null && $statut !== '', function ($query) use ($statut) {
                if ($statut === 'en_retard') {
                    $query->where(function ($subQuery) {
                        $subQuery->where('statut', 'en_retard')
                            ->orWhere(function ($overdueQuery) {
                                $overdueQuery->where('statut', 'en_cours')
                                    ->whereDate('date_retour_prevue', '<', now()->toDateString());
                            });
                    });
                } else {
                    $query->where('statut', $statut);
                }
            })
            ->orderByDesc('id_pret');

        $prets = $query->paginate($perPage)->withQueryString();

        return response()->json([
            'data' => $prets->items(),
            'meta' => [
                'current_page' => $prets->currentPage(),
                'last_page' => $prets->lastPage(),
                'per_page' => $prets->perPage(),
                'total' => $prets->total(),
                'from' => $prets->firstItem(),
                'to' => $prets->lastItem(),
            ],
            'links' => [
                'first' => $prets->url(1),
                'last' => $prets->url($prets->lastPage()),
                'prev' => $prets->previousPageUrl(),
                'next' => $prets->nextPageUrl(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_ouvrage' => ['required', 'integer', 'exists:books,id'],
            'id_adherent' => ['required', 'integer', 'exists:adherents,id_adherent'],
            'reservation_id' => ['nullable', 'integer', 'exists:reservations,id_reservation'],
            'date_emprunt' => ['nullable', 'date'],
            'date_retour_prevue' => ['nullable', 'date'],
            'duree_jours' => ['nullable', 'integer', 'min:1', 'max:60'],
            'remarques' => ['nullable', 'string', 'max:2000'],
        ], [
            'id_ouvrage.required' => 'The book is required.',
            'id_ouvrage.exists' => 'The selected book is invalid.',
            'id_adherent.required' => 'The member is required.',
            'id_adherent.exists' => 'The selected member is invalid.',
            'duree_jours.min' => 'The loan duration must be at least one day.',
            'duree_jours.max' => 'The loan duration cannot exceed 60 days.',
        ]);

        $reservation = isset($validated['reservation_id'])
            ? Reservation::findOrFail($validated['reservation_id'])
            : null;
        $approvedDays = $validated['duree_jours'] ?? $reservation?->duree_approuvee;
        $dateEmprunt = isset($validated['date_emprunt'])
            ? Carbon::parse($validated['date_emprunt'])
            : now();

        if (isset($validated['date_retour_prevue'])) {
            $dateRetourPrevue = Carbon::parse($validated['date_retour_prevue']);
        } elseif ($approvedDays) {
            $dateRetourPrevue = $dateEmprunt->copy()->addDays((int) $approvedDays);
        } else {
            throw ValidationException::withMessages([
                'date_retour_prevue' => ['Provide a return date or a loan duration.'],
            ]);
        }

        if ($dateRetourPrevue->lt($dateEmprunt)) {
            throw ValidationException::withMessages([
                'date_retour_prevue' => ['The expected return date must be after the loan start date.'],
            ]);
        }

        $pret = DB::transaction(function () use ($request, $validated, $reservation, $dateEmprunt, $dateRetourPrevue) {
            $adherent = Adherent::with('utilisateur')
                ->whereKey($validated['id_adherent'])
                ->lockForUpdate()
                ->firstOrFail();
            $this->ensureAdherentIsActive($adherent);

            $book = Books::whereKey($validated['id_ouvrage'])->lockForUpdate()->firstOrFail();

            if (Pret::where('id_ouvrage', $book->id)->whereIn('statut', self::ACTIVE_STATUSES)->exists()) {
                throw ValidationException::withMessages([
                    'id_ouvrage' => ['This book is already on loan.'],
                ]);
            }

            if (Pret::where('id_ouvrage', $book->id)
                ->where('id_adherent', $adherent->id_adherent)
                ->whereIn('statut', self::ACTIVE_STATUSES)
                ->exists()) {
                throw ValidationException::withMessages([
                    'id_ouvrage' => ['This member already has an active loan for this book.'],
                ]);
            }

            if ($reservation) {
                $reservation = Reservation::whereKey($reservation->id_reservation)->lockForUpdate()->firstOrFail();
                if ($reservation->statut !== 'confirmee' || $reservation->id_pret) {
                    throw ValidationException::withMessages([
                        'reservation_id' => ['This reservation is not ready to be issued.'],
                    ]);
                }

                if ((int) $reservation->id_ouvrage !== (int) $book->id || (int) $reservation->id_adherent !== (int) $adherent->id_adherent) {
                    throw ValidationException::withMessages([
                        'reservation_id' => ['The reservation does not match this book and member.'],
                    ]);
                }
            }

            $pret = Pret::create([
                'id_ouvrage' => $book->id,
                'id_adherent' => $adherent->id_adherent,
                'id_bibliothecaire' => $request->user()->id_utilisateur,
                'date_emprunt' => $dateEmprunt->toDateString(),
                'date_retour_prevue' => $dateRetourPrevue->toDateString(),
                'date_retour_effective' => null,
                'statut' => 'en_cours',
                'remarques' => $validated['remarques'] ?? null,
            ]);

            if ($reservation) {
                $reservation->update([
                    'id_pret' => $pret->id_pret,
                    'statut' => 'completee',
                ]);
            }

            return $pret;
        });

        return response()->json([
            'message' => 'The loan has been issued successfully.',
            'data' => $pret->load(['ouvrage', 'adherent', 'bibliothecaire']),
        ], 201);
    }

    public function show(Request $request, Pret $pret): JsonResponse
    {
        $user = $request->user();

        if ($user->role === 'adherent') {
            $ownAdherentId = $user->adherent?->id_adherent;
            if (! $ownAdherentId || (int) $ownAdherentId !== (int) $pret->id_adherent) {
                return response()->json([
                    'message' => 'You can only view your own loans.',
                ], 403);
            }
        }

        return response()->json([
            'data' => $pret->load(['ouvrage', 'adherent', 'bibliothecaire']),
        ]);
    }

    public function update(Request $request, Pret $pret): JsonResponse
    {
        $validated = $request->validate([
            'date_emprunt' => ['sometimes', 'date'],
            'date_retour_prevue' => ['sometimes', 'date'],
            'date_retour_effective' => ['sometimes', 'nullable', 'date'],
            'statut' => ['sometimes', Rule::in(['en_cours', 'en_retard', 'rendu', 'retourne'])],
            'remarques' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);

        $pret = DB::transaction(function () use ($pret, $validated) {
            $lockedPret = Pret::whereKey($pret->id_pret)->lockForUpdate()->firstOrFail();
            $effectiveEmprunt = isset($validated['date_emprunt'])
                ? Carbon::parse($validated['date_emprunt'])
                : Carbon::parse($lockedPret->date_emprunt);
            $effectivePrevue = isset($validated['date_retour_prevue'])
                ? Carbon::parse($validated['date_retour_prevue'])
                : Carbon::parse($lockedPret->date_retour_prevue);

            if ($effectivePrevue->lt($effectiveEmprunt)) {
                throw ValidationException::withMessages([
                    'date_retour_prevue' => ['The expected return date must be after the loan start date.'],
                ]);
            }

            $oldWasReturned = in_array($lockedPret->statut, self::RETURNED_STATUSES, true)
                || $lockedPret->date_retour_effective !== null;
            $newStatut = $validated['statut'] ?? $lockedPret->statut;
            $newIsReturned = in_array($newStatut, self::RETURNED_STATUSES, true);

            $updates = $validated;
            if (! $oldWasReturned && $newIsReturned) {
                $updates['date_retour_effective'] = isset($validated['date_retour_effective'])
                    ? Carbon::parse($validated['date_retour_effective'])->toDateString()
                    : now()->toDateString();
            } elseif ($oldWasReturned && ! $newIsReturned) {
                $updates['date_retour_effective'] = null;
            }

            $updates['date_emprunt'] = $effectiveEmprunt->toDateString();
            $updates['date_retour_prevue'] = $effectivePrevue->toDateString();
            if (! empty($updates['date_retour_effective'])) {
                $updates['date_retour_effective'] = Carbon::parse($updates['date_retour_effective'])->toDateString();
            }

            $lockedPret->update($updates);

            return $lockedPret->fresh();
        });

        return response()->json([
            'message' => 'The loan has been updated.',
            'data' => $pret->load(['ouvrage', 'adherent', 'bibliothecaire']),
        ]);
    }

    public function retour(Request $request, Pret $pret): JsonResponse
    {
        $validated = $request->validate([
            'date_retour_effective' => ['nullable', 'date'],
            'remarques' => ['nullable', 'string', 'max:2000'],
        ]);

        $pret = DB::transaction(function () use ($pret, $validated) {
            $lockedPret = Pret::whereKey($pret->id_pret)->lockForUpdate()->firstOrFail();
            $alreadyReturned = in_array($lockedPret->statut, self::RETURNED_STATUSES, true)
                || $lockedPret->date_retour_effective !== null;

            if ($alreadyReturned) {
                throw ValidationException::withMessages([
                    'statut' => ['This loan has already been returned.'],
                ]);
            }

            $updates = [
                'statut' => 'rendu',
                'date_retour_effective' => isset($validated['date_retour_effective'])
                    ? Carbon::parse($validated['date_retour_effective'])->toDateString()
                    : now()->toDateString(),
            ];

            if (array_key_exists('remarques', $validated)) {
                $updates['remarques'] = $validated['remarques'];
            }

            $lockedPret->update($updates);

            return $lockedPret->fresh();
        });

        return response()->json([
            'message' => 'The return has been recorded.',
            'data' => $pret->load(['ouvrage', 'adherent', 'bibliothecaire']),
        ]);
    }

    public function destroy(Pret $pret): JsonResponse
    {
        if (in_array($pret->statut, self::ACTIVE_STATUSES, true)) {
            return response()->json([
                'message' => 'This loan cannot be deleted while it is active.',
            ], 422);
        }

        $pret->delete();

        return response()->json([
            'message' => 'The loan has been deleted.',
        ]);
    }

    private function ensureAdherentIsActive(Adherent $adherent): void
    {
        if ($adherent->statut !== 'actif') {
            throw ValidationException::withMessages([
                'id_adherent' => ['This member is not active.'],
            ]);
        }

        if ($adherent->utilisateur && $adherent->utilisateur->statut !== 'actif') {
            throw ValidationException::withMessages([
                'id_adherent' => ['The member’s account is not active.'],
            ]);
        }

        if ($adherent->date_expiration && Carbon::parse($adherent->date_expiration)->endOfDay()->isPast()) {
            throw ValidationException::withMessages([
                'id_adherent' => ['The member’s subscription has expired.'],
            ]);
        }
    }
}
