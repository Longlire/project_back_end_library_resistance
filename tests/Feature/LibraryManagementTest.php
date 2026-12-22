<?php

namespace Tests\Feature;

use App\Models\Adherent;
use App\Models\Categorie;
use App\Models\Ouvrage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LibraryManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'bibliothecaire', string $email = 'staff@bibliotheque.fr'): array
    {
        $user = User::create([
            'nom' => 'Staff',
            'prenom' => 'User',
            'email' => $email,
            'mot_de_passe' => Hash::make('password123'),
            'role' => $role,
            'statut' => 'actif',
        ]);

        return [$user, $user->createToken('test')->plainTextToken];
    }

    private function registerAdherent(string $email = 'adherent@bibliotheque.fr'): array
    {
        $response = $this->postJson('/api/register', [
            'nom' => 'Alami',
            'prenom' => 'Sara',
            'email' => $email,
            'telephone' => '0600000000',
            'adresse' => 'Casablanca',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(201);

        return [$response->json('user'), $response->json('token'), $response->json('user.adherent.id_adherent')];
    }

    private function createOuvrage(string $token, int $copies = 2): array
    {
        $categorie = Categorie::create(['nom_categorie' => 'Informatique', 'description' => 'Test']);

        $response = $this->withToken($token)->postJson('/api/ouvrages', [
            'id_categorie' => $categorie->id_categorie,
            'titre' => 'Clean Code',
            'auteur' => 'Robert C. Martin',
            'isbn' => '978-0132350884',
            'nombre_exemplaires' => $copies,
            'exemplaires_disponibles' => $copies,
        ]);

        $response->assertStatus(201);

        return [$categorie->id_categorie, $response->json('data.id_ouvrage')];
    }

    public function test_role_based_access_control_on_categories_and_ouvrages(): void
    {
        [, $staffToken] = $this->createUser('bibliothecaire');
        [, $adherentToken] = $this->registerAdherent();
        [$categorieId, $ouvrageId] = $this->createOuvrage($staffToken);

        $this->withToken($adherentToken)->getJson('/api/categories')->assertStatus(200);
        $this->withToken($adherentToken)->getJson("/api/categories/{$categorieId}")->assertStatus(200);
        $this->withToken($adherentToken)->getJson('/api/ouvrages')->assertStatus(200);
        $this->withToken($adherentToken)->getJson("/api/ouvrages/{$ouvrageId}")->assertStatus(200);

        $this->withToken($adherentToken)->postJson('/api/categories', ['nom_categorie' => 'Bloque'])->assertStatus(403);
        $this->withToken($adherentToken)->postJson('/api/ouvrages', [
            'id_categorie' => $categorieId,
            'titre' => 'Bloque',
            'auteur' => 'X',
            'nombre_exemplaires' => 1,
            'exemplaires_disponibles' => 1,
        ])->assertStatus(403);
        $this->withToken($adherentToken)->deleteJson("/api/ouvrages/{$ouvrageId}")->assertStatus(403);
        $this->withToken($adherentToken)->getJson('/api/adherents')->assertStatus(403);
    }

    public function test_json_error_responses_for_401_404_and_422(): void
    {
        $this->getJson('/api/prets')
            ->assertStatus(401)
            ->assertJsonPath('message', 'Non authentifié. Veuillez vous connecter.');

        [, $staffToken] = $this->createUser('admin');

        $this->withToken($staffToken)
            ->getJson('/api/ouvrages/999999')
            ->assertStatus(404)
            ->assertJsonPath('message', 'Ressource introuvable.');

        $this->withToken($staffToken)
            ->postJson('/api/categories', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nom_categorie']);
    }

    public function test_inactive_user_token_is_blocked(): void
    {
        [$user, $token] = $this->createUser('admin');
        $user->update(['statut' => 'inactif']);

        $this->withToken($token)->getJson('/api/me')->assertStatus(403);
    }

    public function test_adherents_crud_search_and_delete_protection(): void
    {
        [, $staffToken] = $this->createUser('admin');
        [, $adherentToken, $adherentId] = $this->registerAdherent();

        $create = $this->withToken($staffToken)->postJson('/api/adherents', [
            'nom' => 'Idrissi',
            'prenom' => 'Omar',
            'email' => 'omar@bibliotheque.fr',
            'password' => 'password123',
            'telephone' => '0611111111',
            'adresse' => 'Rabat',
        ]);

        $create->assertStatus(201)
            ->assertJsonPath('data.nom', 'Idrissi')
            ->assertJsonStructure(['data' => ['id_adherent', 'matricule', 'utilisateur' => ['email']]]);

        $newId = $create->json('data.id_adherent');
        $this->assertNotEmpty($create->json('data.matricule'));

        $this->withToken($staffToken)
            ->getJson('/api/adherents?search=omar&statut=actif&per_page=10')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id_adherent', $newId);

        $this->withToken($staffToken)
            ->getJson("/api/adherents/{$newId}")
            ->assertStatus(200)
            ->assertJsonStructure(['data' => ['utilisateur', 'prets', 'reservations']]);

        $this->withToken($staffToken)
            ->patchJson("/api/adherents/{$newId}", ['telephone' => '0699999999', 'statut' => 'suspendu'])
            ->assertStatus(200)
            ->assertJsonPath('data.telephone', '0699999999')
            ->assertJsonPath('data.statut', 'suspendu');

        // Adherent can view/update own profile but not others
        $this->withToken($adherentToken)->getJson("/api/adherents/{$adherentId}")->assertStatus(200);
        $this->withToken($adherentToken)->getJson("/api/adherents/{$newId}")->assertStatus(403);
        $this->withToken($adherentToken)->patchJson("/api/adherents/{$adherentId}", ['telephone' => '0622222222'])->assertStatus(200);
        $this->withToken($adherentToken)->patchJson("/api/adherents/{$adherentId}", ['statut' => 'inactif'])->assertStatus(403);

        // Active loan prevents deletion
        [$categorieId, $ouvrageId] = $this->createOuvrage($staffToken);
        $this->withToken($staffToken)->patchJson("/api/adherents/{$newId}", ['statut' => 'actif'])->assertStatus(200);

        $activePret = $this->withToken($staffToken)->postJson('/api/prets', [
            'id_ouvrage' => $ouvrageId,
            'id_adherent' => $newId,
            'date_retour_prevue' => now()->addDays(5)->toDateString(),
        ]);
        $activePret->assertStatus(201);
        $pretId = $activePret->json('data.id_pret');

        $this->withToken($staffToken)->deleteJson("/api/adherents/{$newId}")->assertStatus(422);

        $this->withToken($staffToken)->postJson("/api/prets/{$pretId}/retour")->assertStatus(200);
        $this->withToken($staffToken)->deleteJson("/api/adherents/{$newId}")->assertStatus(200);
        $this->assertDatabaseMissing('adherents', ['id_adherent' => $newId]);
    }

    public function test_prets_flow_stock_ownership_overdue_and_return(): void
    {
        [, $staffToken] = $this->createUser('bibliothecaire');
        [$adherentUser, $adherentToken, $adherentId] = $this->registerAdherent('sara@bibliotheque.fr');
        [, , $otherAdherentId] = $this->registerAdherent('other@bibliotheque.fr');
        [$categorieId, $ouvrageId] = $this->createOuvrage($staffToken, 2);

        // Adherent cannot create a loan
        $this->withToken($adherentToken)->postJson('/api/prets', [
            'id_ouvrage' => $ouvrageId,
            'id_adherent' => $adherentId,
            'date_retour_prevue' => now()->addDays(5)->toDateString(),
        ])->assertStatus(403);

        $create = $this->withToken($staffToken)->postJson('/api/prets', [
            'id_ouvrage' => $ouvrageId,
            'id_adherent' => $adherentId,
            'date_retour_prevue' => now()->addDays(5)->toDateString(),
        ]);

        $create->assertStatus(201)
            ->assertJsonPath('data.statut', 'en_cours')
            ->assertJsonPath('data.id_bibliothecaire', User::where('role', 'bibliothecaire')->first()->id_utilisateur);

        $pretId = $create->json('data.id_pret');
        $this->assertSame(1, Ouvrage::find($ouvrageId)->exemplaires_disponibles);

        // Duplicate active loan refused
        $this->withToken($staffToken)->postJson('/api/prets', [
            'id_ouvrage' => $ouvrageId,
            'id_adherent' => $adherentId,
            'date_retour_prevue' => now()->addDays(5)->toDateString(),
        ])->assertStatus(422);

        // Adherent sees own loans only
        $this->withToken($adherentToken)
            ->getJson('/api/prets')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_adherent', $adherentId);

        $this->withToken($adherentToken)->getJson("/api/prets/{$pretId}")->assertStatus(200);

        // Another adherent cannot view it
        [, $otherToken] = $this->registerAdherent('other2@bibliotheque.fr');
        $this->withToken($otherToken)->getJson("/api/prets/{$pretId}")->assertStatus(403);

        // Active loan cannot be deleted
        $this->withToken($staffToken)->deleteJson("/api/prets/{$pretId}")->assertStatus(422);

        // Filter by dynamically overdue en_cours
        $this->withToken($staffToken)->patchJson("/api/prets/{$pretId}", [
            'date_emprunt' => now()->subDays(10)->toDateString(),
            'date_retour_prevue' => now()->subDays(2)->toDateString(),
        ])->assertStatus(200);

        $this->withToken($staffToken)
            ->getJson('/api/prets?statut=en_retard')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1);

        // Adherent cannot record return
        $this->withToken($adherentToken)->postJson("/api/prets/{$pretId}/retour")->assertStatus(403);

        $retour = $this->withToken($staffToken)->postJson("/api/prets/{$pretId}/retour");
        $retour->assertStatus(200)
            ->assertJsonPath('data.statut', 'rendu');
        $this->assertSame(2, Ouvrage::find($ouvrageId)->exemplaires_disponibles);

        // Double return refused and stock unchanged
        $this->withToken($staffToken)->postJson("/api/prets/{$pretId}/retour")->assertStatus(422);
        $this->assertSame(2, Ouvrage::find($ouvrageId)->exemplaires_disponibles);

        $this->withToken($staffToken)->deleteJson("/api/prets/{$pretId}")->assertStatus(200);
    }

    public function test_reservations_flow_and_permissions(): void
    {
        [, $staffToken] = $this->createUser('admin');
        [, $adherentToken, $adherentId] = $this->registerAdherent('res@bibliotheque.fr');
        [, , $otherAdherentId] = $this->registerAdherent('res2@bibliotheque.fr');
        [$categorieId, $ouvrageId] = $this->createOuvrage($staffToken, 1);
        $ouvrage2 = $this->withToken($staffToken)->postJson('/api/ouvrages', [
            'id_categorie' => $categorieId,
            'titre' => 'Autre Livre',
            'auteur' => 'Auteur',
            'nombre_exemplaires' => 1,
            'exemplaires_disponibles' => 1,
        ])->assertStatus(201)->json('data.id_ouvrage');

        $create = $this->withToken($adherentToken)->postJson('/api/reservations', [
            'id_ouvrage' => $ouvrageId,
        ]);
        $create->assertStatus(201)
            ->assertJsonPath('data.statut', 'en_attente')
            ->assertJsonPath('data.id_adherent', $adherentId);
        $reservationId = $create->json('data.id_reservation');

        // Duplicate pending reservation
        $this->withToken($adherentToken)->postJson('/api/reservations', [
            'id_ouvrage' => $ouvrageId,
        ])->assertStatus(422);



        // Staff creates a reservation for another adherent
        $staffCreate = $this->withToken($staffToken)->postJson('/api/reservations', [
            'id_ouvrage' => $ouvrage2,
            'id_adherent' => $otherAdherentId,
        ]);
        $staffCreate->assertStatus(201);
        $otherReservationId = $staffCreate->json('data.id_reservation');

        // Ownership checks
        $this->withToken($adherentToken)->getJson("/api/reservations/{$reservationId}")->assertStatus(200);
        $this->withToken($adherentToken)->getJson("/api/reservations/{$otherReservationId}")->assertStatus(403);
        $this->withToken($adherentToken)->patchJson("/api/reservations/{$otherReservationId}/annuler")->assertStatus(403);

        // Adherent list is scoped
        $this->withToken($adherentToken)
            ->getJson('/api/reservations')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_reservation', $reservationId);

        // Adherent can cancel own pending reservation
        $secondOwn = $this->withToken($adherentToken)->postJson('/api/reservations', [
            'id_ouvrage' => $ouvrage2,
        ]);
        $secondOwn->assertStatus(201);
        $secondOwnId = $secondOwn->json('data.id_reservation');

        $this->withToken($adherentToken)
            ->patchJson("/api/reservations/{$secondOwnId}/annuler")
            ->assertStatus(200)
            ->assertJsonPath('data.statut', 'annulee');

        // Adherent cannot confirm
        $this->withToken($adherentToken)->patchJson("/api/reservations/{$reservationId}/confirmer")->assertStatus(403);

        // Staff confirms
        $this->withToken($staffToken)
            ->patchJson("/api/reservations/{$reservationId}/confirmer")
            ->assertStatus(200)
            ->assertJsonPath('data.statut', 'confirmee');

        // Confirmed reservation cannot be cancelled
        $this->withToken($adherentToken)->patchJson("/api/reservations/{$reservationId}/annuler")->assertStatus(422);
    }
}
