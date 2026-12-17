<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION fn_accept_application(
    p_application_id bigint,
    p_admin_id bigint,
    p_note text DEFAULT NULL
) RETURNS void AS $$
DECLARE
    v_status text;
    v_type   text;
    v_title  text;
BEGIN
    PERFORM 1 FROM users
    WHERE id = p_admin_id AND role IN ('admin', 'operator') AND status = 'active';
    IF NOT FOUND THEN
        RAISE EXCEPTION 'User % tidak berhak menerima lamaran', p_admin_id;
    END IF;

    SELECT a.status, j.type, j.title
      INTO v_status, v_type, v_title
      FROM applications a
      JOIN job_openings j ON j.id = a.job_opening_id
     WHERE a.id = p_application_id
       FOR UPDATE OF a;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Lamaran % tidak ditemukan', p_application_id;
    END IF;

    IF v_status NOT IN ('submitted', 'in_review', 'interview') THEN
        RAISE EXCEPTION 'Lamaran % berstatus % dan tidak bisa diterima', p_application_id, v_status;
    END IF;

    UPDATE applications
       SET status      = 'accepted',
           reviewed_by = p_admin_id,
           reviewed_at = now(),
           admin_note  = COALESCE(p_note, admin_note),
           updated_at  = now()
     WHERE id = p_application_id;

    IF v_type = 'magang' THEN
        INSERT INTO intern_placements (application_id, division, status, created_at, updated_at)
        VALUES (p_application_id, NULLIF(TRIM(v_title), ''), 'active', now(), now())
        ON CONFLICT (application_id) DO UPDATE
           SET division = COALESCE(NULLIF(TRIM(intern_placements.division), ''), EXCLUDED.division),
               updated_at = now();
    END IF;
END;
$$ LANGUAGE plpgsql;
SQL);

        DB::unprepared(<<<'SQL'
UPDATE intern_placements ip
   SET division = NULLIF(TRIM(j.title), ''),
       updated_at = now()
  FROM applications a
  JOIN job_openings j ON j.id = a.job_opening_id
 WHERE ip.application_id = a.id
   AND (ip.division IS NULL OR TRIM(ip.division) = '');
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION fn_accept_application(
    p_application_id bigint,
    p_admin_id bigint,
    p_note text DEFAULT NULL
) RETURNS void AS $$
DECLARE
    v_status text;
    v_type   text;
BEGIN
    PERFORM 1 FROM users
    WHERE id = p_admin_id AND role IN ('admin', 'operator') AND status = 'active';
    IF NOT FOUND THEN
        RAISE EXCEPTION 'User % tidak berhak menerima lamaran', p_admin_id;
    END IF;

    SELECT a.status, j.type
      INTO v_status, v_type
      FROM applications a
      JOIN job_openings j ON j.id = a.job_opening_id
     WHERE a.id = p_application_id
       FOR UPDATE OF a;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Lamaran % tidak ditemukan', p_application_id;
    END IF;

    IF v_status NOT IN ('submitted', 'in_review', 'interview') THEN
        RAISE EXCEPTION 'Lamaran % berstatus % dan tidak bisa diterima', p_application_id, v_status;
    END IF;

    UPDATE applications
       SET status      = 'accepted',
           reviewed_by = p_admin_id,
           reviewed_at = now(),
           admin_note  = COALESCE(p_note, admin_note),
           updated_at  = now()
     WHERE id = p_application_id;

    IF v_type = 'magang' THEN
        INSERT INTO intern_placements (application_id, status, created_at, updated_at)
        VALUES (p_application_id, 'active', now(), now())
        ON CONFLICT (application_id) DO NOTHING;
    END IF;
END;
$$ LANGUAGE plpgsql;
SQL);
    }
};
