<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Adherent;
use App\Models\Pret;
use App\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReservationController extends Controller
{
    private const ACTIVE_STATUSES = ['en_attente', 'confirmee'];

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $statut = $request->input('statut');
        $search = trim((string) $request->input('search'));
        $perPage = max(1, min((int) $request->input('per_page', 10), 100));

        $query = Reservation::query()
            ->with(['ouvrage', 'adherent', 'pret'])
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
            ->when($statut !== null && $statut !== '', function ($query) use ($statut) {
                $query->where('statut', $statut);
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->whereHas('ouvrage', function ($bookQuery) use ($search) {
                        $bookQuery->where('titre', 'like', "%{$search}%")
                            ->orWhere('auteur', 'like', "%{$search}%");
                    })->orWhereHas('adherent', function ($adherentQuery) use ($search) {
                        $adherentQuery->where('nom', 'like', "%{$search}%")
                            ->orWhere('prenom', 'like', "%{$search}%")
                            ->orWhere('matricule', 'like', "%{$search}%");
                    });
                });
            })
            ->orderByDesc('id_reservation');

        $reservations = $query->paginate($perPage)->withQueryString();

        return response()->json([
            'data' => $reservations->items(),
            'meta' => [
                'current_page' => $reservations->currentPage(),
                'last_page' => $reservations->lastPage(),
                'per_page' => $reservations->perPage(),
                'total' => $reservations->total(),
                'from' => $reservations->firstItem(),
                'to' => $reservations->lastItem(),
            ],
            'links' => [
                'first' => $reservations->url(1),
                'last' => $reservations->url($reservations->lastPage()),
                'prev' => $reservations->previousPageUrl(),
                'next' => $reservations->nextPageUrl(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        $rules = [
            'id_ouvrage' => ['required', 'integer', 'exists:books,id'],
            'duree_demandee' => ['required', 'integer', 'min:1', 'max:60'],
            'date_reservation' => ['nullable', 'date'],
        ];

        if ($user->role === 'adherent') {
            $rules['id_adherent'] = ['nullable', 'integer'];
        } else {
            $rules['id_adherent'] = ['required', 'integer', 'exists:adherents,id_adherent'];
        }

        $validated = $request->validate($rules, [
            'id_ouvrage.required' => 'The book is required.',
            'id_ouvrage.exists' => 'The selected book is invalid.',
            'duree_demandee.required' => 'Please choose the number of days you are requesting.',
            'duree_demandee.min' => 'The requested duration must be at least one day.',
            'duree_demandee.max' => 'You may request up to 60 days.',
            'id_adherent.required' => 'The member is required.',
            'id_adherent.exists' => 'The selected member is invalid.',
        ]);

        if ($user->role === 'adherent') {
            $adherentId = $user->adherent?->id_adherent;
            if (! $adherentId) {
                return response()->json([
                    'message' => 'No member profile is associated with your account.',
                ], 403);
            }
        } else {
            $adherentId = (int) $validated['id_adherent'];
        }

        $adherent = Adherent::with('utilisateur')->findOrFail($adherentId);
        $this->ensureAdherentIsActive($adherent);

        $bookId = (int) $validated['id_ouvrage'];

        if (Pret::where('id_ouvrage', $bookId)->whereIn('statut', ['en_cours', 'en_retard'])->exists()) {
            throw ValidationException::withMessages([
                'id_ouvrage' => ['This book is already borrowed.'],
            ]);
        }

        if (Reservation::where('id_ouvrage', $bookId)
            ->where('id_adherent', $adherent->id_adherent)
            ->whereIn('statut', self::ACTIVE_STATUSES)
            ->exists()) {
            throw ValidationException::withMessages([
                'id_ouvrage' => ['You already have an active reservation for this book.'],
            ]);
        }

        if (Reservation::where('id_ouvrage', $bookId)->whereIn('statut', self::ACTIVE_STATUSES)->exists()) {
            throw ValidationException::withMessages([
                'id_ouvrage' => ['This book is already reserved.'],
            ]);
        }

        $reservation = Reservation::create([
            'id_ouvrage' => $bookId,
            'id_adherent' => $adherent->id_adherent,
            'duree_demandee' => (int) $validated['duree_demandee'],
            'date_reservation' => isset($validated['date_reservation'])
                ? Carbon::parse($validated['date_reservation'])->toDateTimeString()
                : now()->toDateTimeString(),
            'statut' => 'en_attente',
        ]);

        return response()->json([
            'message' => 'Your reservation request has been sent for staff review.',
            'data' => $reservation->load(['ouvrage', 'adherent', 'pret']),
        ], 201);
    }

    public function show(Request $request, Reservation $reservation): JsonResponse
    {
        $user = $request->user();

        if ($user->role === 'adherent') {
            $ownAdherentId = $user->adherent?->id_adherent;
            if (! $ownAdherentId || (int) $ownAdherentId !== (int) $reservation->id_adherent) {
                return response()->json([
                    'message' => 'You can only view your own reservations.',
                ], 403);
            }
        }

        return response()->json([
            'data' => $reservation->load(['ouvrage', 'adherent', 'pret']),
        ]);
    }

    public function annuler(Request $request, Reservation $reservation): JsonResponse
    {
        $user = $request->user();

        if ($user->role === 'adherent') {
            $ownAdherentId = $user->adherent?->id_adherent;
            if (! $ownAdherentId || (int) $ownAdherentId !== (int) $reservation->id_adherent) {
                return response()->json([
                    'message' => 'You can only cancel your own reservations.',
                ], 403);
            }
        }

        if ($reservation->statut !== 'en_attente') {
            return response()->json([
                'message' => 'Only a pending reservation can be cancelled or rejected.',
            ], 422);
        }

        $validated = $request->validate([
            'reponse_staff' => ['nullable', 'string', 'max:2000'],
        ]);

        $reservation->update([
            'statut' => 'annulee',
            'reponse_staff' => $validated['reponse_staff'] ?? null,
            'date_reponse' => now(),
        ]);

        return response()->json([
            'message' => 'The reservation has been cancelled.',
            'data' => $reservation->fresh()->load(['ouvrage', 'adherent', 'pret']),
        ]);
    }

    public function confirmer(Request $request, Reservation $reservation): JsonResponse
    {
        if ($reservation->statut !== 'en_attente') {
            return response()->json([
                'message' => 'Only a pending reservation can be approved.',
            ], 422);
        }

        $validated = $request->validate([
            'duree_approuvee' => ['required', 'integer', 'min:1', 'max:60'],
            'reponse_staff' => ['nullable', 'string', 'max:2000'],
        ], [
            'duree_approuvee.required' => 'Enter the number of days you are approving.',
            'duree_approuvee.min' => 'The approved duration must be at least one day.',
            'duree_approuvee.max' => 'The approved duration cannot exceed 60 days.',
        ]);

        if (Pret::where('id_ouvrage', $reservation->id_ouvrage)->whereIn('statut', ['en_cours', 'en_retard'])->exists()) {
            throw ValidationException::withMessages([
                'id_ouvrage' => ['This book has already been issued to another member.'],
            ]);
        }

        $reservation->update([
            'statut' => 'confirmee',
            'duree_approuvee' => (int) $validated['duree_approuvee'],
            'reponse_staff' => $validated['reponse_staff'] ?? null,
            'date_reponse' => now(),
        ]);

        return response()->json([
            'message' => 'The reservation has been approved.',
            'data' => $reservation->fresh()->load(['ouvrage', 'adherent', 'pret']),
        ]);
    }

    public function destroy(Request $request, Reservation $reservation): JsonResponse
    {
        return $this->annuler($request, $reservation);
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
