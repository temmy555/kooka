-- ERD.md §9 — akun admin/staf panel. Tamu TIDAK punya akun (accountless,
-- identifikasi via bookings.code + guest_email). Role disimpan lewat tabel
-- spatie/laravel-permission (lihat 090_optional_spatie_permission_tables.sql),
-- bukan kolom di sini.

CREATE TABLE admins (
    id              BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name            VARCHAR(255) NOT NULL,
    email           VARCHAR(255) NOT NULL UNIQUE,
    password        VARCHAR(255) NOT NULL,
    remember_token  VARCHAR(100),
    created_at      TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at      TIMESTAMPTZ NOT NULL DEFAULT now()
);
