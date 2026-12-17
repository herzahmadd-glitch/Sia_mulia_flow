-- Link central login accounts to purchasing/payables employee identities.
-- Safe to re-run; does not assign accounts automatically or alter existing business rows.
CREATE TABLE IF NOT EXISTS public.pg_employee_user_map (
    id_user INTEGER NOT NULL,
    employee_id INTEGER NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_pg_employee_user_map PRIMARY KEY (id_user),
    CONSTRAINT uq_pg_employee_user_map_employee UNIQUE (employee_id),
    CONSTRAINT fk_pg_employee_user_map_user
        FOREIGN KEY (id_user) REFERENCES public.ak_pengguna(id_user) ON DELETE RESTRICT,
    CONSTRAINT fk_pg_employee_user_map_employee
        FOREIGN KEY (employee_id) REFERENCES public.pg_employees(employee_id) ON DELETE RESTRICT
);

ALTER TABLE public.pg_three_way_matchings
    ADD COLUMN IF NOT EXISTS reviewed_by INTEGER;

DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'fk_pg_three_way_matchings_reviewed_by'
          AND conrelid = 'public.pg_three_way_matchings'::regclass
    ) THEN
        ALTER TABLE public.pg_three_way_matchings
            ADD CONSTRAINT fk_pg_three_way_matchings_reviewed_by
            FOREIGN KEY (reviewed_by)
            REFERENCES public.pg_employees(employee_id)
            ON DELETE RESTRICT;
    END IF;
END $$;
