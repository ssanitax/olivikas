-- Versión 2: fuera planes básico/pro; reparto entre dueños por % u olivas; SIGPAC; rendimiento graso.
ALTER TABLE usuarios DROP COLUMN plan;
ALTER TABLE explotaciones ADD COLUMN sigpac_provincia INTEGER NULL;
ALTER TABLE explotaciones ADD COLUMN sigpac_municipio INTEGER NULL;
ALTER TABLE explotaciones ADD COLUMN sigpac_poligono INTEGER NULL;
ALTER TABLE explotaciones ADD COLUMN sigpac_parcela INTEGER NULL;
ALTER TABLE explotaciones ADD COLUMN sigpac_recinto INTEGER NULL;
ALTER TABLE explotaciones ADD COLUMN modo_reparto TEXT NOT NULL DEFAULT 'porcentaje';
ALTER TABLE usuario_explotacion ADD COLUMN olivas INTEGER NULL;
ALTER TABLE cosechas ADD COLUMN rendimiento REAL NULL;
