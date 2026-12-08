-- OPSIONAL / REFERENSI SAJA.
-- Ini adalah terjemahan SQL dari skema paket Laravel `spatie/laravel-permission`
-- (dipilih di ERD.md §9 & ADMIN-PANEL.md §1 untuk role Owner/Front Desk/
-- Finance/Cleaning Staff). Skema di bawah cocok untuk versi paket yang umum
-- dipakai saat ini, TAPI:
--
--   * Kalau proyek akhirnya jalan lewat Laravel (bukan cuma Postgres murni),
--     LEBIH BAIK pasang paketnya lewat composer + artisan supaya migration
--     resminya yang dipakai (selalu sinkron dengan versi package):
--
--       composer require spatie/laravel-permission
--       php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
--       php artisan migrate
--
--   * Jalankan file ini HANYA kalau memang butuh setup database murni
--     tanpa Laravel dulu (mis. untuk testing skema, staging awal).
--
-- morph_type di sini diasumsikan menunjuk ke tabel `admins` (satu-satunya
-- "model" yang butuh role di proyek ini — tamu tidak pernah punya akun).

CREATE TABLE permissions (
    id          BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name        VARCHAR(255) NOT NULL,
    guard_name  VARCHAR(255) NOT NULL,
    created_at  TIMESTAMPTZ,
    updated_at  TIMESTAMPTZ,

    UNIQUE (name, guard_name)
);

CREATE TABLE roles (
    id          BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name        VARCHAR(255) NOT NULL, -- mis. Owner, Front Desk, Finance, Cleaning Staff
    guard_name  VARCHAR(255) NOT NULL,
    created_at  TIMESTAMPTZ,
    updated_at  TIMESTAMPTZ,

    UNIQUE (name, guard_name)
);

CREATE TABLE model_has_permissions (
    permission_id  BIGINT NOT NULL REFERENCES permissions(id) ON DELETE CASCADE,
    model_type     VARCHAR(255) NOT NULL, -- mis. 'App\\Models\\Admin'
    model_id       BIGINT NOT NULL,       -- polymorphic → admins.id, tanpa FK keras

    PRIMARY KEY (permission_id, model_id, model_type)
);
CREATE INDEX model_has_permissions_model_idx ON model_has_permissions (model_id, model_type);

CREATE TABLE model_has_roles (
    role_id     BIGINT NOT NULL REFERENCES roles(id) ON DELETE CASCADE,
    model_type  VARCHAR(255) NOT NULL,
    model_id    BIGINT NOT NULL, -- polymorphic → admins.id, tanpa FK keras

    PRIMARY KEY (role_id, model_id, model_type)
);
CREATE INDEX model_has_roles_model_idx ON model_has_roles (model_id, model_type);

CREATE TABLE role_has_permissions (
    permission_id  BIGINT NOT NULL REFERENCES permissions(id) ON DELETE CASCADE,
    role_id        BIGINT NOT NULL REFERENCES roles(id) ON DELETE CASCADE,

    PRIMARY KEY (permission_id, role_id)
);
