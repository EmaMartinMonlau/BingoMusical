CREATE TABLE IF NOT EXISTS public.canciones (
    id            integer PRIMARY KEY,
    title         text NOT NULL,
    artist        text NOT NULL,

    audio_path    text NOT NULL
        CHECK (audio_path ~ '^/audio/[a-z0-9-]+\.(mp3|ogg)$'),

    theme_slug    text NOT NULL CHECK (
        theme_slug IN (
            'videojuegos',
            'cine',
            'anime',
            'pop',
            'electronica',
            'clasicos'
        )
    ),

    emotion_slug  text NOT NULL CHECK (
        emotion_slug IN (
            'tristeza',
            'alegria',
            'rabia',
            'calma',
            'melancolia',
            'energia',
            'esperanza',
            'nostalgia',
            'euforia',
            'tension',
            'ternura',
            'sorpresa'
        )
    ),

    active        boolean NOT NULL DEFAULT true
);
