<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Adherent;
use App\Models\Ouvrage;
use App\Models\Pret;
use App\Models\Reservation;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $stats = [
            'ouvrages' => Ouvrage::count(),
            'adherents' => Adherent::count(),
            'prets_en_cours' => Pret::where('statut', 'en_cours')->count(),
            'prets_en_retard' => Pret::where(function ($query) {
                $query->where('statut', 'en_retard')
                    ->orWhere(function ($subQuery) {
                        $subQuery->where('statut', 'en_cours')
                            ->whereDate('date_retour_prevue', '<', now()->toDateString());
                    });
            })->count(),
            'reservations' => Reservation::where('statut', 'en_attente')->count(),
        ];

        $ouvrages = Ouvrage::with('categorie')
            ->orderBy('id_ouvrage', 'desc')
            ->limit(10)
            ->get();

        return response()->json([
            'stats' => $stats,
            'ouvrages' => $ouvrages,
        ]);
    }
}
