CREATE DATABASE CLINICA;
USE CLINICA; 

CREATE TABLE tipo_turno (
    id_tipo INT PRIMARY KEY AUTO_INCREMENT,
    tipo_turno VARCHAR(45)
);

CREATE TABLE tipo_usuario (
    tipo_usuario INT PRIMARY KEY AUTO_INCREMENT,
    rango VARCHAR(45)
);

CREATE TABLE antecedentes_escolares (
    id_antecedentes INT PRIMARY KEY AUTO_INCREMENT,
    tipo_antecedente VARCHAR(45)
);

CREATE TABLE obra_social (
    id_obra INT PRIMARY KEY AUTO_INCREMENT,
    obra_descripcion VARCHAR(45),
    estado VARCHAR(45)
);

CREATE TABLE persona (
    idPersona INT PRIMARY KEY AUTO_INCREMENT,
    direccion VARCHAR(45),
    apepnom VARCHAR(45),
    cuil VARCHAR(45),
    fec_nac DATE,
    genero VARCHAR(45),
    num_celular INT
);

CREATE TABLE tratamiento (
    idtratamiento INT PRIMARY KEY AUTO_INCREMENT,
    tipo_tratamiento VARCHAR(45),
    estado_tratamiento VARCHAR(45),
    observacion VARCHAR(45),
    duracion VARCHAR(45)
);

CREATE TABLE turno (
    idTurno INT PRIMARY KEY AUTO_INCREMENT,
    fecha_hora DATETIME,
    estado_turno VARCHAR(45),
    tipo_turno_id_tipo INT(11),
     idPersona INT(11),
    FOREIGN KEY (tipo_turno_id_tipo) REFERENCES tipo_turno(id_tipo),
    FOREIGN KEY ( idPersona) REFERENCES persona( idPersona)
);

CREATE TABLE escolaridad (
    id_escolaridad INT PRIMARY KEY AUTO_INCREMENT,
    nombre_escuela VARCHAR(45),
    grado_escolaridad VARCHAR(45),
    antecedentes_escolares_id_antecedentes INT,
    FOREIGN KEY (antecedentes_escolares_id_antecedentes) REFERENCES antecedentes_escolares(id_antecedentes)
);

CREATE TABLE paciente (
    id_paciente INT PRIMARY KEY AUTO_INCREMENT,
    fecha_alta DATE,
    estado_paciente VARCHAR(45),
    grupo_sanguineo VARCHAR(45),
    alergias VARCHAR(50),
    medicacion_actual VARCHAR(45),
    antecedentes_medicos VARCHAR(45),
    persona_paciente_idPersona INT(11),
    FOREIGN KEY (persona_paciente_idPersona) REFERENCES persona(idPersona)
);

CREATE TABLE seguimiento_consulta (
    id_seguimiento INT PRIMARY KEY AUTO_INCREMENT,
    Num_sesion VARCHAR(45),
    Fecha DATE,
    Hora_inicio TIME,
    Hora_fin TIME,
    Objetivo_consulta VARCHAR(45),
    conclusion_consulta VARCHAR(45),
    Avance_paciente VARCHAR(45),
    escolaridad_id_escolaridad INT,
    persona_idPersona INT(11),
    FOREIGN KEY (escolaridad_id_escolaridad) REFERENCES escolaridad(id_escolaridad),
    FOREIGN KEY (persona_idPersona) REFERENCES persona(idPersona)
);

CREATE TABLE usuario (
    idUsuario INT PRIMARY KEY AUTO_INCREMENT,
    nombre_usuario VARCHAR(45),
    contraseña VARCHAR(10),
    id_seguimiento INT(11),
    tipo_usuario INT(11),
    turno_idTurno INT(11),
    persona_idPersona INT(11),
    FOREIGN KEY (id_seguimiento) REFERENCES seguimiento_consulta(id_seguimiento),
    FOREIGN KEY (turno_idTurno) REFERENCES turno(idTurno),
    FOREIGN KEY (persona_idPersona) REFERENCES persona(idPersona)
);

CREATE TABLE historial_clinico (
    idhistorial_clinico INT PRIMARY KEY AUTO_INCREMENT,
    fecha_creacion DATE,
    evaluacion_inicial VARCHAR(100),
    motivo_consulta VARCHAR(100),
    diagnostico VARCHAR(100),
    objetivos_terapeuticos VARCHAR(100),
    observaciones_generales VARCHAR(200),
    fecha_ultima_actualizacion_hc DATE,
    id_persona INT(11),
    escolaridad_id_escolaridad INT,
    seguimiento_consulta_id_seguimiento INT(11),
    FOREIGN KEY (id_persona) REFERENCES persona(idPersona),
    FOREIGN KEY (escolaridad_id_escolaridad) REFERENCES escolaridad(id_escolaridad),
    FOREIGN KEY (seguimiento_consulta_id_seguimiento) REFERENCES seguimiento_consulta(id_seguimiento)
);

-- Tablas de relación muchos a muchos
CREATE TABLE paciente_has_tratamiento (
    paciente_id_paciente INT,
    tratamiento_idtratamiento INT,
    PRIMARY KEY (paciente_id_paciente, tratamiento_idtratamiento),
    FOREIGN KEY (paciente_id_paciente) REFERENCES paciente(id_paciente),
    FOREIGN KEY (tratamiento_idtratamiento) REFERENCES tratamiento(idtratamiento)
);

CREATE TABLE obra_social_x_persona (
    obra_social_id_obra INT,
    persona_idPersona INT(11),
    obra_social_x_persona_paentecol_carnet INT,
    PRIMARY KEY (obra_social_id_obra, persona_idPersona),
    FOREIGN KEY (obra_social_id_obra) REFERENCES obra_social(id_obra),
    FOREIGN KEY (persona_idPersona) REFERENCES persona(idPersona)
);




-- PRUEBA --

-- Insertar datos
INSERT INTO tipo_turno (tipo_turno) VALUES
('Consulta pediátrica'),
('Terapia psicológica'),
('Control de crecimiento');

INSERT INTO tipo_usuario (rango) VALUES
('Médico'),
('Secretario');

INSERT INTO antecedentes_escolares (tipo_antecedente) VALUES
('Repitencia'),
('Dificultades de atención'),
('Buen rendimiento');

INSERT INTO obra_social (obra_descripcion, estado) VALUES
('PAMI', 'ACTIVO'),
('IOMA', 'ACTIVO'),
('OSDE', 'ACTIVO');

-- Personas: Tobias y Marisa como usuarios (no pacientes), más 5 pacientes adolescentes
INSERT INTO persona (direccion, apepnom, cuil, fec_nac, genero, num_celular) VALUES
('Av. 25 de Mayo 450, Formosa', 'Mareco, Tobias', '20-34567890-2', '1990-03-22', 'Masculino', 3704123456), -- Médico
('Barrio San Miguel, Formosa', 'Gómez, Marisa', '27-23456789-1', '1988-07-15', 'Femenino', 3704234567), -- Secretaria
('Calle Belgrano 890, Formosa', 'Martínez, Thiago Agustín', '20-67890123-5', '2008-12-03', 'Masculino', 3704678901), -- Paciente
('Av. Gutnisky 1230, Formosa', 'Pérez, Valentina Sofía', '27-78901234-6', '2010-04-17', 'Femenino', 3704789012), -- Paciente
('Barrio Eva Perón, Formosa', 'López, Matías Ezequiel', '20-89012345-7', '2009-09-28', 'Masculino', 3704890123), -- Paciente
('Calle España 670, Formosa', 'Fernández, Lucía Belén', '27-90123456-8', '2011-02-14', 'Femenino', 3704901234), -- Paciente
('Av. 9 de Julio 150, Formosa', 'Rodríguez, Joaquín Andrés', '20-01234567-9', '2007-06-19', 'Masculino', 3704012345); -- Paciente

INSERT INTO tratamiento (tipo_tratamiento, estado_tratamiento, observacion, duracion) VALUES
('Terapia ocupacional', 'ACTIVO', 'Mejorar coordinación', '45 días'),
('Psicoterapia adolescente', 'ACTIVO', 'Manejo de ansiedad', '60 días'),
('Control nutricional', 'ACTIVO', 'Seguimiento de peso', '30 días');

INSERT INTO turno (fecha_hora, estado_turno, tipo_turno_id_tipo, idPersona) VALUES
('2025-03-10 10:00:00', 'ACTIVO', 1, 3), -- Consulta pediátrica para Thiago
('2025-03-11 15:00:00', 'ACTIVO', 2, 4), -- Terapia psicológica para Valentina
('2025-03-12 09:30:00', 'ACTIVO', 3, 5), -- Control de crecimiento para Matías
('2025-03-13 11:00:00', 'ACTIVO', 1, 6), -- Consulta pediátrica para Lucía
('2025-03-14 14:00:00', 'ACTIVO', 2, 7); -- Terapia psicológica para Joaquín

INSERT INTO escolaridad (nombre_escuela, grado_escolaridad, antecedentes_escolares_id_antecedentes) VALUES
('Escuela N° 1, Formosa', '2do año', 3), -- Buen rendimiento
('Escuela N° 66, Formosa', '1er año', 2), -- Dificultades de atención
('Colegio Don Bosco, Formosa', '3er año', 1); -- Repitencia

-- Pacientes: Solo los adolescentes (Thiago, Valentina, Matías, Lucía, Joaquín)
INSERT INTO paciente (fecha_alta, estado_paciente, grupo_sanguineo, alergias, medicacion_actual, antecedentes_medicos, persona_paciente_idPersona) VALUES
('2025-02-25', 'ACTIVO', 'B-', 'Lácteos', 'Suplemento vitamínico', 'Sobrepeso', 3), -- Thiago
('2025-01-15', 'ACTIVO', 'A-', 'Polen', 'Antihistamínico', 'Rinitis alérgica', 4), -- Valentina
('2025-03-01', 'ACTIVO', 'O+', 'Ninguna', 'Ninguna', 'Ansiedad leve', 5), -- Matías
('2025-02-10', 'ACTIVO', 'AB+', 'Ácaros', 'Ninguna', 'Asma leve', 6), -- Lucía
('2025-03-05', 'ACTIVO', 'A+', 'Frutos secos', 'Ninguna', 'Dificultades de atención', 7); -- Joaquín

INSERT INTO seguimiento_consulta (Num_sesion, Fecha, Hora_inicio, Hora_fin, Objetivo_consulta, conclusion_consulta, Avance_paciente, escolaridad_id_escolaridad, persona_idPersona) VALUES
('Sesión 1', '2025-03-10', '10:00:00', '10:30:00', 'Evaluación general', 'Paciente colaborador', 'Bueno', 1, 3), -- Thiago
('Sesión 1', '2025-03-11', '15:00:00', '15:45:00', 'Inicio terapia', 'Buena respuesta inicial', 'Excelente', 2, 4), -- Valentina
('Sesión 1', '2025-03-12', '09:30:00', '10:00:00', 'Control nutricional', 'Progreso lento', 'Regular', 3, 5), -- Matías
('Sesión 1', '2025-03-13', '11:00:00', '11:30:00', 'Evaluación respiratoria', 'Paciente estable', 'Bueno', 1, 6), -- Lucía
('Sesión 1', '2025-03-14', '14:00:00', '14:45:00', 'Inicio terapia', 'Progreso inicial', 'Bueno', 2, 7); -- Joaquín

-- Usuarios: Tobias (Médico) y Marisa (Secretario) con sus persona_idPersona, más un extra
INSERT INTO usuario (nombre_usuario, contraseña, id_seguimiento, tipo_usuario, turno_idTurno, persona_idPersona) VALUES
('Tobi', '1234', 1, 1, 1, 1), -- Tobias como Médico
('Marisa', '1234', 2, 2, 2, 2), -- Marisa como Secretaria
('juancito', 'pass789', 3, 2, 3, 3); -- Extra como Secretario (vinculado a Thiago)

INSERT INTO historial_clinico (fecha_creacion, evaluacion_inicial, motivo_consulta, diagnostico, objetivos_terapeuticos, observaciones_generales, fecha_ultima_actualizacion_hc, id_persona, escolaridad_id_escolaridad, seguimiento_consulta_id_seguimiento) VALUES
('2025-02-25', 'Adolescente con sobrepeso', 'Control de peso', 'Sobrepeso', 'Mejorar hábitos alimenticios', 'Seguimiento mensual recomendado', '2025-03-06', 3, 3, 1), -- Thiago
('2025-01-15', 'Adolescente con alergias', 'Consulta por alergias', 'Rinitis alérgica', 'Controlar síntomas', 'Evitar alérgenos', '2025-03-06', 4, 1, 2), -- Valentina
('2025-03-01', 'Adolescente ansioso', 'Dificultades emocionales', 'Ansiedad leve', 'Reducir estrés', 'Inicio de terapia', '2025-03-06', 5, 2, 3), -- Matías
('2025-02-10', 'Adolescente con problemas respiratorios', 'Dificultad para respirar', 'Asma leve', 'Mejorar respiración', 'Usar inhalador si necesario', '2025-03-06', 6, 1, 4), -- Lucía
('2025-03-05', 'Adolescente con problemas de atención', 'Dificultad de concentración', 'Dificultades de atención', 'Mejorar enfoque', 'Terapia recomendada', '2025-03-06', 7, 2, 5); -- Joaquín

INSERT INTO paciente_has_tratamiento (paciente_id_paciente, tratamiento_idtratamiento) VALUES
(1, 3), -- Thiago con Control nutricional
(2, 1), -- Valentina con Terapia ocupacional
(3, 2), -- Matías con Psicoterapia adolescente
(4, 1), -- Lucía con Terapia ocupacional
(5, 2); -- Joaquín con Psicoterapia adolescente

INSERT INTO obra_social_x_persona (obra_social_id_obra, persona_idPersona, obra_social_x_persona_paentecol_carnet) VALUES
(1, 1, 123456), -- Tobias con PAMI
(2, 2, 789012), -- Marisa con IOMA
(3, 3, 345678), -- Thiago con OSDE
(2, 4, 456789), -- Valentina con IOMA
(1, 5, 567890), -- Matías con PAMI
(3, 6, 678901), -- Lucía con OSDE
(2, 7, 890123); -- Joaquín con IOMA