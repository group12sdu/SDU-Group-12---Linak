DO $$
BEGIN
    IF EXISTS (
        SELECT 1
        FROM information_schema.columns
        WHERE table_schema = 'public'
          AND table_name = 'room_presets'
          AND column_name = 'pretty_picture_cm'
    )
    AND NOT EXISTS (
        SELECT 1
        FROM information_schema.columns
        WHERE table_schema = 'public'
          AND table_name = 'room_presets'
          AND column_name = 'presentation_cm'
    )
    THEN
        ALTER TABLE public.room_presets
        RENAME COLUMN pretty_picture_cm TO presentation_cm;
    END IF;
END $$;