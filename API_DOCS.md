# API Documentation — Gestion de Bibliothèque (`Bibliothèque 3IIR`)

Backend REST API built with **Laravel 12** and **Laravel Sanctum** for the React JS frontend.

---

## 1. Base URL & CORS

- **Local API Base URL**: `http://localhost:8000/api` (or `http://127.0.0.1:8000/api` via `php artisan serve`, or your XAMPP virtual host `/api`)
- **CORS Allowed Origins** (`config/cors.php`):
  - `http://localhost:5173` / `http://127.0.0.1:5173` (Vite)
  - `http://localhost:3000` / `http://127.0.0.1:3000` (Create React App / Next)
  - Plus `FRONTEND_URL` from `.env` if set.
- **Required Headers**:
  ```http
  Accept: application/json
  Content-Type: application/json
  ```
- **Authenticated Endpoints Header**:
  ```http
  Authorization: Bearer <token>
  ```

### Example Axios Client (`src/api/client.js`)
```js
import axios from 'axios';

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000/api',
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
});

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('auth_token');
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

export default api;
```

---

## 2. Database Schema Field Reference (French Column Names)

### `utilisateurs` (`User`)
- `id_utilisateur` (integer, primary key)
- `nom` (string)
- `prenom` (string)
- `email` (string, unique)
- `role` (string: `"adherent"`, `"bibliothecaire"`, `"admin"`)
- `statut` (string: `"actif"`, `"inactif"`)
- `date_creation`, `date_modification` (timestamps)

### `adherents` (`Adherent`)
- `id_adherent` (integer, primary key)
- `id_utilisateur` (integer, foreign key)
- `matricule` (string, unique, auto-generated `ADH-...`)
- `nom`, `prenom`, `telephone`, `adresse`
- `date_inscription`, `date_expiration` (YYYY-MM-DD)
- `statut` (string)

### `categories` (`Categorie`)
- `id_categorie` (integer, primary key)
- `nom_categorie` (string, unique, max 255)
- `description` (string|null, max 1000)
- `ouvrages_count` (integer, included on list/detail/create/update responses)

### `ouvrages` (`Ouvrage`)
- `id_ouvrage` (integer, primary key)
- `id_categorie` (integer, foreign key -> `categories.id_categorie`)
- `titre` (string, max 255)
- `auteur` (string, max 255)
- `isbn` (string|null, unique, max 50)
- `editeur` (string|null, max 255)
- `annee_publication` (integer|null, `1000` to current year)
- `nombre_exemplaires` (integer, `>= 0`)
- `exemplaires_disponibles` (integer, `0 <= exemplaires_disponibles <= nombre_exemplaires`)
- `date_ajout` (timestamp)
- `categorie` (nested `Categorie` object when eager-loaded)

---

## 3. Authentication Endpoints

### `POST /api/register`
Creates a new `utilisateurs` account (`role: "adherent"`) and linked `adherents` record, returning a Sanctum Bearer token.

**Request Body:**
```json
{
  "nom": "El Amrani",
  "prenom": "Sara",
  "email": "sara@bibliotheque.fr",
  "telephone": "0612345678",
  "adresse": "12 Rue des Sciences, Casablanca",
  "password": "password123",
  "password_confirmation": "password123"
}
```

**Success (`201 Created`):**
```json
{
  "message": "Votre compte adhérent a été créé avec succès.",
  "token": "1|abcdefghijklmnopqrstuvwxyz",
  "token_type": "Bearer",
  "user": {
    "id_utilisateur": 1,
    "nom": "El Amrani",
    "prenom": "Sara",
    "email": "sara@bibliotheque.fr",
    "role": "adherent",
    "statut": "actif",
    "date_creation": "2026-12-15T12:45:00.000000Z",
    "date_modification": "2026-12-15T12:45:00.000000Z",
    "adherent": {
      "id_adherent": 1,
      "id_utilisateur": 1,
      "matricule": "ADH-675EC12345",
      "nom": "El Amrani",
      "prenom": "Sara",
      "telephone": "0612345678",
      "adresse": "12 Rue des Sciences, Casablanca",
      "date_inscription": "2026-12-15",
      "date_expiration": "2027-12-15",
      "statut": "actif"
    }
  }
}
```

**Validation Error (`422 Unprocessable Entity`):**
```json
{
  "message": "Cette adresse e-mail est déjà utilisée.",
  "errors": {
    "email": ["Cette adresse e-mail est déjà utilisée."]
  }
}
```

---

### `POST /api/login`
Authenticates an active user and issues a Sanctum Bearer token.

**Request Body:**
```json
{
  "email": "sara@bibliotheque.fr",
  "password": "password123"
}
```

**Success (`200 OK`):**
```json
{
  "message": "Connexion réussie.",
  "token": "2|abcdefghijklmnopqrstuvwxyz",
  "token_type": "Bearer",
  "user": {
    "id_utilisateur": 1,
    "nom": "El Amrani",
    "prenom": "Sara",
    "email": "sara@bibliotheque.fr",
    "role": "adherent",
    "statut": "actif",
    "adherent": {
      "id_adherent": 1,
      "matricule": "ADH-675EC12345"
    }
  }
}
```

**Invalid Credentials (`401 Unauthorized`):**
```json
{
  "message": "Adresse e-mail ou mot de passe incorrect."
}
```

**Inactive Account (`403 Forbidden`):**
```json
{
  "message": "Votre compte est inactif. Contactez l’administrateur."
}
```

---

### `GET /api/me` *(Auth Required)*
Returns the currently authenticated user and their `adherent` profile.

**Success (`200 OK`):**
```json
{
  "user": {
    "id_utilisateur": 1,
    "nom": "El Amrani",
    "prenom": "Sara",
    "email": "sara@bibliotheque.fr",
    "role": "adherent",
    "statut": "actif",
    "adherent": {
      "id_adherent": 1,
      "matricule": "ADH-675EC12345"
    }
  }
}
```

---

### `POST /api/logout` *(Auth Required)*
Revokes the current Bearer token.

**Success (`200 OK`):**
```json
{
  "message": "Vous avez été déconnecté."
}
```

---

## 4. Dashboard Endpoint *(Auth Required)*

### `GET /api/dashboard`
Returns summary counts and the 10 most recent ouvrages.

**Success (`200 OK`):**
```json
{
  "stats": {
    "ouvrages": 24,
    "adherents": 18,
    "prets_en_cours": 6,
    "prets_en_retard": 1,
    "reservations": 3
  },
  "ouvrages": [
    {
      "id_ouvrage": 10,
      "titre": "Clean Code",
      "auteur": "Robert C. Martin",
      "isbn": "978-0132350884",
      "editeur": "Prentice Hall",
      "annee_publication": 2008,
      "id_categorie": 1,
      "nombre_exemplaires": 4,
      "exemplaires_disponibles": 3,
      "date_ajout": "2026-12-15T10:00:00.000000Z",
      "categorie": {
        "id_categorie": 1,
        "nom_categorie": "Informatique",
        "description": "Génie logiciel et architecture"
      }
    }
  ]
}
```

---

## 5. Categories Endpoints *(Auth Required)*

### `GET /api/categories`
Lists categories ordered by `id_categorie` descending, including `ouvrages_count`.

- **Query Params**:
  - `search` *(optional string)*: searches `nom_categorie` and `description`.
  - `per_page` *(optional integer, 1–100)*: if provided, returns paginated `{ data, meta }`. If omitted, returns `{ data }` with all matching categories.

**Success (`200 OK`):**
```json
{
  "data": [
    {
      "id_categorie": 1,
      "nom_categorie": "Informatique",
      "description": "Programmation, réseaux et bases de données",
      "ouvrages_count": 5
    }
  ]
}
```

---

### `GET /api/categories/{id_categorie}`
Returns a single category (`404` if not found).

**Success (`200 OK`):**
```json
{
  "data": {
    "id_categorie": 1,
    "nom_categorie": "Informatique",
    "description": "Programmation, réseaux et bases de données",
    "ouvrages_count": 5
  }
}
```

---

### `POST /api/categories`
Creates a new category.

**Request Body:**
```json
{
  "nom_categorie": "Informatique",
  "description": "Programmation, réseaux et bases de données"
}
```

**Success (`201 Created`):**
```json
{
  "message": "La catégorie a été ajoutée avec succès.",
  "data": {
    "id_categorie": 1,
    "nom_categorie": "Informatique",
    "description": "Programmation, réseaux et bases de données",
    "ouvrages_count": 0
  }
}
```

**Validation Error (`422 Unprocessable Entity`):**
```json
{
  "message": "Le nom de la catégorie est obligatoire.",
  "errors": {
    "nom_categorie": ["Le nom de la catégorie est obligatoire."]
  }
}
```

---

### `PUT / PATCH /api/categories/{id_categorie}`
Updates an existing category (`PATCH` supports partial updates).

**Request Body:**
```json
{
  "nom_categorie": "Informatique & IA",
  "description": "Systèmes distribués et intelligence artificielle"
}
```

**Success (`200 OK`):**
```json
{
  "message": "La catégorie a été modifiée avec succès.",
  "data": {
    "id_categorie": 1,
    "nom_categorie": "Informatique & IA",
    "description": "Systèmes distribués et intelligence artificielle",
    "ouvrages_count": 5
  }
}
```

---

### `DELETE /api/categories/{id_categorie}`
Deletes a category if it has no associated ouvrages.

**Success (`200 OK`):**
```json
{
  "message": "La catégorie a été supprimée avec succès."
}
```

**Conflict Error (`422 Unprocessable Entity`):**
```json
{
  "message": "Impossible de supprimer cette catégorie car elle contient des ouvrages."
}
```

---

## 6. Ouvrages Endpoints *(Auth Required)*

### `GET /api/ouvrages`
Lists ouvrages with category relation and pagination metadata.

- **Query Params**:
  - `search` *(optional string)*: searches `titre`, `auteur`, and `isbn`.
  - `id_categorie` *(optional integer)*: filters by category ID.
  - `page` *(optional integer)*: page number (default `1`).
  - `per_page` *(optional integer, 1–100)*: items per page (default `10`).

**Success (`200 OK`):**
```json
{
  "data": [
    {
      "id_ouvrage": 10,
      "titre": "Clean Code",
      "auteur": "Robert C. Martin",
      "isbn": "978-0132350884",
      "editeur": "Prentice Hall",
      "annee_publication": 2008,
      "id_categorie": 1,
      "nombre_exemplaires": 4,
      "exemplaires_disponibles": 3,
      "date_ajout": "2026-12-15T10:00:00.000000Z",
      "categorie": {
        "id_categorie": 1,
        "nom_categorie": "Informatique",
        "description": "Programmation, réseaux et bases de données"
      }
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 10,
    "total": 1,
    "from": 1,
    "to": 1
  },
  "links": {
    "first": "http://127.0.0.1:8000/api/ouvrages?page=1",
    "last": "http://127.0.0.1:8000/api/ouvrages?page=1",
    "prev": null,
    "next": null
  }
}
```

---

### `GET /api/ouvrages/{id_ouvrage}`
Returns a single ouvrage with its `categorie` (`404` if not found).

**Success (`200 OK`):**
```json
{
  "data": {
    "id_ouvrage": 10,
    "titre": "Clean Code",
    "auteur": "Robert C. Martin",
    "isbn": "978-0132350884",
    "editeur": "Prentice Hall",
    "annee_publication": 2008,
    "id_categorie": 1,
    "nombre_exemplaires": 4,
    "exemplaires_disponibles": 3,
    "date_ajout": "2026-12-15T10:00:00.000000Z",
    "categorie": {
      "id_categorie": 1,
      "nom_categorie": "Informatique",
      "description": "Programmation, réseaux et bases de données"
    }
  }
}
```

---

### `POST /api/ouvrages`
Creates a new ouvrage.

**Request Body:**
```json
{
  "id_categorie": 1,
  "titre": "Clean Code",
  "auteur": "Robert C. Martin",
  "isbn": "978-0132350884",
  "editeur": "Prentice Hall",
  "annee_publication": 2008,
  "nombre_exemplaires": 4,
  "exemplaires_disponibles": 4
}
```

**Success (`201 Created`):**
```json
{
  "message": "L’ouvrage a été ajouté avec succès.",
  "data": {
    "id_ouvrage": 10,
    "titre": "Clean Code",
    "auteur": "Robert C. Martin",
    "isbn": "978-0132350884",
    "editeur": "Prentice Hall",
    "annee_publication": 2008,
    "id_categorie": 1,
    "nombre_exemplaires": 4,
    "exemplaires_disponibles": 4,
    "date_ajout": "2026-12-15T10:00:00.000000Z",
    "categorie": {
      "id_categorie": 1,
      "nom_categorie": "Informatique",
      "description": "Programmation, réseaux et bases de données"
    }
  }
}
```

**Validation Error (`422 Unprocessable Entity`):**
```json
{
  "message": "Les exemplaires disponibles ne peuvent pas dépasser le nombre total d’exemplaires.",
  "errors": {
    "exemplaires_disponibles": [
      "Les exemplaires disponibles ne peuvent pas dépasser le nombre total d’exemplaires."
    ]
  }
}
```

---

### `PUT / PATCH /api/ouvrages/{id_ouvrage}`
Updates an ouvrage (`PATCH` supports partial updates).

**Request Body:**
```json
{
  "id_categorie": 1,
  "titre": "Clean Code (2nd Edition)",
  "auteur": "Robert C. Martin",
  "isbn": "978-0132350884",
  "editeur": "Prentice Hall",
  "annee_publication": 2008,
  "nombre_exemplaires": 5,
  "exemplaires_disponibles": 4
}
```

**Success (`200 OK`):**
```json
{
  "message": "L’ouvrage a été modifié avec succès.",
  "data": {
    "id_ouvrage": 10,
    "titre": "Clean Code (2nd Edition)",
    "auteur": "Robert C. Martin",
    "isbn": "978-0132350884",
    "editeur": "Prentice Hall",
    "annee_publication": 2008,
    "id_categorie": 1,
    "nombre_exemplaires": 5,
    "exemplaires_disponibles": 4,
    "date_ajout": "2026-12-15T10:00:00.000000Z",
    "categorie": {
      "id_categorie": 1,
      "nom_categorie": "Informatique",
      "description": "Programmation, réseaux et bases de données"
    }
  }
}
```

---

### `DELETE /api/ouvrages/{id_ouvrage}`
Deletes an ouvrage if it has no active/overdue loans (`statut` in `['en_cours', 'en_retard']`).

**Success (`200 OK`):**
```json
{
  "message": "L’ouvrage a été supprimé avec succès."
}
```

**Conflict Error (`422 Unprocessable Entity`):**
```json
{
  "message": "Impossible de supprimer cet ouvrage car des prêts sont encore en cours."
}
```

---

## 7. Roles & Authorization Matrix

All routes except `POST /api/register` and `POST /api/login` require:
- Header `Authorization: Bearer <token>` (Sanctum)
- The authenticated user's `statut` must be `"actif"` (otherwise `403`).

Roles stored in `utilisateurs.role`: `"adherent"`, `"bibliothecaire"`, `"admin"`.

| Endpoint / Action | `adherent` | `bibliothecaire` / `admin` |
|---|---|---|
| `GET /api/me`, `POST /api/logout`, `GET /api/dashboard` | ✅ | ✅ |
| `GET /api/categories`, `GET /api/categories/{id}` | ✅ (read-only) | ✅ |
| `POST/PUT/PATCH/DELETE /api/categories...` | ❌ `403` | ✅ |
| `GET /api/ouvrages`, `GET /api/ouvrages/{id}` | ✅ (read-only) | ✅ |
| `POST/PUT/PATCH/DELETE /api/ouvrages...` | ❌ `403` | ✅ |
| `GET/POST/DELETE /api/adherents...` | ❌ `403` (list/create/delete) | ✅ |
| `GET/PATCH/PUT /api/adherents/{id}` | Own profile only; restricted fields | Any adherent |
| `GET /api/prets` | Own loans only | All loans |
| `GET /api/prets/{id}` | Own loan only | Any loan |
| `POST/PUT/PATCH/DELETE /api/prets...`, `.../retour` | ❌ `403` | ✅ |
| `GET /api/reservations`, `GET /api/reservations/{id}` | Own only | All |
| `POST /api/reservations` | Own `id_adherent` auto-resolved | `id_adherent` required |
| `PATCH /api/reservations/{id}/annuler`, `DELETE /api/reservations/{id}` | Own pending only | Any pending |
| `PATCH /api/reservations/{id}/confirmer` | ❌ `403` | ✅ |

**Status values used:**
- `utilisateurs.statut` / `adherents.statut`: `actif`, `inactif`, `suspendu`, `expire`
- `prets.statut`: `en_cours`, `en_retard`, `rendu` (also accepts `retourne` on update), active statuses = `en_cours`, `en_retard`
- `reservations.statut`: `en_attente`, `confirmee`, `annulee`

---

## 8. Adherents Endpoints *(Auth Required)*

### `GET /api/adherents` *(Staff/Admin only)*
Lists adherents with `utilisateur` relation, `prets_count`, `reservations_count`, pagination.

- **Query Params**:
  - `search`: searches `nom`, `prenom`, `matricule`, or linked `utilisateurs.email`
  - `statut`: filters by adherent status (`actif`, `inactif`, `suspendu`, `expire`)
  - `page`, `per_page` (default 15, max 100)

**Success (`200 OK`):**
```json
{
  "data": [
    {
      "id_adherent": 2,
      "id_utilisateur": 5,
      "matricule": "ADH-675EC12345",
      "nom": "Idrissi",
      "prenom": "Omar",
      "telephone": "0611111111",
      "adresse": "Rabat",
      "date_inscription": "2026-12-15",
      "date_expiration": "2027-12-15",
      "statut": "actif",
      "prets_count": 0,
      "reservations_count": 0,
      "utilisateur": {
        "id_utilisateur": 5,
        "nom": "Idrissi",
        "prenom": "Omar",
        "email": "omar@bibliotheque.fr",
        "role": "adherent",
        "statut": "actif"
      }
    }
  ],
  "meta": { "current_page": 1, "last_page": 1, "per_page": 15, "total": 1, "from": 1, "to": 1 },
  "links": { "first": "...", "last": "...", "prev": null, "next": null }
}
```

---

### `POST /api/adherents` *(Staff/Admin only)*
Creates a new adherent inside a DB transaction.

- **Mode A — create linked `utilisateurs` account** (omit `id_utilisateur`): requires `nom`, `prenom`, `email`, `password` (min 6). Account is created with `role: "adherent"`, `statut: "actif"`.
- **Mode B — link existing user** (pass `id_utilisateur`): `nom`/`prenom` default to the user's names; fails `422` if that user already has an adherent profile.
- Optional: `telephone`, `adresse`, `matricule` (auto-generated `ADH-...` if omitted), `date_inscription` (default today), `date_expiration` (default +1 year), `statut` (default `actif`).

**Request Body (Mode A):**
```json
{
  "nom": "Idrissi",
  "prenom": "Omar",
  "email": "omar@bibliotheque.fr",
  "password": "password123",
  "telephone": "0611111111",
  "adresse": "Rabat"
}
```

**Success (`201 Created`):**
```json
{
  "message": "L’adhérent a été ajouté avec succès.",
  "data": {
    "id_adherent": 2,
    "id_utilisateur": 5,
    "matricule": "ADH-675EC12345",
    "nom": "Idrissi",
    "prenom": "Omar",
    "telephone": "0611111111",
    "adresse": "Rabat",
    "date_inscription": "2026-12-15",
    "date_expiration": "2027-12-15",
    "statut": "actif",
    "utilisateur": { "id_utilisateur": 5, "email": "omar@bibliotheque.fr", "role": "adherent", "statut": "actif" }
  }
}
```

---

### `GET /api/adherents/{id_adherent}`
Staff/admin: any adherent. Adherent: own profile only (`403` otherwise).
Returns `utilisateur`, `prets` (with `ouvrage`), and `reservations` (with `ouvrage`).

**Success (`200 OK`):**
```json
{
  "data": {
    "id_adherent": 2,
    "id_utilisateur": 5,
    "matricule": "ADH-675EC12345",
    "nom": "Idrissi",
    "prenom": "Omar",
    "telephone": "0611111111",
    "adresse": "Rabat",
    "date_inscription": "2026-12-15",
    "date_expiration": "2027-12-15",
    "statut": "actif",
    "utilisateur": { "id_utilisateur": 5, "email": "omar@bibliotheque.fr" },
    "prets": [],
    "reservations": []
  }
}
```

---

### `PUT / PATCH /api/adherents/{id_adherent}`
Staff/admin can update `nom`, `prenom`, `telephone`, `adresse`, `matricule`, `date_inscription`, `date_expiration`, `statut`, `email`, `password`.
An `adherent` may update only their own `nom`, `prenom`, `telephone`, `adresse` (sending `statut`, `date_expiration`, `matricule`, `email`, `password`, etc. returns `403`).

**Success (`200 OK`):**
```json
{
  "message": "L’adhérent a été modifié avec succès.",
  "data": { "id_adherent": 2, "telephone": "0699999999", "statut": "actif", "utilisateur": {} }
}
```

---

### `DELETE /api/adherents/{id_adherent}` *(Staff/Admin only)*
Returns `422` if the adherent has active/overdue loans (`statut` in `en_cours`, `en_retard`). Otherwise removes related historical loans/reservations, the adherent, and the linked adherent account safely in a transaction.

**Success (`200 OK`):**
```json
{ "message": "L’adhérent a été supprimé avec succès." }
```

**Conflict (`422 Unprocessable Entity`):**
```json
{ "message": "Impossible de supprimer cet adhérent car des prêts sont encore en cours." }
```

---

## 9. Prets (Loans) Endpoints *(Auth Required)*

### `GET /api/prets`
Lists loans with `ouvrage`, `adherent`, and `bibliothecaire` relations, paginated (default `per_page=10`, max 100).

- **Query Params**:
  - `statut`: `en_cours`, `en_retard` (dynamically includes stored `en_retard` + `en_cours` whose `date_retour_prevue < today`), `rendu`, `retourne`
  - `id_adherent` *(staff)*: filter by adherent; ignored for `adherent` role (always scoped to own `id_adherent`)
  - `id_ouvrage`: filter by book
  - `search`: searches `remarques`, ouvrage `titre`/`auteur`/`isbn`, adherent `nom`/`prenom`/`matricule`
  - `page`, `per_page`

**Success (`200 OK`):**
```json
{
  "data": [
    {
      "id_pret": 1,
      "id_ouvrage": 10,
      "id_adherent": 2,
      "id_bibliothecaire": 3,
      "date_emprunt": "2026-12-15T00:00:00.000000Z",
      "date_retour_prevue": "2026-12-22T00:00:00.000000Z",
      "date_retour_effective": null,
      "statut": "en_cours",
      "remarques": null,
      "ouvrage": { "id_ouvrage": 10, "titre": "Clean Code", "auteur": "Robert C. Martin" },
      "adherent": { "id_adherent": 2, "nom": "Idrissi", "prenom": "Omar", "matricule": "ADH-..." },
      "bibliothecaire": { "id_utilisateur": 3, "nom": "Bennani", "prenom": "Nadia", "email": "nadia@bibliotheque.fr", "role": "bibliothecaire" }
    }
  ],
  "meta": { "current_page": 1, "last_page": 1, "per_page": 10, "total": 1, "from": 1, "to": 1 },
  "links": { "first": "...", "last": "...", "prev": null, "next": null }
}
```

---

### `POST /api/prets` *(Staff/Admin only)*
Creates a loan in a DB transaction with row locking on `ouvrages`.

**Request Body:**
```json
{
  "id_ouvrage": 10,
  "id_adherent": 2,
  "date_emprunt": "2026-12-15",
  "date_retour_prevue": "2026-12-22",
  "remarques": "Retrait en présentiel"
}
```
- `date_emprunt` defaults to today if omitted; `date_retour_prevue` is required and must be `>= date_emprunt`.
- Validations (`422`): ouvrage has `exemplaires_disponibles > 0`; adherent is `actif`, user account is `actif`, subscription not expired; no duplicate active loan (`en_cours`/`en_retard`) for same ouvrage + adherent.
- Sets `id_bibliothecaire` = authenticated user, `statut = "en_cours"`, decrements `ouvrages.exemplaires_disponibles` by 1.

**Success (`201 Created`):**
```json
{
  "message": "Le prêt a été enregistré avec succès.",
  "data": {
    "id_pret": 1,
    "id_ouvrage": 10,
    "id_adherent": 2,
    "id_bibliothecaire": 3,
    "date_emprunt": "2026-12-15T00:00:00.000000Z",
    "date_retour_prevue": "2026-12-22T00:00:00.000000Z",
    "date_retour_effective": null,
    "statut": "en_cours",
    "remarques": "Retrait en présentiel",
    "ouvrage": {},
    "adherent": {},
    "bibliothecaire": {}
  }
}
```

---

### `GET /api/prets/{id_pret}`
Returns a single loan with `ouvrage.categorie`, `adherent`, `bibliothecaire`. An `adherent` can only view their own loan (`403` otherwise).

---

### `PUT / PATCH /api/prets/{id_pret}` *(Staff/Admin only)*
Updates `date_emprunt`, `date_retour_prevue`, `date_retour_effective`, `statut` (`en_cours`, `en_retard`, `rendu`, `retourne`), `remarques`.
Stock is adjusted safely when transitioning between active and returned statuses.

**Success (`200 OK`):**
```json
{
  "message": "Le prêt a été modifié avec succès.",
  "data": { "id_pret": 1, "statut": "en_cours", "remarques": "Prolongé", "ouvrage": {}, "adherent": {}, "bibliothecaire": {} }
}
```

---

### `POST / PATCH /api/prets/{id_pret}/retour` *(Staff/Admin only)*
Records the return of a loan in a DB transaction.

**Request Body (optional):**
```json
{
  "date_retour_effective": "2026-12-20",
  "remarques": "Retour en bon état"
}
```
- `date_retour_effective` defaults to today.
- Sets `statut = "rendu"` and increments `ouvrages.exemplaires_disponibles` by 1 (capped at `nombre_exemplaires`).
- Double return returns `422`: `"Ce prêt a déjà été retourné."`

**Success (`200 OK`):**
```json
{
  "message": "Le retour du prêt a été enregistré avec succès.",
  "data": { "id_pret": 1, "statut": "rendu", "date_retour_effective": "2026-12-20T00:00:00.000000Z", "ouvrage": {}, "adherent": {}, "bibliothecaire": {} }
}
```

---

### `DELETE /api/prets/{id_pret}` *(Staff/Admin only)*
Deletes a historical (returned) loan. Returns `422` if the loan is still `en_cours` or `en_retard`.

**Success (`200 OK`):**
```json
{ "message": "Le prêt a été supprimé avec succès." }
```

---

## 10. Reservations Endpoints *(Auth Required)*

### `GET /api/reservations`
Lists reservations with `ouvrage` and `adherent`, paginated (default `per_page=10`, max 100).

- **Query Params**:
  - `statut`: `en_attente`, `confirmee`, `annulee`
  - `id_adherent` *(staff only; adherent always scoped to own records)*
  - `id_ouvrage`: filter by book
  - `search`: searches ouvrage `titre`/`auteur` and adherent `nom`/`prenom`/`matricule`
  - `page`, `per_page`

**Success (`200 OK`):**
```json
{
  "data": [
    {
      "id_reservation": 1,
      "id_ouvrage": 10,
      "id_adherent": 2,
      "date_reservation": "2026-12-15T12:00:00.000000Z",
      "statut": "en_attente",
      "ouvrage": { "id_ouvrage": 10, "titre": "Clean Code", "auteur": "Robert C. Martin" },
      "adherent": { "id_adherent": 2, "nom": "Idrissi", "prenom": "Omar", "matricule": "ADH-..." }
    }
  ],
  "meta": { "current_page": 1, "last_page": 1, "per_page": 10, "total": 1, "from": 1, "to": 1 },
  "links": { "first": "...", "last": "...", "prev": null, "next": null }
}
```

---

### `POST /api/reservations`
Creates a reservation with `statut = "en_attente"`.

**Request Body:**
```json
{
  "id_ouvrage": 10,
  "id_adherent": 2,
  "date_reservation": "2026-12-15"
}
```
- For `adherent` role: `id_adherent` is resolved automatically from the authenticated user's adherent profile (any supplied value is ignored).
- For staff/admin: `id_adherent` is required.
- Optional `date_reservation` defaults to now.
- Validations (`422`): adherent must be active/not expired; duplicate pending (`en_attente`) reservation for the same `id_ouvrage` + `id_adherent` is refused.

**Success (`201 Created`):**
```json
{
  "message": "La réservation a été créée avec succès.",
  "data": {
    "id_reservation": 1,
    "id_ouvrage": 10,
    "id_adherent": 2,
    "date_reservation": "2026-12-15T12:00:00.000000Z",
    "statut": "en_attente",
    "ouvrage": {},
    "adherent": {}
  }
}
```

---

### `GET /api/reservations/{id_reservation}`
Returns a single reservation with `ouvrage.categorie` and `adherent`. An `adherent` can only view their own reservation (`403` otherwise).

---

### `PATCH /api/reservations/{id_reservation}/annuler`
Cancels a pending reservation (`statut = "annulee"`). Allowed for the owner (`adherent`) or staff/admin. Returns `422` if the reservation is not `en_attente`.

**Success (`200 OK`):**
```json
{
  "message": "La réservation a été annulée avec succès.",
  "data": { "id_reservation": 1, "statut": "annulee", "ouvrage": {}, "adherent": {} }
}
```

### `DELETE /api/reservations/{id_reservation}`
Alias of cancellation: owner or staff cancels the reservation (`statut = "annulee"`).

---

### `PATCH /api/reservations/{id_reservation}/confirmer` *(Staff/Admin only)*
Confirms a pending reservation (`statut = "confirmee"`). Returns `422` if not `en_attente`.

**Success (`200 OK`):**
```json
{
  "message": "La réservation a été confirmée avec succès.",
  "data": { "id_reservation": 1, "statut": "confirmee", "ouvrage": {}, "adherent": {} }
}
```

---

## 11. Standard Error Responses

- **Unauthenticated / invalid token (`401 Unauthorized`)**:
  ```json
  {
    "message": "Non authentifié. Veuillez vous connecter."
  }
  ```
- **Forbidden role or inactive account (`403 Forbidden`)**:
  ```json
  {
    "message": "Accès refusé. Vous n’avez pas les droits nécessaires pour effectuer cette action."
  }
  ```
  or for inactive accounts:
  ```json
  {
    "message": "Votre compte est inactif ou suspendu. Contactez l’administrateur."
  }
  ```
- **Resource Not Found (`404 Not Found`)**:
  ```json
  {
    "message": "Ressource introuvable."
  }
  ```
- **Validation / business rule error (`422 Unprocessable Entity`)**:
  ```json
  {
    "message": "...",
    "errors": {
      "field_name": ["Error message in French"]
    }
  }
  ```
