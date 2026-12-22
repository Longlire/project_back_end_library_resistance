<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Ouvrage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiEndpointsTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_requests_return_json_401(): void
    {
        $this->get('/api/categories')
            ->assertStatus(401)
            ->assertJsonStructure(['message']);

        $this->get('/api/ouvrages')
            ->assertStatus(401)
            ->assertJsonStructure(['message']);
    }

    public function test_auth_register_login_me_and_logout_flow(): void
    {
        $registerResponse = $this->postJson('/api/register', [
            'nom' => 'Alami',
            'prenom' => 'Youssef',
            'email' => 'youssef@bibliotheque.fr',
            'telephone' => '0600000000',
            'adresse' => 'Rabat',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $registerResponse->assertStatus(201)
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.email', 'youssef@bibliotheque.fr')
            ->assertJsonPath('user.adherent.nom', 'Alami');

        $token = $registerResponse->json('token');

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertStatus(200)
            ->assertJsonPath('user.email', 'youssef@bibliotheque.fr');

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertStatus(200);

        $this->postJson('/api/login', [
            'email' => 'youssef@bibliotheque.fr',
            'password' => 'wrong-password',
        ])->assertStatus(401);

        $this->postJson('/api/login', [
            'email' => 'youssef@bibliotheque.fr',
            'password' => 'secret123',
        ])->assertStatus(200)
            ->assertJsonStructure(['token', 'token_type', 'user']);
    }

    public function test_categories_and_ouvrages_crud_search_and_validation(): void
    {
        $staff = User::create([
            'nom' => 'Bennani',
            'prenom' => 'Nadia',
            'email' => 'nadia@bibliotheque.fr',
            'mot_de_passe' => Hash::make('secret123'),
            'role' => 'bibliothecaire',
            'statut' => 'actif',
        ]);
        $token = $staff->createToken('test')->plainTextToken;

        $catResponse = $this->withToken($token)->postJson('/api/categories', [
            'nom_categorie' => 'Informatique',
            'description' => 'Génie logiciel',
        ]);
        $catResponse->assertStatus(201)
            ->assertJsonPath('data.nom_categorie', 'Informatique');

        $catId = $catResponse->json('data.id_categorie');

        $this->withToken($token)
            ->getJson('/api/categories?search=Info')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_categorie', $catId);

        $this->withToken($token)
            ->patchJson("/api/categories/{$catId}", [
                'description' => 'Architecture et systèmes',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.description', 'Architecture et systèmes');

        // Invalid exemplaires_disponibles > nombre_exemplaires
        $this->withToken($token)
            ->postJson('/api/ouvrages', [
                'id_categorie' => $catId,
                'titre' => 'Clean Code',
                'auteur' => 'Robert C. Martin',
                'nombre_exemplaires' => 2,
                'exemplaires_disponibles' => 5,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['exemplaires_disponibles']);

        $ouvrageResponse = $this->withToken($token)->postJson('/api/ouvrages', [
            'id_categorie' => $catId,
            'titre' => 'Clean Code',
            'auteur' => 'Robert C. Martin',
            'isbn' => '978-0132350884',
            'editeur' => 'Prentice Hall',
            'annee_publication' => 2008,
            'nombre_exemplaires' => 3,
            'exemplaires_disponibles' => 2,
        ]);
        $ouvrageResponse->assertStatus(201)
            ->assertJsonPath('data.titre', 'Clean Code')
            ->assertJsonPath('data.categorie.nom_categorie', 'Informatique');

        $ouvrageId = $ouvrageResponse->json('data.id_ouvrage');

        $this->withToken($token)
            ->getJson("/api/ouvrages?search=Clean&id_categorie={$catId}")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonStructure(['data', 'meta' => ['current_page', 'last_page', 'per_page', 'total'], 'links']);

        // Cannot delete category while it has ouvrages
        $this->withToken($token)
            ->deleteJson("/api/categories/{$catId}")
            ->assertStatus(422);

        $this->withToken($token)
            ->putJson("/api/ouvrages/{$ouvrageId}", [
                'id_categorie' => $catId,
                'titre' => 'Clean Architecture',
                'auteur' => 'Robert C. Martin',
                'isbn' => '978-0134494166',
                'editeur' => 'Prentice Hall',
                'annee_publication' => 2017,
                'nombre_exemplaires' => 4,
                'exemplaires_disponibles' => 4,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.titre', 'Clean Architecture');

        $this->withToken($token)
            ->getJson('/api/dashboard')
            ->assertStatus(200)
            ->assertJsonPath('stats.ouvrages', 1);

        $this->withToken($token)
            ->deleteJson("/api/ouvrages/{$ouvrageId}")
            ->assertStatus(200);

        $this->withToken($token)
            ->deleteJson("/api/categories/{$catId}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('ouvrages', ['id_ouvrage' => $ouvrageId]);
        $this->assertDatabaseMissing('categories', ['id_categorie' => $catId]);
    }
}
