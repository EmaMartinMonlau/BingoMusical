INSERT INTO public.canciones
(id, title, artist, audio_path, theme_slug, emotion_slug, active)
VALUES
(1, 'Beautiful Things', 'Benson Boone', '/audio/beautiful-things.mp3', 'pop_internacional', 'esperanza', true),
(2, 'Bonito Bonito', 'Tiago Navarro', '/audio/bonito-bonito.mp3', 'urbano_latino', 'alegria', true),
(3, 'Dai Dai', 'Shakira', '/audio/dai-dai.mp3', 'pop_latino', 'energia', true),
(4, 'Despacito', 'Luis Fonsi', '/audio/despacito.mp3', 'urbano_latino', 'euforia', true),
(5, 'Despechá', 'Rosalía', '/audio/despecha.mp3', 'pop_latino', 'euforia', true),
(6, 'End of Beginning', 'Djo', '/audio/end-of-beginning.mp3', 'pop_internacional', 'nostalgia', true),
(7, 'Enemigos', 'Ozuna, Beéle, Ovy', '/audio/enemigos.mp3', 'urbano_latino', 'tension', true),
(8, 'Fanática Sensual', 'Plan B', '/audio/fanatica-sensual.mp3', 'urbano_latino', 'euforia', true),
(9, 'Fix You', 'Coldplay', '/audio/fix-you.mp3', 'pop_internacional', 'esperanza', true),
(10, 'Hola Perdida', 'Luck Ra', '/audio/hola-perdida.mp3', 'baladas', 'melancolia', true),
(11, 'La Perla', 'Rosalía', '/audio/la-perla.mp3', 'pop_latino', 'rabia', true),
(12, 'La Morocha', 'Luck Ra', '/audio/la-morocha.mp3', 'urbano_latino', 'alegria', true),
(13, 'No Tiene Sentido', 'Beéle', '/audio/no-tiene-sentido.mp3', 'baladas', 'tristeza', true),
(14, 'Running Up That Hill', 'Kate Bush', '/audio/running-up-that-hill.mp3', 'pop_internacional', 'tension', true),
(15, 'Si Antes Te Hubiera Conocido', 'Karol G', '/audio/si-antes-te-hubiera-conocido.mp3', 'pop_latino', 'euforia', true),
(16, 'Si No Estás', 'Íñigo Quintero', '/audio/si-no-estas.mp3', 'baladas', 'melancolia', true),
(17, 'Si No Le Contesto', 'Plan B', '/audio/si-no-le-contesto.mp3', 'urbano_latino', 'euforia', true),
(18, 'Superestrella', 'Aitana', '/audio/superestrella.mp3', 'pop_latino', 'euforia', true),
(19, 'Te Felicito', 'Shakira', '/audio/te-felicito.mp3', 'pop_latino', 'rabia', true),
(20, 'Tu Falta de Querer', 'Mon Laferte', '/audio/tu-falta-de-querer.mp3', 'baladas', 'tristeza', true)

ON CONFLICT (id) DO UPDATE SET
    title = EXCLUDED.title,
    artist = EXCLUDED.artist,
    audio_path = EXCLUDED.audio_path,
    theme_slug = EXCLUDED.theme_slug,
    emotion_slug = EXCLUDED.emotion_slug,
    active = EXCLUDED.active;
