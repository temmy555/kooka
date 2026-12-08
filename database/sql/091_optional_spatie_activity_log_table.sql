-- OPSIONAL / REFERENSI SAJA — sama seperti 090, lebih disarankan pasang
-- lewat composer + artisan kalau proyek jalan lewat Laravel:
--
--   composer require spatie/laravel-activitylog
--   php artisan vendor:publish --provider="Spatie\Activitylog\ActivitylogServiceProvider" --tag="activitylog-migrations"
--   php artisan migrate
--
-- Dipakai untuk audit: approve/tolak pembatalan, eksekusi refund, perubahan
-- harga/diskon, pencatatan keuangan (ERD.md §9, ADMIN-PANEL.md §5).

CREATE TABLE activity_log (
    id              BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    log_name        VARCHAR(255),
    description     TEXT NOT NULL,
    subject_type    VARCHAR(255), -- polymorphic, mis. 'App\\Models\\Booking'
    subject_id      BIGINT,
    event           VARCHAR(255),
    causer_type     VARCHAR(255), -- polymorphic, mis. 'App\\Models\\Admin'
    causer_id       BIGINT,       -- → admins.id, tanpa FK keras
    properties      JSONB,
    batch_uuid      UUID,
    created_at      TIMESTAMPTZ,
    updated_at      TIMESTAMPTZ
);

CREATE INDEX activity_log_subject_idx ON activity_log (subject_type, subject_id);
CREATE INDEX activity_log_causer_idx ON activity_log (causer_type, causer_id);
CREATE INDEX activity_log_log_name_idx ON activity_log (log_name);
