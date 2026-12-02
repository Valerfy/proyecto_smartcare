-- =====================================================================
--  SMARTCARE CNS  ·  BASE DE DATOS COMPLETA (instalación en un solo paso)
--
--  Contiene, en este orden:
--    1) Base `cns_sistema_v2` (se RECREA desde cero) con tablas, vistas y datos
--    2) Tabla recuperacion_clave y migración de apellidos (ap_paterno / ap_materno)
--    3) Tablas auditoria y resumen_medico, índices, 11 procedimientos
--       almacenados y 16 triggers (12 de auditoría + 4 de optimización)
--
--  CÓMO IMPORTARLO (phpMyAdmin -> pestaña "Importar", sin seleccionar base):
--    elegir ESTE archivo -> Continuar.  Requiere MariaDB 10.4+ / MySQL 8.
--
--  AVISO: borra y vuelve a crear la base `cns_sistema_v2`; los datos que
--  hayas cargado después del volcado original se pierden.
-- =====================================================================
DROP DATABASE IF EXISTS `cns_sistema_v2`;
CREATE DATABASE `cns_sistema_v2` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `cns_sistema_v2`;

-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 19-10-2026 a las 05:18:48
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `cns_sistema_v2`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `administrador`
--

CREATE TABLE `administrador` (
  `usuario_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `administrador`
--

INSERT INTO `administrador` (`usuario_id`) VALUES
(21),
(22),
(23),
(24),
(39);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `antecedente`
--

CREATE TABLE `antecedente` (
  `id` int(10) UNSIGNED NOT NULL,
  `paciente_id` int(10) UNSIGNED NOT NULL,
  `tipo_antecedente_id` tinyint(3) UNSIGNED NOT NULL,
  `descripcion` varchar(200) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `antecedente`
--

INSERT INTO `antecedente` (`id`, `paciente_id`, `tipo_antecedente_id`, `descripcion`) VALUES
(1, 37, 1, 'dsdas'),
(2, 37, 2, 'dsad');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cita`
--

CREATE TABLE `cita` (
  `id` int(10) UNSIGNED NOT NULL,
  `paciente_id` int(10) UNSIGNED NOT NULL,
  `medico_id` int(10) UNSIGNED NOT NULL,
  `recepcionista_id` int(10) UNSIGNED DEFAULT NULL,
  `estado_cita_id` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `fecha` date NOT NULL,
  `hora` time NOT NULL,
  `motivo` varchar(255) DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `cita`
--

INSERT INTO `cita` (`id`, `paciente_id`, `medico_id`, `recepcionista_id`, `estado_cita_id`, `fecha`, `hora`, `motivo`, `creado_en`) VALUES
(1, 9, 4, NULL, 3, '2026-09-02', '08:30:00', 'Control general anual', '2026-10-05 02:48:26'),
(2, 20, 5, NULL, 3, '2026-09-01', '09:00:00', 'Fiebre y tos de 3 días', '2026-10-05 02:48:26'),
(3, 11, 6, NULL, 3, '2026-09-07', '14:30:00', 'Dolor en el pecho al esfuerzo', '2026-10-05 02:48:26'),
(4, 12, 7, NULL, 3, '2026-09-08', '08:30:00', 'Control prenatal', '2026-10-05 02:48:26'),
(6, 13, 8, NULL, 3, '2026-09-14', '09:30:00', 'Dolor de rodilla derecha', '2026-10-05 02:48:26'),
(7, 14, 4, NULL, 3, '2026-09-18', '14:30:00', 'Dolor abdominal', '2026-10-05 02:48:26'),
(8, 15, 6, NULL, 3, '2026-09-21', '15:00:00', 'Control de presión arterial', '2026-10-05 02:48:26'),
(9, 19, 5, NULL, 4, '2026-09-22', '10:00:00', 'Vacunas y control de crecimiento', '2026-10-05 02:48:26'),
(10, 16, 7, NULL, 3, '2026-09-24', '09:00:00', 'Examen ginecológico de rutina', '2026-10-05 02:48:26'),
(11, 9, 4, NULL, 2, '2026-10-07', '08:30:00', 'Resultados de laboratorio', '2026-10-05 02:48:26'),
(12, 10, 6, NULL, 2, '2026-10-05', '14:30:00', 'Palpitaciones', '2026-10-05 02:48:26'),
(13, 17, 8, NULL, 1, '2026-10-09', '10:00:00', 'Dolor lumbar', '2026-10-05 02:48:26'),
(14, 18, 5, NULL, 2, '2026-10-06', '09:30:00', 'Alergia en la piel', '2026-10-05 02:48:26'),
(15, 11, 6, NULL, 1, '2026-10-07', '15:00:00', 'Seguimiento de cardiología', '2026-10-05 02:48:26'),
(16, 20, 5, NULL, 1, '2026-10-08', '09:00:00', 'Control posterior a la fiebre', '2026-10-05 02:48:26'),
(17, 12, 7, NULL, 2, '2026-10-08', '08:30:00', 'Control prenatal mensual', '2026-10-05 02:48:26'),
(18, 14, 4, NULL, 1, '2026-10-09', '14:30:00', 'Control de dolor abdominal', '2026-10-05 02:48:26'),
(19, 13, 8, NULL, 1, '2026-10-12', '09:30:00', 'Revisión de rodilla con radiografía', '2026-10-05 02:48:26'),
(20, 9, 4, NULL, 1, '2026-10-14', '08:30:00', 'Control de glucosa', '2026-10-05 02:48:26'),
(21, 37, 6, NULL, 1, '2026-10-21', '15:00:00', 'dasd', '2026-10-19 02:55:42'),
(22, 37, 38, NULL, 3, '2026-10-20', '10:00:00', 'dfvssfdf', '2026-10-19 03:00:16');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `empresa`
--

CREATE TABLE `empresa` (
  `id` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `empresa`
--

INSERT INTO `empresa` (`id`, `nombre`) VALUES
(1, 'Banco Unión S.A.'),
(2, 'Entel S.A.'),
(3, 'Ferretería El Constructor'),
(4, 'Gobierno Autónomo Municipal de La Paz');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `especialidad`
--

CREATE TABLE `especialidad` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `nombre` varchar(60) NOT NULL,
  `costo_consulta` decimal(8,2) NOT NULL DEFAULT 0.00,
  CONSTRAINT `chk_especialidad_costo` CHECK (`costo_consulta` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `especialidad`
--

INSERT INTO `especialidad` (`id`, `nombre`, `costo_consulta`) VALUES
(1, 'Medicina General', 100.00),
(2, 'Pediatría', 120.00),
(3, 'Cardiología', 200.00),
(4, 'Ginecología', 150.00),
(5, 'Traumatología', 150.00),
(6, 'Medicina Interna', 150.00),
(7, 'Dermatología', 100.00);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `estado_cita`
--

CREATE TABLE `estado_cita` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `nombre` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `estado_cita`
--

INSERT INTO `estado_cita` (`id`, `nombre`) VALUES
(4, 'cancelada'),
(3, 'completada'),
(2, 'confirmada'),
(1, 'pendiente');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `historial`
--

CREATE TABLE `historial` (
  `id` int(10) UNSIGNED NOT NULL,
  `cita_id` int(10) UNSIGNED NOT NULL,
  `diagnostico` text DEFAULT NULL,
  `observacion` text DEFAULT NULL,
  `receta_texto` text DEFAULT NULL,
  `presion_sistolica` smallint(5) UNSIGNED DEFAULT NULL,
  `presion_diastolica` smallint(5) UNSIGNED DEFAULT NULL,
  `peso` decimal(5,2) DEFAULT NULL,
  `talla` decimal(4,2) DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  CONSTRAINT `chk_historial_presion` CHECK ((`presion_sistolica` is null) = (`presion_diastolica` is null))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `historial`
--

INSERT INTO `historial` (`id`, `cita_id`, `diagnostico`, `observacion`, `presion_sistolica`, `presion_diastolica`, `peso`, `talla`, `creado_en`) VALUES
(1, 1, 'Paciente sano. Sin hallazgos relevantes.', 'Se recomienda control anual y mantener actividad física.', NULL, NULL, NULL, NULL, '2026-10-05 02:48:26'),
(2, 2, 'Infección respiratoria aguda.', 'Reposo, hidratación y paracetamol según indicación. Control en una semana.', NULL, NULL, NULL, NULL, '2026-10-05 02:48:26'),
(3, 3, 'Angina de esfuerzo en estudio.', 'Se solicita electrocardiograma y ecocardiograma. Evitar esfuerzos intensos.', NULL, NULL, NULL, NULL, '2026-10-05 02:48:26'),
(4, 4, 'Embarazo de 20 semanas, evolución normal.', 'Continuar con ácido fólico y hierro. Próximo control en 4 semanas.', NULL, NULL, NULL, NULL, '2026-10-05 02:48:26'),
(5, 6, 'Gonartrosis leve de rodilla derecha.', 'Fisioterapia y antiinflamatorios. Solicitar radiografía de control.', NULL, NULL, NULL, NULL, '2026-10-05 02:48:26'),
(6, 7, 'Gastritis aguda.', 'Dieta blanda, protector gástrico. Control en 3 semanas.', NULL, NULL, NULL, NULL, '2026-10-05 02:48:26'),
(7, 8, 'Hipertensión arterial controlada.', 'Mantener tratamiento actual. Dieta baja en sal.', NULL, NULL, NULL, NULL, '2026-10-05 02:48:26'),
(8, 10, 'Control ginecológico normal.', 'Se realiza Papanicolaou. Resultados en 15 días.', NULL, NULL, NULL, NULL, '2026-10-05 02:48:26'),
(9, 22, 'dsad', 'asdda', NULL, NULL, 32.00, 2.40, '2026-10-19 03:01:17');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `horario_medico`
--

CREATE TABLE `horario_medico` (
  `id` int(10) UNSIGNED NOT NULL,
  `medico_id` int(10) UNSIGNED NOT NULL,
  `dia_semana` tinyint(3) UNSIGNED NOT NULL,
  `hora_inicio` time NOT NULL,
  `hora_fin` time NOT NULL,
  CONSTRAINT `chk_horario_dia` CHECK (`dia_semana` between 1 and 7),
  CONSTRAINT `chk_horario_rango` CHECK (`hora_fin` > `hora_inicio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `horario_medico`
--

INSERT INTO `horario_medico` (`id`, `medico_id`, `dia_semana`, `hora_inicio`, `hora_fin`) VALUES
(1, 4, 1, '08:00:00', '12:00:00'),
(2, 4, 3, '08:00:00', '12:00:00'),
(3, 4, 5, '14:00:00', '18:00:00'),
(4, 5, 2, '09:00:00', '13:00:00'),
(5, 5, 4, '09:00:00', '13:00:00'),
(6, 6, 1, '14:00:00', '18:00:00'),
(7, 6, 3, '14:00:00', '18:00:00'),
(8, 7, 2, '08:00:00', '13:00:00'),
(9, 7, 4, '08:00:00', '13:00:00'),
(10, 8, 1, '09:00:00', '13:00:00'),
(11, 8, 5, '09:00:00', '13:00:00'),
(12, 29, 1, '08:00:00', '12:00:00'),
(13, 29, 3, '08:00:00', '12:00:00'),
(14, 30, 2, '14:00:00', '18:00:00'),
(15, 30, 4, '14:00:00', '18:00:00'),
(16, 31, 1, '14:00:00', '18:00:00'),
(17, 31, 5, '08:00:00', '12:00:00'),
(18, 32, 3, '14:00:00', '18:00:00'),
(19, 32, 5, '14:00:00', '18:00:00'),
(20, 42, 1, '08:00:00', '12:00:00'),
(21, 42, 2, '08:00:00', '12:00:00'),
(22, 42, 4, '14:00:00', '18:00:00'),
(23, 43, 3, '14:00:00', '18:00:00'),
(24, 43, 4, '08:00:00', '12:00:00'),
(25, 43, 5, '08:00:00', '12:00:00'),
(26, 44, 1, '08:00:00', '12:00:00'),
(27, 44, 3, '08:00:00', '12:00:00'),
(28, 44, 5, '14:00:00', '18:00:00'),
(29, 45, 2, '14:00:00', '18:00:00'),
(30, 45, 4, '14:00:00', '18:00:00'),
(31, 45, 5, '08:00:00', '12:00:00'),
(32, 46, 2, '08:00:00', '12:00:00'),
(33, 46, 4, '08:00:00', '12:00:00'),
(34, 46, 5, '14:00:00', '18:00:00'),
(35, 47, 1, '14:00:00', '18:00:00'),
(36, 47, 3, '08:00:00', '12:00:00'),
(37, 47, 4, '14:00:00', '18:00:00'),
(38, 48, 1, '08:00:00', '12:00:00'),
(39, 48, 3, '14:00:00', '18:00:00'),
(40, 48, 5, '08:00:00', '12:00:00'),
(41, 49, 2, '08:00:00', '12:00:00'),
(42, 49, 4, '14:00:00', '18:00:00'),
(43, 49, 5, '14:00:00', '18:00:00'),
(44, 50, 1, '14:00:00', '18:00:00'),
(45, 50, 2, '08:00:00', '12:00:00'),
(46, 50, 4, '08:00:00', '12:00:00'),
(47, 51, 3, '08:00:00', '12:00:00'),
(48, 51, 4, '14:00:00', '18:00:00'),
(49, 51, 5, '08:00:00', '12:00:00'),
(50, 52, 1, '08:00:00', '12:00:00'),
(51, 52, 2, '14:00:00', '18:00:00'),
(52, 52, 3, '08:00:00', '12:00:00'),
(53, 53, 3, '14:00:00', '18:00:00'),
(54, 53, 4, '08:00:00', '12:00:00'),
(55, 53, 5, '14:00:00', '18:00:00'),
(56, 54, 1, '14:00:00', '18:00:00'),
(57, 54, 3, '08:00:00', '12:00:00'),
(58, 54, 5, '08:00:00', '12:00:00'),
(59, 55, 2, '08:00:00', '12:00:00'),
(60, 55, 4, '08:00:00', '12:00:00'),
(61, 55, 5, '14:00:00', '18:00:00');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `medicamento`
--

CREATE TABLE `medicamento` (
  `id` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `medicamento`
--

INSERT INTO `medicamento` (`id`, `nombre`) VALUES
(1, 'dsad');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `medico`
--

CREATE TABLE `medico` (
  `usuario_id` int(10) UNSIGNED NOT NULL,
  `especialidad_id` tinyint(3) UNSIGNED NOT NULL,
  `matricula` varchar(30) DEFAULT NULL,
  `disponible` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `medico`
--

INSERT INTO `medico` (`usuario_id`, `especialidad_id`, `matricula`, `disponible`) VALUES
(4, 1, 'MP-1001', 1),
(5, 2, 'MP-1002', 1),
(6, 3, 'MP-1003', 1),
(7, 4, 'MP-1004', 1),
(8, 5, 'MP-1005', 1),
(29, 1, 'MP-2001', 1),
(30, 2, 'MP-2002', 1),
(31, 3, 'MP-2003', 1),
(32, 4, 'MP-2004', 1),
(38, 1, NULL, 1),
(42, 1, 'MP-3001', 1),
(43, 1, 'MP-3002', 1),
(44, 2, 'MP-3003', 1),
(45, 2, 'MP-3004', 1),
(46, 3, 'MP-3005', 1),
(47, 3, 'MP-3006', 1),
(48, 4, 'MP-3007', 1),
(49, 4, 'MP-3008', 1),
(50, 5, 'MP-3009', 1),
(51, 5, 'MP-3010', 1),
(52, 6, 'MP-3011', 1),
(53, 6, 'MP-3012', 1),
(54, 7, 'MP-3013', 1),
(55, 7, 'MP-3014', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `notificacion`
--

CREATE TABLE `notificacion` (
  `id` int(10) UNSIGNED NOT NULL,
  `paciente_id` int(10) UNSIGNED NOT NULL,
  `cita_id` int(10) UNSIGNED DEFAULT NULL,
  `tipo_notificacion_id` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `titulo` varchar(150) NOT NULL,
  `mensaje` text DEFAULT NULL,
  `leida` tinyint(1) NOT NULL DEFAULT 0,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `notificacion`
--

INSERT INTO `notificacion` (`id`, `paciente_id`, `cita_id`, `tipo_notificacion_id`, `titulo`, `mensaje`, `leida`, `creado_en`) VALUES
(1, 9, NULL, 2, 'Cita confirmada', 'Tu cita del 07/10/2026 a las 08:30 con el Dr. Andrés Vargas fue confirmada.', 0, '2026-10-05 02:48:26'),
(2, 10, NULL, 2, 'Cita confirmada', 'Tu cita del 05/10/2026 a las 14:30 con el Dr. Javier Torrez fue confirmada.', 0, '2026-10-05 02:48:26'),
(3, 10, NULL, 3, 'Pago pendiente', 'Tienes un pago pendiente de Bs. 120,00 por reserva de consulta.', 0, '2026-10-05 02:48:26'),
(4, 11, NULL, 1, 'Resultados disponibles', 'Ya puedes ver tu ecocardiograma en la sección Documentos.', 1, '2026-10-05 02:48:26'),
(5, 11, NULL, 3, 'Pago pendiente', 'Tienes un pago pendiente de Bs. 250,00 por ecocardiograma.', 0, '2026-10-05 02:48:26'),
(6, 12, NULL, 1, 'Recordatorio de cita', 'Tu control prenatal es el 08/10/2026 a las 08:30.', 0, '2026-10-05 02:48:26'),
(7, 13, NULL, 4, 'Pago vencido', 'Tu pago de Bs. 70,00 por radiografía de rodilla está vencido.', 0, '2026-10-05 02:48:26'),
(8, 14, NULL, 3, 'Pago pendiente', 'Tienes un pago pendiente de Bs. 150,00 por ecografía abdominal.', 1, '2026-10-05 02:48:26'),
(9, 15, NULL, 4, 'Seguro inactivo', 'Tu seguro figura como inactivo. Comunícate con recepción para regularizarlo.', 0, '2026-10-05 02:48:26'),
(10, 16, NULL, 2, 'Resultados disponibles', 'Tu resultado de Papanicolaou ya está disponible.', 1, '2026-10-05 02:48:26'),
(11, 37, 21, 2, 'Cita agendada', 'Tu cita fue registrada correctamente. Te esperamos puntualmente.', 0, '2026-10-19 02:55:42'),
(12, 37, 22, 2, 'Cita agendada', 'Tu cita fue registrada correctamente. Te esperamos puntualmente.', 0, '2026-10-19 03:00:16'),
(13, 37, 22, 1, 'Diagnóstico disponible', 'El médico ha registrado tu diagnóstico. Puedes verlo en tu historial clínico.', 0, '2026-10-19 03:01:17');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ocupacion`
--

CREATE TABLE `ocupacion` (
  `id` smallint(5) UNSIGNED NOT NULL,
  `nombre` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `ocupacion`
--

INSERT INTO `ocupacion` (`id`, `nombre`) VALUES
(1, 'Contador'),
(2, 'Docente'),
(3, 'Comerciante'),
(4, 'Abogada'),
(5, 'Albañil'),
(6, 'Enfermera'),
(7, 'Ingeniero'),
(8, 'Estudiante'),
(9, 'Jubilado'),
(10, 'Empleado');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `paciente`
--

CREATE TABLE `paciente` (
  `usuario_id` int(10) UNSIGNED NOT NULL,
  `tipo_sangre_id` tinyint(3) UNSIGNED DEFAULT NULL,
  `ocupacion_id` smallint(5) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `paciente`
--

INSERT INTO `paciente` (`usuario_id`, `tipo_sangre_id`, `ocupacion_id`) VALUES
(9, NULL, 1),
(10, NULL, 2),
(11, NULL, 3),
(12, NULL, 4),
(13, NULL, 5),
(14, NULL, 6),
(15, NULL, 7),
(16, NULL, 8),
(17, NULL, 9),
(18, NULL, 8),
(19, NULL, NULL),
(20, NULL, NULL),
(33, NULL, 10),
(34, NULL, 2),
(35, NULL, 8),
(36, NULL, 3),
(37, 1, 8);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `recepcionista`
--

CREATE TABLE `recepcionista` (
  `usuario_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `recepcionista`
--

INSERT INTO `recepcionista` (`usuario_id`) VALUES
(25),
(26),
(27),
(28),
(40),
(41);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `receta`
--

CREATE TABLE `receta` (
  `id` int(10) UNSIGNED NOT NULL,
  `historial_id` int(10) UNSIGNED NOT NULL,
  `medicamento_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `receta`
--

INSERT INTO `receta` (`id`, `historial_id`, `medicamento_id`) VALUES
(1, 9, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `rol`
--

CREATE TABLE `rol` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `nombre` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `rol`
--

INSERT INTO `rol` (`id`, `nombre`) VALUES
(4, 'administrador'),
(2, 'medico'),
(1, 'paciente'),
(3, 'recepcionista');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `seguro`
--

CREATE TABLE `seguro` (
  `id` int(10) UNSIGNED NOT NULL,
  `paciente_id` int(10) UNSIGNED NOT NULL,
  `empresa_id` int(10) UNSIGNED DEFAULT NULL,
  `nro_asegurado` varchar(30) NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `seguro`
--

INSERT INTO `seguro` (`id`, `paciente_id`, `empresa_id`, `nro_asegurado`, `activo`) VALUES
(1, 9, 1, 'CNS-2024-0001', 1),
(2, 10, 4, 'CNS-2024-0002', 1),
(3, 11, 3, 'CNS-2024-0003', 1),
(4, 12, 2, 'CNS-2024-0004', 1),
(5, 13, 3, 'CNS-2024-0005', 1),
(6, 14, 4, 'CNS-2024-0006', 1),
(7, 15, NULL, 'CNS-2024-0007', 0);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tipo_antecedente`
--

CREATE TABLE `tipo_antecedente` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `nombre` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tipo_antecedente`
--

INSERT INTO `tipo_antecedente` (`id`, `nombre`) VALUES
(1, 'enfermedad'),
(2, 'alergia');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tipo_notificacion`
--

CREATE TABLE `tipo_notificacion` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `nombre` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tipo_notificacion`
--

INSERT INTO `tipo_notificacion` (`id`, `nombre`) VALUES
(3, 'advertencia'),
(2, 'exito'),
(1, 'info'),
(4, 'peligro');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tipo_sangre`
--

CREATE TABLE `tipo_sangre` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `nombre` varchar(3) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tipo_sangre`
--

INSERT INTO `tipo_sangre` (`id`, `nombre`) VALUES
(1, 'A+'),
(2, 'A-'),
(3, 'B+'),
(4, 'B-'),
(5, 'AB+'),
(6, 'AB-'),
(7, 'O+'),
(8, 'O-');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario`
--

CREATE TABLE `usuario` (
  `id` int(10) UNSIGNED NOT NULL,
  `rol_id` tinyint(3) UNSIGNED NOT NULL,
  `ci` varchar(20) NOT NULL,
  `nombre` varchar(80) NOT NULL,
  `apellido` varchar(80) NOT NULL,
  `correo` varchar(120) DEFAULT NULL,
  `clave` varchar(255) DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `fecha_nac` date DEFAULT NULL,
  `direccion` varchar(200) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `estado` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuario`
--

INSERT INTO `usuario` (`id`, `rol_id`, `ci`, `nombre`, `apellido`, `correo`, `clave`, `telefono`, `fecha_nac`, `direccion`, `foto`, `estado`, `creado_en`) VALUES
(4, 2, '5632004', 'Andrés', 'Vargas Rojas', 'andres.vargas@cns.bo', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '72345604', NULL, NULL, NULL, 1, '2026-10-05 02:48:26'),
(5, 2, '5632005', 'Patricia', 'Salazar Mendoza', 'patricia.salazar@cns.bo', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '72345605', NULL, NULL, NULL, 1, '2026-10-05 02:48:26'),
(6, 2, '5632006', 'Javier', 'Torrez Camacho', 'javier.torrez@cns.bo', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '72345606', NULL, NULL, NULL, 1, '2026-10-05 02:48:26'),
(7, 2, '5632007', 'Mariana', 'Gutiérrez Ortiz', 'mariana.gutierrez@cns.bo', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '72345607', NULL, NULL, NULL, 1, '2026-10-05 02:48:26'),
(8, 2, '5632008', 'Fernando', 'Ríos Cussi', 'fernando.rios@cns.bo', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '72345608', '1980-03-15', 'Calle 21 de Calacoto Nº 345, La Paz', NULL, 1, '2026-10-05 02:48:26'),
(9, 1, '6743009', 'Juan', 'Pérez Gómez', 'juan.perez@correo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '60123409', '1985-07-22', 'Av. Buenos Aires Nº 1020, La Paz', NULL, 1, '2026-10-05 02:48:26'),
(10, 1, '6743010', 'María', 'Fernández Lima', 'maria.fernandez@correo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '60123410', '1990-11-05', 'Calle Sucre Nº 78, La Paz', NULL, 1, '2026-10-05 02:48:26'),
(11, 1, '6743011', 'Pedro', 'Quispe Mamani', 'pedro.quispe@correo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '60123411', '1962-01-30', 'Zona Villa Fátima, Calle 5 Nº 12, La Paz', NULL, 1, '2026-10-05 02:48:26'),
(12, 1, '6743012', 'Lucía', 'Mendoza Paz', 'lucia.mendoza@correo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '60123412', '1994-09-12', 'Av. Arce Nº 2500, La Paz', NULL, 1, '2026-10-05 02:48:26'),
(13, 1, '6743013', 'Jorge', 'Calle Huanca', 'jorge.calle@correo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '60123413', '1975-05-18', 'Zona Sopocachi, Calle Rosendo Gutiérrez 410', NULL, 1, '2026-10-05 02:48:26'),
(14, 1, '6743014', 'Ana', 'Rojas Vega', 'ana.rojas@correo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '60123414', '1988-12-02', 'Av. Camacho Nº 890, La Paz', NULL, 1, '2026-10-05 02:48:26'),
(15, 1, '6743015', 'Diego', 'Flores Aliaga', 'diego.flores@correo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '60123415', '1970-08-27', 'Zona Obrajes, Calle 3 Nº 150, La Paz', NULL, 1, '2026-10-05 02:48:26'),
(16, 1, '6743016', 'Carmen', 'Ticona Yujra', 'carmen.ticona@correo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '60123416', '1996-04-09', 'Calle Murillo Nº 560, La Paz', NULL, 1, '2026-10-05 02:48:26'),
(17, 1, '6743017', 'Roberto', 'Álvarez Soria', 'roberto.alvarez@correo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '60123417', '1958-10-14', 'Av. 6 de Agosto Nº 2100, La Paz', NULL, 1, '2026-10-05 02:48:26'),
(18, 1, '6743018', 'Sofía', 'Condori Limachi', 'sofia.condori@correo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '60123418', '2001-02-25', 'Zona Miraflores, Calle Pinilla Nº 33', NULL, 1, '2026-10-05 02:48:26'),
(19, 1, '9854019', 'Miguel', 'Tarqui Nina', 'miguel.tarqui@correo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '60123419', '2012-06-30', 'Zona Villa Copacabana, Calle 7 Nº 21', NULL, 1, '2026-10-05 02:48:26'),
(20, 1, '9854020', 'Valeria', 'Nina Copa', 'valeria.nina@correo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '60123420', '2015-09-18', 'Zona Villa Copacabana, Calle 7 Nº 21', NULL, 1, '2026-10-05 02:48:26'),
(21, 4, '7000021', 'Admin', 'Uno Prueba', 'admin1@gmail.com', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '70000021', NULL, NULL, NULL, 1, '2026-10-05 02:52:25'),
(22, 4, '7000022', 'Admin', 'Dos Prueba', 'admin2@gmail.com', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '70000022', NULL, NULL, NULL, 1, '2026-10-05 02:52:25'),
(23, 4, '7000023', 'Admin', 'Tres Prueba', 'admin3@gmail.com', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '70000023', NULL, NULL, NULL, 1, '2026-10-05 02:52:25'),
(24, 4, '7000024', 'Admin', 'Cuatro Prueba', 'admin4@gmail.com', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '70000024', NULL, NULL, NULL, 1, '2026-10-05 02:52:25'),
(25, 3, '7000025', 'Recepcionista', 'Uno Prueba', 'recepcionista1@gmail.com', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '70000025', NULL, NULL, NULL, 1, '2026-10-05 02:52:25'),
(26, 3, '7000026', 'Recepcionista', 'Dos Prueba', 'recepcionista2@gmail.com', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '70000026', NULL, NULL, NULL, 1, '2026-10-05 02:52:25'),
(27, 3, '7000027', 'Recepcionista', 'Tres Prueba', 'recepcionista3@gmail.com', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '70000027', NULL, NULL, NULL, 1, '2026-10-05 02:52:25'),
(28, 3, '7000028', 'Recepcionista', 'Cuatro Prueba', 'recepcionista4@gmail.com', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '70000028', NULL, NULL, NULL, 1, '2026-10-05 02:52:25'),
(29, 2, '7000029', 'Médico', 'Uno Prueba', 'medico1@gmail.com', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '70000029', NULL, NULL, NULL, 1, '2026-10-05 02:52:25'),
(30, 2, '7000030', 'Médico', 'Dos Prueba', 'medico2@gmail.com', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '70000030', NULL, NULL, NULL, 1, '2026-10-05 02:52:25'),
(31, 2, '7000031', 'Médico', 'Tres Prueba', 'medico3@gmail.com', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '70000031', NULL, NULL, NULL, 1, '2026-10-05 02:52:25'),
(32, 2, '7000032', 'Médico', 'Cuatro Prueba', 'medico4@gmail.com', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '70000032', NULL, NULL, NULL, 1, '2026-10-05 02:52:25'),
(33, 1, '7000033', 'Paciente', 'Uno Prueba', 'paciente1@gmail.com', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '70000033', '1990-01-15', 'Calle de Prueba Nº 1, La Paz', NULL, 1, '2026-10-05 02:52:25'),
(34, 1, '7000034', 'Paciente', 'Dos Prueba', 'paciente2@gmail.com', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '70000034', '1985-05-20', 'Calle de Prueba Nº 2, La Paz', NULL, 1, '2026-10-05 02:52:25'),
(35, 1, '7000035', 'Paciente', 'Tres Prueba', 'paciente3@gmail.com', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '70000035', '2000-09-10', 'Calle de Prueba Nº 3, La Paz', NULL, 1, '2026-10-05 02:52:25'),
(36, 1, '7000036', 'Paciente', 'Cuatro Prueba', 'paciente4@gmail.com', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '70000036', '1975-12-01', 'Calle de Prueba Nº 4, La Paz', NULL, 1, '2026-10-05 02:52:25'),
(37, 1, '8000037', 'Matías', 'Valero Fernández', 'valerofernandezmatias@gmail.com', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '70000037', '1998-05-10', 'La Paz', 'perfil_1792378569_6434.jpg', 1, '2026-10-19 04:00:00'),
(38, 2, '8000038', 'Anuar', 'Vargas', 'anuar.vargas@cns.org.bo', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '70000038', '1985-03-12', 'La Paz', NULL, 1, '2026-10-19 04:00:00'),
(39, 4, '8000039', 'Matías', 'Valero', 'matias.valero@cns.com', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '70000039', '1990-01-20', 'La Paz', NULL, 1, '2026-10-19 04:00:00'),
(40, 3, '8000040', 'Sofía', 'Loayza', 'sofia.loayza@cns.rec.bo', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '70000040', '1995-08-15', 'La Paz', NULL, 1, '2026-10-19 04:00:00'),
(41, 3, '23434', 'ja', 'fdsf', 'ja.fdsf@cns.rec.bo', '$2y$10$2Ugx1Glq8Ywk5WXj8Lz0peGoM8hkMawr5U3iCKqRJoo4Frk1X1urS', '', '2026-10-19', '', NULL, 1, '2026-10-19 02:55:02'),
(42, 2, '9100001', 'Ricardo', 'Mendoza Aliaga', 'ricardo.mendoza@cns.org.bo', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '72100001', '1982-04-11', 'La Paz', NULL, 1, '2026-10-19 03:04:37'),
(43, 2, '9100002', 'Daniela', 'Paredes Choque', 'daniela.paredes@cns.org.bo', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '72100002', '1988-09-23', 'La Paz', NULL, 1, '2026-10-19 03:04:37'),
(44, 2, '9100003', 'Gabriela', 'Torrico Rivera', 'gabriela.torrico@cns.org.bo', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '72100003', '1984-02-17', 'La Paz', NULL, 1, '2026-10-19 03:04:37'),
(45, 2, '9100004', 'Sergio', 'Lima Condori', 'sergio.lima@cns.org.bo', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '72100004', '1979-12-05', 'La Paz', NULL, 1, '2026-10-19 03:04:37'),
(46, 2, '9100005', 'Héctor', 'Alanoca Ramos', 'hector.alanoca@cns.org.bo', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '72100005', '1975-06-30', 'La Paz', NULL, 1, '2026-10-19 03:04:37'),
(47, 2, '9100006', 'Lorena', 'Vega Montaño', 'lorena.vega@cns.org.bo', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '72100006', '1986-10-14', 'La Paz', NULL, 1, '2026-10-19 03:04:37'),
(48, 2, '9100007', 'Verónica', 'Rojas Cardozo', 'veronica.rojas@cns.org.bo', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '72100007', '1983-03-08', 'La Paz', NULL, 1, '2026-10-19 03:04:37'),
(49, 2, '9100008', 'Paola', 'Zeballos Arce', 'paola.zeballos@cns.org.bo', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '72100008', '1990-07-19', 'La Paz', NULL, 1, '2026-10-19 03:04:37'),
(50, 2, '9100009', 'Marcelo', 'Gutiérrez Barrientos', 'marcelo.gutierrez@cns.org.bo', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '72100009', '1978-01-25', 'La Paz', NULL, 1, '2026-10-19 03:04:37'),
(51, 2, '9100010', 'Álvaro', 'Choque Villca', 'alvaro.choque@cns.org.bo', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '72100010', '1987-11-02', 'La Paz', NULL, 1, '2026-10-19 03:04:37'),
(52, 2, '9100011', 'Natalia', 'Fuentes Durán', 'natalia.fuentes@cns.org.bo', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '72100011', '1981-05-27', 'La Paz', NULL, 1, '2026-10-19 03:04:37'),
(53, 2, '9100012', 'Jorge', 'Salinas Pinto', 'jorge.salinas@cns.org.bo', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '72100012', '1976-08-13', 'La Paz', NULL, 1, '2026-10-19 03:04:37'),
(54, 2, '9100013', 'Camila', 'Orellana Soria', 'camila.orellana@cns.org.bo', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '72100013', '1989-12-21', 'La Paz', NULL, 1, '2026-10-19 03:04:37'),
(55, 2, '9100014', 'Rodrigo', 'Apaza Lazo', 'rodrigo.apaza@cns.org.bo', '$2y$10$./ABCDEFGHIJKLMNOPQRSOP7dl9Dbl9Ni05dO7mWijVg5wepwXZh2', '72100014', '1985-04-03', 'La Paz', NULL, 1, '2026-10-19 03:04:37');

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vw_agenda_citas`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vw_agenda_citas` (
`cita_id` int(10) unsigned
,`fecha` date
,`hora` time
,`paciente_ci` varchar(20)
,`paciente` varchar(161)
,`medico` varchar(161)
,`especialidad` varchar(60)
,`estado` varchar(20)
,`motivo` varchar(255)
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vw_antecedentes_paciente`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vw_antecedentes_paciente` (
`paciente_id` int(10) unsigned
,`ci` varchar(20)
,`paciente` varchar(161)
,`tipo_sangre` varchar(3)
,`enfermedades` mediumtext
,`alergias` mediumtext
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vw_citas_detalle`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vw_citas_detalle` (
`cita_id` int(10) unsigned
,`fecha` date
,`hora` time
,`motivo` varchar(255)
,`creado_en` timestamp
,`paciente_id` int(10) unsigned
,`paciente_ci` varchar(20)
,`paciente_nombre` varchar(80)
,`paciente_apellido` varchar(80)
,`paciente_creado_en` timestamp
,`medico_id` int(10) unsigned
,`medico_nombre` varchar(80)
,`medico_apellido` varchar(80)
,`especialidad_id` tinyint(3) unsigned
,`especialidad` varchar(60)
,`costo_consulta` decimal(8,2)
,`recepcionista_id` int(10) unsigned
,`estado` varchar(20)
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vw_citas_por_especialidad`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vw_citas_por_especialidad` (
`especialidad` varchar(60)
,`total_citas` bigint(21)
,`pendientes` decimal(23,0)
,`confirmadas` decimal(23,0)
,`completadas` decimal(23,0)
,`canceladas` decimal(23,0)
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vw_citas_proximas`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vw_citas_proximas` (
`cita_id` int(10) unsigned
,`fecha` date
,`hora` time
,`dias_restantes` int(7)
,`paciente` varchar(161)
,`telefono_paciente` varchar(20)
,`medico` varchar(161)
,`especialidad` varchar(60)
,`estado` varchar(20)
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vw_historial_clinico`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vw_historial_clinico` (
`historial_id` int(10) unsigned
,`cita_id` int(10) unsigned
,`fecha` date
,`paciente` varchar(161)
,`medico` varchar(161)
,`especialidad` varchar(60)
,`diagnostico` text
,`observacion` text
,`presion_arterial` varchar(20)
,`peso` decimal(5,2)
,`talla` decimal(4,2)
,`imc` decimal(9,1)
,`num_medicamentos` bigint(21)
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vw_horario_medicos`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vw_horario_medicos` (
`medico` varchar(161)
,`especialidad` varchar(60)
,`dia` varchar(9)
,`dia_semana` tinyint(3) unsigned
,`hora_inicio` time
,`hora_fin` time
,`disponibilidad` varchar(13)
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vw_medico_perfil`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vw_medico_perfil` (
`id` int(10) unsigned
,`medico_id` int(10) unsigned
,`rol` varchar(6)
,`ci` varchar(20)
,`nombre` varchar(80)
,`apellido` varchar(80)
,`correo` varchar(120)
,`telefono` varchar(20)
,`fecha_nac` date
,`direccion` varchar(200)
,`foto` varchar(255)
,`estado` tinyint(1)
,`matricula` varchar(30)
,`especialidad_id` tinyint(3) unsigned
,`especialidad` varchar(60)
,`costo_consulta` decimal(8,2)
,`disponible` tinyint(1)
,`horario` mediumtext
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vw_notificaciones_resumen`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vw_notificaciones_resumen` (
`paciente_id` int(10) unsigned
,`paciente` varchar(161)
,`total_notificaciones` bigint(21)
,`no_leidas` decimal(23,0)
,`ultima_notificacion` timestamp
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vw_paciente_perfil`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vw_paciente_perfil` (
`paciente_id` int(10) unsigned
,`ci` varchar(20)
,`paciente` varchar(161)
,`fecha_nac` date
,`edad` bigint(21)
,`telefono` varchar(20)
,`tipo_sangre` varchar(3)
,`ocupacion` varchar(100)
,`empresa_seguro` varchar(100)
,`nro_asegurado` varchar(30)
,`estado_seguro` varchar(10)
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vw_pagos_paciente`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vw_pagos_paciente` (
`id` int(10) unsigned
,`paciente_id` int(10) unsigned
,`concepto` varchar(69)
,`monto` decimal(8,2)
,`estado` varchar(9)
,`fecha` date
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vw_usuarios_roles`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vw_usuarios_roles` (
`id` int(10) unsigned
,`rol_id` tinyint(3) unsigned
,`rol` varchar(20)
,`ci` varchar(20)
,`nombre` varchar(80)
,`apellido` varchar(80)
,`correo` varchar(120)
,`telefono` varchar(20)
,`fecha_nac` date
,`direccion` varchar(200)
,`foto` varchar(255)
,`estado` tinyint(1)
,`creado_en` timestamp
,`medico_id` int(10) unsigned
,`matricula` varchar(30)
,`especialidad_id` tinyint(3) unsigned
,`especialidad_nombre` varchar(60)
,`ocupacion` varchar(100)
,`tipo_sangre` varchar(3)
);

-- --------------------------------------------------------

--
-- Estructura para la vista `vw_agenda_citas`
--
DROP TABLE IF EXISTS `vw_agenda_citas`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_agenda_citas`  AS SELECT `c`.`id` AS `cita_id`, `c`.`fecha` AS `fecha`, `c`.`hora` AS `hora`, `up`.`ci` AS `paciente_ci`, concat(`up`.`nombre`,' ',`up`.`apellido`) AS `paciente`, concat(`um`.`nombre`,' ',`um`.`apellido`) AS `medico`, `e`.`nombre` AS `especialidad`, `ec`.`nombre` AS `estado`, `c`.`motivo` AS `motivo` FROM (((((`cita` `c` join `usuario` `up` on(`up`.`id` = `c`.`paciente_id`)) join `usuario` `um` on(`um`.`id` = `c`.`medico_id`)) join `medico` `m` on(`m`.`usuario_id` = `c`.`medico_id`)) join `especialidad` `e` on(`e`.`id` = `m`.`especialidad_id`)) join `estado_cita` `ec` on(`ec`.`id` = `c`.`estado_cita_id`)) ORDER BY `c`.`fecha` ASC, `c`.`hora` ASC ;

-- --------------------------------------------------------

--
-- Estructura para la vista `vw_antecedentes_paciente`
--
DROP TABLE IF EXISTS `vw_antecedentes_paciente`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_antecedentes_paciente`  AS SELECT `u`.`id` AS `paciente_id`, `u`.`ci` AS `ci`, concat(`u`.`nombre`,' ',`u`.`apellido`) AS `paciente`, `ts`.`nombre` AS `tipo_sangre`, group_concat(case when `ta`.`nombre` = 'enfermedad' then `a`.`descripcion` end separator '; ') AS `enfermedades`, group_concat(case when `ta`.`nombre` = 'alergia' then `a`.`descripcion` end separator '; ') AS `alergias` FROM `paciente` `pa` join `usuario` `u` on(`u`.`id` = `pa`.`usuario_id`) left join `tipo_sangre` `ts` on(`ts`.`id` = `pa`.`tipo_sangre_id`) left join `antecedente` `a` on(`a`.`paciente_id` = `pa`.`usuario_id`) left join `tipo_antecedente` `ta` on(`ta`.`id` = `a`.`tipo_antecedente_id`) GROUP BY `u`.`id`, `u`.`ci`, `u`.`nombre`, `u`.`apellido`, `ts`.`nombre` ORDER BY `u`.`apellido` ASC, `u`.`nombre` ASC ;

-- --------------------------------------------------------

--
-- Estructura para la vista `vw_citas_detalle`
--
DROP TABLE IF EXISTS `vw_citas_detalle`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_citas_detalle`  AS SELECT `c`.`id` AS `cita_id`, `c`.`fecha` AS `fecha`, `c`.`hora` AS `hora`, `c`.`motivo` AS `motivo`, `c`.`creado_en` AS `creado_en`, `c`.`paciente_id` AS `paciente_id`, `up`.`ci` AS `paciente_ci`, `up`.`nombre` AS `paciente_nombre`, `up`.`apellido` AS `paciente_apellido`, `up`.`creado_en` AS `paciente_creado_en`, `c`.`medico_id` AS `medico_id`, `um`.`nombre` AS `medico_nombre`, `um`.`apellido` AS `medico_apellido`, `m`.`especialidad_id` AS `especialidad_id`, `e`.`nombre` AS `especialidad`, `e`.`costo_consulta` AS `costo_consulta`, `c`.`recepcionista_id` AS `recepcionista_id`, `ec`.`nombre` AS `estado` FROM (((((`cita` `c` join `usuario` `up` on(`up`.`id` = `c`.`paciente_id`)) join `usuario` `um` on(`um`.`id` = `c`.`medico_id`)) join `medico` `m` on(`m`.`usuario_id` = `c`.`medico_id`)) join `especialidad` `e` on(`e`.`id` = `m`.`especialidad_id`)) join `estado_cita` `ec` on(`ec`.`id` = `c`.`estado_cita_id`)) ;

-- --------------------------------------------------------

--
-- Estructura para la vista `vw_citas_por_especialidad`
--
DROP TABLE IF EXISTS `vw_citas_por_especialidad`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_citas_por_especialidad`  AS SELECT `e`.`nombre` AS `especialidad`, count(`c`.`id`) AS `total_citas`, coalesce(sum(`ec`.`nombre` = 'pendiente'),0) AS `pendientes`, coalesce(sum(`ec`.`nombre` = 'confirmada'),0) AS `confirmadas`, coalesce(sum(`ec`.`nombre` = 'completada'),0) AS `completadas`, coalesce(sum(`ec`.`nombre` = 'cancelada'),0) AS `canceladas` FROM (((`especialidad` `e` left join `medico` `m` on(`m`.`especialidad_id` = `e`.`id`)) left join `cita` `c` on(`c`.`medico_id` = `m`.`usuario_id`)) left join `estado_cita` `ec` on(`ec`.`id` = `c`.`estado_cita_id`)) GROUP BY `e`.`id`, `e`.`nombre` ORDER BY count(`c`.`id`) DESC, `e`.`nombre` ASC ;

-- --------------------------------------------------------

--
-- Estructura para la vista `vw_citas_proximas`
--
DROP TABLE IF EXISTS `vw_citas_proximas`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_citas_proximas`  AS SELECT `c`.`id` AS `cita_id`, `c`.`fecha` AS `fecha`, `c`.`hora` AS `hora`, to_days(`c`.`fecha`) - to_days(curdate()) AS `dias_restantes`, concat(`up`.`nombre`,' ',`up`.`apellido`) AS `paciente`, `up`.`telefono` AS `telefono_paciente`, concat(`um`.`nombre`,' ',`um`.`apellido`) AS `medico`, `e`.`nombre` AS `especialidad`, `ec`.`nombre` AS `estado` FROM (((((`cita` `c` join `usuario` `up` on(`up`.`id` = `c`.`paciente_id`)) join `usuario` `um` on(`um`.`id` = `c`.`medico_id`)) join `medico` `m` on(`m`.`usuario_id` = `c`.`medico_id`)) join `especialidad` `e` on(`e`.`id` = `m`.`especialidad_id`)) join `estado_cita` `ec` on(`ec`.`id` = `c`.`estado_cita_id`)) WHERE `c`.`fecha` >= curdate() AND `ec`.`nombre` in ('pendiente','confirmada') ORDER BY `c`.`fecha` ASC, `c`.`hora` ASC ;

-- --------------------------------------------------------

--
-- Estructura para la vista `vw_historial_clinico`
--
DROP TABLE IF EXISTS `vw_historial_clinico`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_historial_clinico`  AS SELECT `h`.`id` AS `historial_id`, `c`.`id` AS `cita_id`, `c`.`fecha` AS `fecha`, concat(`up`.`nombre`,' ',`up`.`apellido`) AS `paciente`, concat(`um`.`nombre`,' ',`um`.`apellido`) AS `medico`, `e`.`nombre` AS `especialidad`, `h`.`diagnostico` AS `diagnostico`, `h`.`observacion` AS `observacion`, CASE WHEN `h`.`presion_sistolica` is not null AND `h`.`presion_diastolica` is not null THEN concat(`h`.`presion_sistolica`,'/',`h`.`presion_diastolica`) END AS `presion_arterial`, `h`.`peso` AS `peso`, `h`.`talla` AS `talla`, CASE WHEN `h`.`peso` is not null AND `h`.`talla` is not null THEN round(`h`.`peso` / (`h`.`talla` * `h`.`talla`),1) END AS `imc`, (select count(0) from `receta` `r` where `r`.`historial_id` = `h`.`id`) AS `num_medicamentos` FROM (((((`historial` `h` join `cita` `c` on(`c`.`id` = `h`.`cita_id`)) join `usuario` `up` on(`up`.`id` = `c`.`paciente_id`)) join `usuario` `um` on(`um`.`id` = `c`.`medico_id`)) join `medico` `m` on(`m`.`usuario_id` = `c`.`medico_id`)) join `especialidad` `e` on(`e`.`id` = `m`.`especialidad_id`)) ORDER BY `c`.`fecha` DESC ;

-- --------------------------------------------------------

--
-- Estructura para la vista `vw_horario_medicos`
--
DROP TABLE IF EXISTS `vw_horario_medicos`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_horario_medicos`  AS SELECT concat(`u`.`nombre`,' ',`u`.`apellido`) AS `medico`, `e`.`nombre` AS `especialidad`, elt(`h`.`dia_semana`,'Lunes','Martes','Miercoles','Jueves','Viernes','Sabado','Domingo') AS `dia`, `h`.`dia_semana` AS `dia_semana`, `h`.`hora_inicio` AS `hora_inicio`, `h`.`hora_fin` AS `hora_fin`, if(`m`.`disponible` = 1,'Disponible','No disponible') AS `disponibilidad` FROM (((`horario_medico` `h` join `medico` `m` on(`m`.`usuario_id` = `h`.`medico_id`)) join `usuario` `u` on(`u`.`id` = `m`.`usuario_id`)) join `especialidad` `e` on(`e`.`id` = `m`.`especialidad_id`)) ORDER BY concat(`u`.`nombre`,' ',`u`.`apellido`) ASC, `h`.`dia_semana` ASC, `h`.`hora_inicio` ASC ;

-- --------------------------------------------------------

--
-- Estructura para la vista `vw_medico_perfil`
--
DROP TABLE IF EXISTS `vw_medico_perfil`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_medico_perfil`  AS SELECT `u`.`id` AS `id`, `u`.`id` AS `medico_id`, 'medico' AS `rol`, `u`.`ci` AS `ci`, `u`.`nombre` AS `nombre`, `u`.`apellido` AS `apellido`, `u`.`correo` AS `correo`, `u`.`telefono` AS `telefono`, `u`.`fecha_nac` AS `fecha_nac`, `u`.`direccion` AS `direccion`, `u`.`foto` AS `foto`, `u`.`estado` AS `estado`, `m`.`matricula` AS `matricula`, `m`.`especialidad_id` AS `especialidad_id`, `e`.`nombre` AS `especialidad`, `e`.`costo_consulta` AS `costo_consulta`, `m`.`disponible` AS `disponible`, (select group_concat(concat(elt(`h`.`dia_semana`,'Lun','Mar','Mié','Jue','Vie','Sáb','Dom'),' ',date_format(`h`.`hora_inicio`,'%H:%i'),'-',date_format(`h`.`hora_fin`,'%H:%i')) order by `h`.`dia_semana` ASC,`h`.`hora_inicio` ASC separator ', ') from `horario_medico` `h` where `h`.`medico_id` = `m`.`usuario_id`) AS `horario` FROM ((`medico` `m` join `usuario` `u` on(`u`.`id` = `m`.`usuario_id`)) join `especialidad` `e` on(`e`.`id` = `m`.`especialidad_id`)) ;

-- --------------------------------------------------------

--
-- Estructura para la vista `vw_notificaciones_resumen`
--
DROP TABLE IF EXISTS `vw_notificaciones_resumen`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_notificaciones_resumen`  AS SELECT `u`.`id` AS `paciente_id`, concat(`u`.`nombre`,' ',`u`.`apellido`) AS `paciente`, count(`n`.`id`) AS `total_notificaciones`, coalesce(sum(`n`.`leida` = 0),0) AS `no_leidas`, max(`n`.`creado_en`) AS `ultima_notificacion` FROM ((`paciente` `pa` join `usuario` `u` on(`u`.`id` = `pa`.`usuario_id`)) left join `notificacion` `n` on(`n`.`paciente_id` = `pa`.`usuario_id`)) GROUP BY `u`.`id`, `u`.`nombre`, `u`.`apellido` ORDER BY coalesce(sum(`n`.`leida` = 0),0) DESC, concat(`u`.`nombre`,' ',`u`.`apellido`) ASC ;

-- --------------------------------------------------------

--
-- Estructura para la vista `vw_paciente_perfil`
--
DROP TABLE IF EXISTS `vw_paciente_perfil`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_paciente_perfil`  AS SELECT `u`.`id` AS `paciente_id`, `u`.`ci` AS `ci`, concat(`u`.`nombre`,' ',`u`.`apellido`) AS `paciente`, `u`.`fecha_nac` AS `fecha_nac`, timestampdiff(YEAR,`u`.`fecha_nac`,curdate()) AS `edad`, `u`.`telefono` AS `telefono`, `ts`.`nombre` AS `tipo_sangre`, `oc`.`nombre` AS `ocupacion`, coalesce(`emp`.`nombre`,'Sin seguro') AS `empresa_seguro`, `s`.`nro_asegurado` AS `nro_asegurado`, CASE WHEN `s`.`id` is null THEN 'Sin seguro' WHEN `s`.`activo` = 1 THEN 'Activo' ELSE 'Inactivo' END AS `estado_seguro` FROM `paciente` `pa` join `usuario` `u` on(`u`.`id` = `pa`.`usuario_id`) left join `tipo_sangre` `ts` on(`ts`.`id` = `pa`.`tipo_sangre_id`) left join `ocupacion` `oc` on(`oc`.`id` = `pa`.`ocupacion_id`) left join `seguro` `s` on(`s`.`paciente_id` = `pa`.`usuario_id`) left join `empresa` `emp` on(`emp`.`id` = `s`.`empresa_id`) ORDER BY `u`.`apellido` ASC, `u`.`nombre` ASC ;

-- --------------------------------------------------------

--
-- Estructura para la vista `vw_pagos_paciente`
--
DROP TABLE IF EXISTS `vw_pagos_paciente`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_pagos_paciente`  AS SELECT `c`.`id` AS `id`, `c`.`paciente_id` AS `paciente_id`, concat('Consulta ',`e`.`nombre`) AS `concepto`, `e`.`costo_consulta` AS `monto`, CASE WHEN `ec`.`nombre` = 'completada' THEN 'pagado' WHEN `c`.`fecha` < curdate() THEN 'vencido' ELSE 'pendiente' END AS `estado`, `c`.`fecha` AS `fecha` FROM (((`cita` `c` join `medico` `m` on(`m`.`usuario_id` = `c`.`medico_id`)) join `especialidad` `e` on(`e`.`id` = `m`.`especialidad_id`)) join `estado_cita` `ec` on(`ec`.`id` = `c`.`estado_cita_id`)) WHERE `ec`.`nombre` <> 'cancelada' ;

-- --------------------------------------------------------

--
-- Estructura para la vista `vw_usuarios_roles`
--
DROP TABLE IF EXISTS `vw_usuarios_roles`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_usuarios_roles`  AS SELECT `u`.`id` AS `id`, `u`.`rol_id` AS `rol_id`, CASE `r`.`nombre` WHEN 'administrador' THEN 'admin' ELSE `r`.`nombre` END AS `rol`, `u`.`ci` AS `ci`, `u`.`nombre` AS `nombre`, `u`.`apellido` AS `apellido`, `u`.`correo` AS `correo`, `u`.`telefono` AS `telefono`, `u`.`fecha_nac` AS `fecha_nac`, `u`.`direccion` AS `direccion`, `u`.`foto` AS `foto`, `u`.`estado` AS `estado`, `u`.`creado_en` AS `creado_en`, `m`.`usuario_id` AS `medico_id`, `m`.`matricula` AS `matricula`, `m`.`especialidad_id` AS `especialidad_id`, `e`.`nombre` AS `especialidad_nombre`, `oc`.`nombre` AS `ocupacion`, `ts`.`nombre` AS `tipo_sangre` FROM `usuario` `u` join `rol` `r` on(`r`.`id` = `u`.`rol_id`) left join `medico` `m` on(`m`.`usuario_id` = `u`.`id`) left join `especialidad` `e` on(`e`.`id` = `m`.`especialidad_id`) left join `paciente` `pa` on(`pa`.`usuario_id` = `u`.`id`) left join `tipo_sangre` `ts` on(`ts`.`id` = `pa`.`tipo_sangre_id`) left join `ocupacion` `oc` on(`oc`.`id` = `pa`.`ocupacion_id`) ;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `administrador`
--
ALTER TABLE `administrador`
  ADD PRIMARY KEY (`usuario_id`);

--
-- Indices de la tabla `antecedente`
--
ALTER TABLE `antecedente`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_antecedente` (`paciente_id`,`tipo_antecedente_id`,`descripcion`),
  ADD KEY `idx_antecedente_tipo` (`tipo_antecedente_id`);

--
-- Indices de la tabla `cita`
--
ALTER TABLE `cita`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_cita_medico_horario` (`medico_id`,`fecha`,`hora`),
  ADD UNIQUE KEY `uq_cita_paciente_horario` (`paciente_id`,`fecha`,`hora`),
  ADD KEY `idx_cita_fecha` (`fecha`),
  ADD KEY `idx_cita_estado` (`estado_cita_id`),
  ADD KEY `idx_cita_recepcionista` (`recepcionista_id`);

--
-- Indices de la tabla `empresa`
--
ALTER TABLE `empresa`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_empresa_nombre` (`nombre`);

--
-- Indices de la tabla `especialidad`
--
ALTER TABLE `especialidad`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_especialidad_nombre` (`nombre`);

--
-- Indices de la tabla `estado_cita`
--
ALTER TABLE `estado_cita`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_estado_cita_nombre` (`nombre`);

--
-- Indices de la tabla `historial`
--
ALTER TABLE `historial`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_historial_cita` (`cita_id`);

--
-- Indices de la tabla `horario_medico`
--
ALTER TABLE `horario_medico`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_horario` (`medico_id`,`dia_semana`,`hora_inicio`);

--
-- Indices de la tabla `medico`
--
ALTER TABLE `medico`
  ADD PRIMARY KEY (`usuario_id`),
  ADD UNIQUE KEY `uq_medico_matricula` (`matricula`),
  ADD KEY `idx_medico_especialidad` (`especialidad_id`);

--
-- Indices de la tabla `notificacion`
--
ALTER TABLE `notificacion`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notif_paciente` (`paciente_id`,`leida`),
  ADD KEY `idx_notif_cita` (`cita_id`),
  ADD KEY `idx_notif_tipo` (`tipo_notificacion_id`);

--
-- Indices de la tabla `paciente`
--
ALTER TABLE `paciente`
  ADD PRIMARY KEY (`usuario_id`),
  ADD KEY `idx_paciente_tipo_sangre` (`tipo_sangre_id`),
  ADD KEY `idx_paciente_ocupacion` (`ocupacion_id`);

--
-- Indices de la tabla `recepcionista`
--
ALTER TABLE `recepcionista`
  ADD PRIMARY KEY (`usuario_id`);

--
-- Indices de la tabla `receta`
--
ALTER TABLE `receta`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_receta_historial_medicamento` (`historial_id`,`medicamento_id`),
  ADD KEY `idx_receta_medicamento` (`medicamento_id`);

--
-- Indices de la tabla `rol`
--
ALTER TABLE `rol`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_rol_nombre` (`nombre`);

--
-- Indices de la tabla `seguro`
--
ALTER TABLE `seguro`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_seguro_paciente` (`paciente_id`),
  ADD UNIQUE KEY `uq_seguro_nro` (`nro_asegurado`),
  ADD KEY `idx_seguro_empresa` (`empresa_id`);

--
-- Indices de la tabla `tipo_notificacion`
--
ALTER TABLE `tipo_notificacion`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_tipo_notificacion_nombre` (`nombre`);

--
-- Indices de la tabla `usuario`
--
ALTER TABLE `usuario`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_usuario_ci` (`ci`),
  ADD UNIQUE KEY `uq_usuario_correo` (`correo`),
  ADD KEY `idx_usuario_rol` (`rol_id`);

--
-- Indices de la tabla `medicamento`
--
ALTER TABLE `medicamento`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_medicamento_nombre` (`nombre`);

--
-- Indices de la tabla `ocupacion`
--
ALTER TABLE `ocupacion`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_ocupacion_nombre` (`nombre`);

--
-- Indices de la tabla `tipo_antecedente`
--
ALTER TABLE `tipo_antecedente`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_tipo_antecedente_nombre` (`nombre`);

--
-- Indices de la tabla `tipo_sangre`
--
ALTER TABLE `tipo_sangre`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_tipo_sangre_nombre` (`nombre`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `antecedente`
--
ALTER TABLE `antecedente`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `cita`
--
ALTER TABLE `cita`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT de la tabla `empresa`
--
ALTER TABLE `empresa`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `especialidad`
--
ALTER TABLE `especialidad`
  MODIFY `id` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `estado_cita`
--
ALTER TABLE `estado_cita`
  MODIFY `id` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `historial`
--
ALTER TABLE `historial`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `horario_medico`
--
ALTER TABLE `horario_medico`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `notificacion`
--
ALTER TABLE `notificacion`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT de la tabla `receta`
--
ALTER TABLE `receta`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `rol`
--
ALTER TABLE `rol`
  MODIFY `id` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `seguro`
--
ALTER TABLE `seguro`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `tipo_notificacion`
--
ALTER TABLE `tipo_notificacion`
  MODIFY `id` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `usuario`
--
ALTER TABLE `usuario`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=56;

--
-- AUTO_INCREMENT de la tabla `medicamento`
--
ALTER TABLE `medicamento`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `ocupacion`
--
ALTER TABLE `ocupacion`
  MODIFY `id` smallint(5) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `tipo_antecedente`
--
ALTER TABLE `tipo_antecedente`
  MODIFY `id` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `tipo_sangre`
--
ALTER TABLE `tipo_sangre`
  MODIFY `id` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `administrador`
--
ALTER TABLE `administrador`
  ADD CONSTRAINT `fk_administrador_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuario` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `antecedente`
--
ALTER TABLE `antecedente`
  ADD CONSTRAINT `fk_antecedente_paciente` FOREIGN KEY (`paciente_id`) REFERENCES `paciente` (`usuario_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_antecedente_tipo` FOREIGN KEY (`tipo_antecedente_id`) REFERENCES `tipo_antecedente` (`id`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `cita`
--
ALTER TABLE `cita`
  ADD CONSTRAINT `fk_cita_estado` FOREIGN KEY (`estado_cita_id`) REFERENCES `estado_cita` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cita_medico` FOREIGN KEY (`medico_id`) REFERENCES `medico` (`usuario_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cita_paciente` FOREIGN KEY (`paciente_id`) REFERENCES `paciente` (`usuario_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cita_recepcionista` FOREIGN KEY (`recepcionista_id`) REFERENCES `recepcionista` (`usuario_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `historial`
--
ALTER TABLE `historial`
  ADD CONSTRAINT `fk_historial_cita` FOREIGN KEY (`cita_id`) REFERENCES `cita` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `horario_medico`
--
ALTER TABLE `horario_medico`
  ADD CONSTRAINT `fk_horario_medico` FOREIGN KEY (`medico_id`) REFERENCES `medico` (`usuario_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `medico`
--
ALTER TABLE `medico`
  ADD CONSTRAINT `fk_medico_especialidad` FOREIGN KEY (`especialidad_id`) REFERENCES `especialidad` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_medico_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuario` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `notificacion`
--
ALTER TABLE `notificacion`
  ADD CONSTRAINT `fk_notif_cita` FOREIGN KEY (`cita_id`) REFERENCES `cita` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_notif_paciente` FOREIGN KEY (`paciente_id`) REFERENCES `paciente` (`usuario_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_notif_tipo` FOREIGN KEY (`tipo_notificacion_id`) REFERENCES `tipo_notificacion` (`id`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `paciente`
--
ALTER TABLE `paciente`
  ADD CONSTRAINT `fk_paciente_ocupacion` FOREIGN KEY (`ocupacion_id`) REFERENCES `ocupacion` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_paciente_tipo_sangre` FOREIGN KEY (`tipo_sangre_id`) REFERENCES `tipo_sangre` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_paciente_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuario` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `recepcionista`
--
ALTER TABLE `recepcionista`
  ADD CONSTRAINT `fk_recepcionista_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuario` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `receta`
--
ALTER TABLE `receta`
  ADD CONSTRAINT `fk_receta_historial` FOREIGN KEY (`historial_id`) REFERENCES `historial` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_receta_medicamento` FOREIGN KEY (`medicamento_id`) REFERENCES `medicamento` (`id`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `seguro`
--
ALTER TABLE `seguro`
  ADD CONSTRAINT `fk_seguro_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresa` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_seguro_paciente` FOREIGN KEY (`paciente_id`) REFERENCES `paciente` (`usuario_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `usuario`
--
ALTER TABLE `usuario`
  ADD CONSTRAINT `fk_usuario_rol` FOREIGN KEY (`rol_id`) REFERENCES `rol` (`id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

SET NAMES utf8mb4;
-- Recuperación de cuenta por código enviado al correo.
-- Ejecutar una vez sobre la base `cns_sistema_v2` (phpMyAdmin > SQL).
-- Nota: si no la ejecutas, el sistema crea esta tabla automáticamente la primera vez
-- que alguien usa "¿Olvidaste tu contraseña?" (siempre que el usuario de MySQL pueda crear tablas).

CREATE TABLE IF NOT EXISTS `recuperacion_clave` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario_id` int(10) UNSIGNED NOT NULL,
  `codigo_hash` varchar(255) NOT NULL,          -- el código NUNCA se guarda en claro
  `expira_ts` int(10) UNSIGNED NOT NULL,        -- unix time en que vence el código
  `creado_ts` int(10) UNSIGNED NOT NULL,        -- unix time en que se generó
  `intentos` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `usado` tinyint(1) NOT NULL DEFAULT 0,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_recuperacion_usuario` (`usuario_id`, `usado`),
  CONSTRAINT `fk_recuperacion_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuario` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  MIGRACIÓN: apellido  ->  ap_paterno + ap_materno
--
--  CÓMO EJECUTARLO
--    1) Haz un respaldo de la base.
--    2) Selecciona tu base de datos en phpMyAdmin.
--    3) Pestaña "Importar" (o "SQL") -> este archivo -> Continuar.
--    (es re-ejecutable: revisa qué existe antes de tocar nada)
--
--  QUÉ HACE
--    - Crea usuario.ap_paterno y usuario.ap_materno si no existen.
--    - Si todavía hay datos en `apellido`, los reparte: primera palabra
--      = paterno, el resto = materno (revisa los casos raros a mano).
--    - Deja `apellido` como columna CALCULADA (paterno + materno) para que
--      vistas, triggers y reportes que aún leen `apellido` sigan funcionando.
--    - Actualiza la vista vw_usuarios_roles (agrega ap_paterno / ap_materno).
--    - Reemplaza sp_registrar_usuario por la versión con los dos apellidos.
--
--  Requiere MariaDB 10.4+ (XAMPP) .
-- =====================================================================

SET NAMES utf8mb4;

DROP PROCEDURE IF EXISTS tmp_migrar_apellidos;

DELIMITER $$
CREATE PROCEDURE tmp_migrar_apellidos()
BEGIN
    DECLARE v_pat INT DEFAULT 0;
    DECLARE v_mat INT DEFAULT 0;
    DECLARE v_ape INT DEFAULT 0;
    DECLARE v_ape_gen INT DEFAULT 0;

    SELECT COUNT(*) INTO v_pat FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuario' AND COLUMN_NAME = 'ap_paterno';
    SELECT COUNT(*) INTO v_mat FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuario' AND COLUMN_NAME = 'ap_materno';
    SELECT COUNT(*) INTO v_ape FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuario' AND COLUMN_NAME = 'apellido';
    SELECT COUNT(*) INTO v_ape_gen FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuario' AND COLUMN_NAME = 'apellido'
       AND GENERATION_EXPRESSION IS NOT NULL AND GENERATION_EXPRESSION <> '';

    IF v_pat = 0 THEN
        ALTER TABLE usuario ADD COLUMN ap_paterno VARCHAR(80) NOT NULL DEFAULT '' AFTER nombre;
    END IF;
    IF v_mat = 0 THEN
        ALTER TABLE usuario ADD COLUMN ap_materno VARCHAR(80) NULL AFTER ap_paterno;
    END IF;

    -- Hay un `apellido` normal (no calculado): pasar sus datos y quitarlo
    IF v_ape = 1 AND v_ape_gen = 0 THEN
        UPDATE usuario
           SET ap_paterno = SUBSTRING_INDEX(TRIM(apellido), ' ', 1),
               ap_materno = NULLIF(TRIM(SUBSTRING(TRIM(apellido), LENGTH(SUBSTRING_INDEX(TRIM(apellido), ' ', 1)) + 1)), '')
         WHERE (ap_paterno IS NULL OR ap_paterno = '')
           AND apellido IS NOT NULL AND TRIM(apellido) <> '';
        ALTER TABLE usuario DROP COLUMN apellido;
        SET v_ape = 0;
    END IF;

    -- `apellido` calculado = paterno + materno (compatibilidad con el resto del sistema)
    IF v_ape = 0 THEN
        ALTER TABLE usuario
            ADD COLUMN apellido VARCHAR(161)
                GENERATED ALWAYS AS (TRIM(CONCAT_WS(' ', ap_paterno, ap_materno))) VIRTUAL
                AFTER ap_materno;
    END IF;
END$$
DELIMITER ;

CALL tmp_migrar_apellidos();
DROP PROCEDURE tmp_migrar_apellidos;

-- ---------------------------------------------------------------------
--  Vista que usan los formularios de administración y los perfiles
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW vw_usuarios_roles AS
SELECT u.id AS id, u.rol_id AS rol_id,
       CASE r.nombre WHEN 'administrador' THEN 'admin' ELSE r.nombre END AS rol,
       u.ci AS ci, u.nombre AS nombre,
       u.ap_paterno AS ap_paterno, u.ap_materno AS ap_materno, u.apellido AS apellido,
       u.correo AS correo, u.telefono AS telefono, u.fecha_nac AS fecha_nac,
       u.direccion AS direccion, u.foto AS foto, u.estado AS estado, u.creado_en AS creado_en,
       m.usuario_id AS medico_id, m.matricula AS matricula,
       m.especialidad_id AS especialidad_id, e.nombre AS especialidad_nombre,
       oc.nombre AS ocupacion, ts.nombre AS tipo_sangre
FROM usuario u
JOIN rol r ON r.id = u.rol_id
LEFT JOIN medico m ON m.usuario_id = u.id
LEFT JOIN especialidad e ON e.id = m.especialidad_id
LEFT JOIN paciente pa ON pa.usuario_id = u.id
LEFT JOIN tipo_sangre ts ON ts.id = pa.tipo_sangre_id
LEFT JOIN ocupacion oc ON oc.id = pa.ocupacion_id;

-- ---------------------------------------------------------------------
--  Procedimiento de registro con los dos apellidos
-- ---------------------------------------------------------------------
DROP PROCEDURE IF EXISTS sp_registrar_usuario;

DELIMITER $$
CREATE PROCEDURE sp_registrar_usuario(
    IN  p_nombre          VARCHAR(80)  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_ap_paterno      VARCHAR(80)  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_ap_materno      VARCHAR(80)  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_ci              VARCHAR(20)  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_telefono        VARCHAR(20)  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_correo          VARCHAR(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_clave_hash      VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_fecha_nac       DATE,
    IN  p_direccion       VARCHAR(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_matricula       VARCHAR(30)  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_ocupacion       VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_foto            VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_rol             VARCHAR(20)  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_especialidad_id TINYINT UNSIGNED,
    OUT p_usuario_id      INT UNSIGNED
)
BEGIN
    DECLARE v_rol_id TINYINT UNSIGNED DEFAULT NULL;
    DECLARE v_ocupacion_id SMALLINT UNSIGNED DEFAULT NULL;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET p_usuario_id = NULL;

    SELECT id INTO v_rol_id FROM rol WHERE nombre = p_rol;
    IF v_rol_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Rol inválido.';
    END IF;
    IF p_rol = 'medico' AND p_especialidad_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Un médico necesita especialidad.';
    END IF;

    START TRANSACTION;

    INSERT INTO usuario
        (rol_id, ci, nombre, ap_paterno, ap_materno, correo, clave, telefono, fecha_nac, direccion, foto, estado)
    VALUES
        (v_rol_id, p_ci, p_nombre, p_ap_paterno, NULLIF(TRIM(p_ap_materno), ''), p_correo, p_clave_hash, p_telefono,
         p_fecha_nac, p_direccion, p_foto, 1);

    SET p_usuario_id = LAST_INSERT_ID();

    IF p_rol = 'paciente' THEN
        IF NULLIF(TRIM(p_ocupacion), '') IS NOT NULL THEN
            INSERT IGNORE INTO ocupacion (nombre) VALUES (TRIM(p_ocupacion));
            SELECT id INTO v_ocupacion_id FROM ocupacion WHERE nombre = TRIM(p_ocupacion);
        END IF;
        INSERT INTO paciente (usuario_id, ocupacion_id) VALUES (p_usuario_id, v_ocupacion_id);
    ELSEIF p_rol = 'medico' THEN
        INSERT INTO medico (usuario_id, especialidad_id, matricula)
        VALUES (p_usuario_id, p_especialidad_id, NULLIF(p_matricula, ''));
    ELSEIF p_rol = 'recepcionista' THEN
        INSERT INTO recepcionista (usuario_id) VALUES (p_usuario_id);
    ELSEIF p_rol = 'administrador' THEN
        INSERT INTO administrador (usuario_id) VALUES (p_usuario_id);
    END IF;

    COMMIT;
END$$
DELIMITER ;

SET NAMES utf8mb4;
-- =====================================================================
--  SMARTCARE CNS  ·  Procedimientos almacenados y Triggers
--  Evaluación procesual (EDA / Base de Datos 2)
--
--  CÓMO IMPORTARLO
--    1) Importa primero  database/cns_sistema_v2.sql
--    2) Selecciona la base `cns_sistema_v2` en phpMyAdmin
--    3) Pestaña "Importar" -> elige ESTE archivo -> Continuar
--    (es re-ejecutable: usa DROP ... IF EXISTS / IF NOT EXISTS)
--
--  CONTENIDO
--    A. Tablas nuevas ........ auditoria, resumen_medico
--    B. Índices de optimización
--    C. Procedimientos almacenados (11)
--    D. Triggers de AUDITORÍA (12)  -> usuario, cita, historial, receta
--    E. Triggers de OPTIMIZACIÓN (4) -> cita y medico mantienen resumen_medico
--    F. Carga inicial del resumen
--
--  Requiere MariaDB 10.4+ (XAMPP 8.2.12) o MySQL 5.7+.
-- =====================================================================

SET NAMES utf8mb4;

-- =====================================================================
--  A. TABLAS NUEVAS
-- =====================================================================

-- Bitácora de auditoría: la llenan los triggers, nunca la aplicación.
-- No tiene llaves foráneas a propósito: el registro debe sobrevivir
-- aunque el usuario o la cita auditada sean eliminados.
CREATE TABLE IF NOT EXISTS `auditoria` (
  `id`               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tabla`            VARCHAR(40)  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `operacion`        ENUM('INSERT','UPDATE','DELETE') NOT NULL,
  `registro_id`      VARCHAR(40)  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `datos_anteriores` LONGTEXT     CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `datos_nuevos`     LONGTEXT     CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `usuario_app_id`   INT UNSIGNED DEFAULT NULL,
  `ip_cliente`       VARCHAR(45)  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `usuario_bd`       VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha`            TIMESTAMP NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_aud_tabla_fecha` (`tabla`, `fecha`),
  KEY `idx_aud_usuario`     (`usuario_app_id`),
  KEY `idx_aud_fecha`       (`fecha`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Resumen precalculado de citas por médico (lo mantienen los triggers de
-- optimización). Evita recorrer toda la tabla `cita` con COUNT/GROUP BY.
CREATE TABLE IF NOT EXISTS `resumen_medico` (
  `medico_id`            INT UNSIGNED NOT NULL,
  `total_citas`          INT NOT NULL DEFAULT 0,
  `pendientes`           INT NOT NULL DEFAULT 0,
  `confirmadas`          INT NOT NULL DEFAULT 0,
  `completadas`          INT NOT NULL DEFAULT 0,
  `canceladas`           INT NOT NULL DEFAULT 0,
  `ultima_actualizacion` TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`medico_id`),
  CONSTRAINT `fk_resumen_medico` FOREIGN KEY (`medico_id`) REFERENCES `medico` (`usuario_id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  B. ÍNDICES DE OPTIMIZACIÓN
-- =====================================================================
CREATE INDEX `idx_cita_paciente_estado` ON `cita` (`paciente_id`, `estado_cita_id`);
CREATE INDEX `idx_cita_estado_fecha`    ON `cita` (`estado_cita_id`, `fecha`);
CREATE INDEX `idx_usuario_rol_estado`   ON `usuario` (`rol_id`, `estado`);

-- =====================================================================
--  C. PROCEDIMIENTOS ALMACENADOS
-- =====================================================================
DROP PROCEDURE IF EXISTS sp_registrar_auditoria;
DROP PROCEDURE IF EXISTS sp_ajustar_resumen_medico;
DROP PROCEDURE IF EXISTS sp_reconstruir_resumen_medico;
DROP PROCEDURE IF EXISTS sp_agendar_cita;
DROP PROCEDURE IF EXISTS sp_cancelar_cita;
DROP PROCEDURE IF EXISTS sp_cambiar_estado_cita;
DROP PROCEDURE IF EXISTS sp_registrar_usuario;
DROP PROCEDURE IF EXISTS sp_cambiar_estado_usuario;
DROP PROCEDURE IF EXISTS sp_reporte_citas;
DROP PROCEDURE IF EXISTS sp_resumen_sistema;
DROP PROCEDURE IF EXISTS sp_listar_auditoria;

DELIMITER $$

-- ---------------------------------------------------------------------
-- 1. sp_registrar_auditoria  (interno: lo llaman los triggers de auditoría)
--    Inserta una fila en `auditoria` con quién (usuario de la app, tomado de
--    la variable de sesión @app_usuario_id que fija config/conexion.php),
--    desde qué IP y con qué usuario de MySQL.
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_registrar_auditoria(
    IN p_tabla       VARCHAR(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN p_operacion   VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN p_registro_id VARCHAR(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN p_anteriores  LONGTEXT    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN p_nuevos      LONGTEXT    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
)
BEGIN
    INSERT INTO auditoria
        (tabla, operacion, registro_id, datos_anteriores, datos_nuevos,
         usuario_app_id, ip_cliente, usuario_bd)
    VALUES
        (p_tabla, p_operacion, p_registro_id, p_anteriores, p_nuevos,
         @app_usuario_id, @app_ip, USER());
END$$

-- ---------------------------------------------------------------------
-- 2. sp_ajustar_resumen_medico  (interno: lo llaman los triggers de optimización)
--    Suma (+1) o resta (-1) una cita al contador del médico según su estado.
--    Si el médico aún no tiene fila en resumen_medico, la crea.
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_ajustar_resumen_medico(
    IN p_medico_id INT UNSIGNED,
    IN p_estado_id TINYINT UNSIGNED,
    IN p_delta     INT
)
BEGIN
    DECLARE v_estado VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

    SELECT nombre INTO v_estado FROM estado_cita WHERE id = p_estado_id;

    INSERT IGNORE INTO resumen_medico (medico_id) VALUES (p_medico_id);

    UPDATE resumen_medico
    SET total_citas = total_citas + p_delta,
        pendientes  = pendientes  + IF(v_estado = 'pendiente',  p_delta, 0),
        confirmadas = confirmadas + IF(v_estado = 'confirmada', p_delta, 0),
        completadas = completadas + IF(v_estado = 'completada', p_delta, 0),
        canceladas  = canceladas  + IF(v_estado = 'cancelada',  p_delta, 0)
    WHERE medico_id = p_medico_id;
END$$

-- ---------------------------------------------------------------------
-- 3. sp_reconstruir_resumen_medico
--    Recalcula todo resumen_medico desde la tabla `cita` (carga inicial o
--    reparación si alguien modificó datos con los triggers desactivados).
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_reconstruir_resumen_medico()
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    DELETE FROM resumen_medico;

    INSERT INTO resumen_medico (medico_id, total_citas, pendientes, confirmadas, completadas, canceladas)
    SELECT m.usuario_id,
           COUNT(c.id),
           COALESCE(SUM(ec.nombre = 'pendiente'),  0),
           COALESCE(SUM(ec.nombre = 'confirmada'), 0),
           COALESCE(SUM(ec.nombre = 'completada'), 0),
           COALESCE(SUM(ec.nombre = 'cancelada'),  0)
    FROM medico m
    LEFT JOIN cita c         ON c.medico_id = m.usuario_id
    LEFT JOIN estado_cita ec ON ec.id = c.estado_cita_id
    GROUP BY m.usuario_id;

    COMMIT;
END$$

-- ---------------------------------------------------------------------
-- 4. sp_agendar_cita
--    Agenda una cita completa: valida que existan paciente y médico, que
--    ninguno tenga otra cita activa a esa hora, libera citas CANCELADAS que
--    ocupaban el mismo horario y inserta la nueva cita como 'pendiente'.
--    OUT p_resultado: ok | paciente_invalido | medico_invalido |
--                     medico_ocupado | paciente_ocupado | error
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_agendar_cita(
    IN  p_paciente_id     INT UNSIGNED,
    IN  p_medico_id       INT UNSIGNED,
    IN  p_fecha           DATE,
    IN  p_hora            TIME,
    IN  p_motivo          VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_recepcionista_id INT UNSIGNED,
    OUT p_cita_id         INT UNSIGNED,
    OUT p_resultado       VARCHAR(30)
)
proc: BEGIN
    DECLARE v_pendiente TINYINT UNSIGNED;
    DECLARE v_existe    INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        GET DIAGNOSTICS CONDITION 1 @agendar_error = MESSAGE_TEXT;
        ROLLBACK;
        SET p_cita_id   = NULL;
        SET p_resultado = 'error';
    END;

    SET p_cita_id   = NULL;
    SET p_resultado = 'error';

    SELECT COUNT(*) INTO v_existe FROM paciente WHERE usuario_id = p_paciente_id;
    IF v_existe = 0 THEN
        SET p_resultado = 'paciente_invalido';
        LEAVE proc;
    END IF;

    SELECT COUNT(*) INTO v_existe FROM medico WHERE usuario_id = p_medico_id;
    IF v_existe = 0 THEN
        SET p_resultado = 'medico_invalido';
        LEAVE proc;
    END IF;

    SELECT COUNT(*) INTO v_existe
    FROM cita c JOIN estado_cita ec ON ec.id = c.estado_cita_id
    WHERE c.medico_id = p_medico_id AND c.fecha = p_fecha AND c.hora = p_hora
      AND ec.nombre <> 'cancelada';
    IF v_existe > 0 THEN
        SET p_resultado = 'medico_ocupado';
        LEAVE proc;
    END IF;

    SELECT COUNT(*) INTO v_existe
    FROM cita c JOIN estado_cita ec ON ec.id = c.estado_cita_id
    WHERE c.paciente_id = p_paciente_id AND c.fecha = p_fecha AND c.hora = p_hora
      AND ec.nombre <> 'cancelada';
    IF v_existe > 0 THEN
        SET p_resultado = 'paciente_ocupado';
        LEAVE proc;
    END IF;

    SELECT id INTO v_pendiente FROM estado_cita WHERE nombre = 'pendiente';

    START TRANSACTION;

    -- Las citas canceladas siguen ocupando el índice único (médico/paciente,
    -- fecha, hora); se eliminan para poder reutilizar el horario.
    DELETE c FROM cita c
    JOIN estado_cita ec ON ec.id = c.estado_cita_id
    WHERE ec.nombre = 'cancelada'
      AND c.fecha = p_fecha AND c.hora = p_hora
      AND (c.medico_id = p_medico_id OR c.paciente_id = p_paciente_id);

    INSERT INTO cita (paciente_id, medico_id, recepcionista_id, estado_cita_id, fecha, hora, motivo)
    VALUES (p_paciente_id, p_medico_id, p_recepcionista_id, v_pendiente,
            p_fecha, p_hora, NULLIF(p_motivo, ''));

    SET p_cita_id   = LAST_INSERT_ID();
    SET p_resultado = 'ok';

    COMMIT;
END$$

-- ---------------------------------------------------------------------
-- 5. sp_cancelar_cita
--    Cancela la cita de un paciente solo si está pendiente/confirmada y
--    todavía está dentro de la ventana de cancelación (en segundos).
--    OUT p_resultado: ok | no_cancelable | expirada | error
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_cancelar_cita(
    IN  p_cita_id     INT UNSIGNED,
    IN  p_paciente_id INT UNSIGNED,
    IN  p_ventana_seg INT,
    OUT p_resultado   VARCHAR(20)
)
BEGIN
    DECLARE v_estado        VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL;
    DECLARE v_transcurridos INT DEFAULT NULL;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        GET DIAGNOSTICS CONDITION 1 @cancelar_error = MESSAGE_TEXT;
        SET p_resultado = 'error';
    END;

    SELECT ec.nombre, TIMESTAMPDIFF(SECOND, c.creado_en, NOW())
      INTO v_estado, v_transcurridos
    FROM cita c
    JOIN estado_cita ec ON ec.id = c.estado_cita_id
    WHERE c.id = p_cita_id AND c.paciente_id = p_paciente_id;

    IF v_estado IS NULL OR v_estado NOT IN ('pendiente', 'confirmada') THEN
        SET p_resultado = 'no_cancelable';
    ELSEIF v_transcurridos > p_ventana_seg THEN
        SET p_resultado = 'expirada';
    ELSE
        UPDATE cita
        SET estado_cita_id = (SELECT id FROM estado_cita WHERE nombre = 'cancelada')
        WHERE id = p_cita_id AND paciente_id = p_paciente_id;
        SET p_resultado = 'ok';
    END IF;
END$$

-- ---------------------------------------------------------------------
-- 6. sp_cambiar_estado_cita
--    Cambia el estado de una cita por nombre (pendiente, confirmada,
--    completada, cancelada).
--    OUT p_resultado: ok | estado_invalido | no_encontrada | error
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_cambiar_estado_cita(
    IN  p_cita_id   INT UNSIGNED,
    IN  p_estado    VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    OUT p_resultado VARCHAR(20)
)
BEGIN
    DECLARE v_estado_id TINYINT UNSIGNED DEFAULT NULL;
    DECLARE v_existe    INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        SET p_resultado = 'error';
    END;

    SELECT id INTO v_estado_id FROM estado_cita WHERE nombre = p_estado;
    SELECT COUNT(*) INTO v_existe FROM cita WHERE id = p_cita_id;

    IF v_estado_id IS NULL THEN
        SET p_resultado = 'estado_invalido';
    ELSEIF v_existe = 0 THEN
        SET p_resultado = 'no_encontrada';
    ELSE
        UPDATE cita SET estado_cita_id = v_estado_id WHERE id = p_cita_id;
        SET p_resultado = 'ok';
    END IF;
END$$

-- ---------------------------------------------------------------------
-- 7. sp_registrar_usuario
--    Crea el usuario y su perfil según el rol (paciente / medico /
--    recepcionista / administrador) en UNA transacción. La contraseña llega
--    ya cifrada (password_hash de PHP). Si hay un error (CI/correo/matrícula
--    duplicados, etc.) revierte todo y relanza el error original (RESIGNAL)
--    para que el backend muestre el mensaje correspondiente.
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_registrar_usuario(
    IN  p_nombre          VARCHAR(80)  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_ap_paterno      VARCHAR(80)  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_ap_materno      VARCHAR(80)  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_ci              VARCHAR(20)  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_telefono        VARCHAR(20)  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_correo          VARCHAR(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_clave_hash      VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_fecha_nac       DATE,
    IN  p_direccion       VARCHAR(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_matricula       VARCHAR(30)  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_ocupacion       VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_foto            VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_rol             VARCHAR(20)  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_especialidad_id TINYINT UNSIGNED,
    OUT p_usuario_id      INT UNSIGNED
)
BEGIN
    DECLARE v_rol_id TINYINT UNSIGNED DEFAULT NULL;
    DECLARE v_ocupacion_id SMALLINT UNSIGNED DEFAULT NULL;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET p_usuario_id = NULL;

    SELECT id INTO v_rol_id FROM rol WHERE nombre = p_rol;
    IF v_rol_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Rol inválido.';
    END IF;
    IF p_rol = 'medico' AND p_especialidad_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Un médico necesita especialidad.';
    END IF;

    START TRANSACTION;

    INSERT INTO usuario
        (rol_id, ci, nombre, ap_paterno, ap_materno, correo, clave, telefono, fecha_nac, direccion, foto, estado)
    VALUES
        (v_rol_id, p_ci, p_nombre, p_ap_paterno, NULLIF(TRIM(p_ap_materno), ''), p_correo, p_clave_hash, p_telefono,
         p_fecha_nac, p_direccion, p_foto, 1);

    SET p_usuario_id = LAST_INSERT_ID();

    IF p_rol = 'paciente' THEN
        IF NULLIF(TRIM(p_ocupacion), '') IS NOT NULL THEN
            INSERT IGNORE INTO ocupacion (nombre) VALUES (TRIM(p_ocupacion));
            SELECT id INTO v_ocupacion_id FROM ocupacion WHERE nombre = TRIM(p_ocupacion);
        END IF;
        INSERT INTO paciente (usuario_id, ocupacion_id) VALUES (p_usuario_id, v_ocupacion_id);
    ELSEIF p_rol = 'medico' THEN
        INSERT INTO medico (usuario_id, especialidad_id, matricula)
        VALUES (p_usuario_id, p_especialidad_id, NULLIF(p_matricula, ''));
    ELSEIF p_rol = 'recepcionista' THEN
        INSERT INTO recepcionista (usuario_id) VALUES (p_usuario_id);
    ELSEIF p_rol = 'administrador' THEN
        INSERT INTO administrador (usuario_id) VALUES (p_usuario_id);
    END IF;

    COMMIT;
END$$

-- ---------------------------------------------------------------------
-- 8. sp_cambiar_estado_usuario
--    Activa (1) o desactiva (0) una cuenta.
--    OUT p_resultado: ok | estado_invalido | no_encontrado | error
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_cambiar_estado_usuario(
    IN  p_usuario_id INT UNSIGNED,
    IN  p_estado     TINYINT,
    OUT p_resultado  VARCHAR(20)
)
BEGIN
    DECLARE v_existe INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        SET p_resultado = 'error';
    END;

    SELECT COUNT(*) INTO v_existe FROM usuario WHERE id = p_usuario_id;

    IF p_estado NOT IN (0, 1) THEN
        SET p_resultado = 'estado_invalido';
    ELSEIF v_existe = 0 THEN
        SET p_resultado = 'no_encontrado';
    ELSE
        UPDATE usuario SET estado = p_estado WHERE id = p_usuario_id;
        SET p_resultado = 'ok';
    END IF;
END$$

-- ---------------------------------------------------------------------
-- 9. sp_reporte_citas
--    Reporte de citas con filtros opcionales (NULL = sin filtro).
--    Devuelve un conjunto de resultados.
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_reporte_citas(
    IN p_desde     DATE,
    IN p_hasta     DATE,
    IN p_medico_id INT UNSIGNED,
    IN p_estado    VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
)
BEGIN
    SELECT v.cita_id,
           v.fecha,
           v.hora,
           v.estado,
           CONCAT(v.paciente_nombre, ' ', v.paciente_apellido)      AS paciente,
           v.paciente_ci                                            AS ci,
           CONCAT('Dr(a). ', v.medico_nombre, ' ', v.medico_apellido) AS medico,
           v.especialidad,
           v.costo_consulta,
           v.motivo
    FROM vw_citas_detalle v
    WHERE (p_desde     IS NULL OR v.fecha >= p_desde)
      AND (p_hasta     IS NULL OR v.fecha <= p_hasta)
      AND (p_medico_id IS NULL OR v.medico_id = p_medico_id)
      AND (p_estado    IS NULL OR p_estado = '' OR v.estado = p_estado)
    ORDER BY v.fecha DESC, v.hora DESC;
END$$

-- ---------------------------------------------------------------------
-- 10. sp_resumen_sistema
--     Una sola fila con los indicadores generales. Las cifras de citas salen
--     de resumen_medico (precalculado por triggers), no de recorrer `cita`.
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_resumen_sistema()
BEGIN
    SELECT
        (SELECT COUNT(*) FROM usuario WHERE estado = 1)                     AS usuarios_activos,
        (SELECT COUNT(*) FROM paciente)                                     AS pacientes,
        (SELECT COUNT(*) FROM medico)                                       AS medicos,
        (SELECT COALESCE(SUM(total_citas), 0) FROM resumen_medico)          AS citas_total,
        (SELECT COALESCE(SUM(pendientes),  0) FROM resumen_medico)          AS citas_pendientes,
        (SELECT COALESCE(SUM(completadas), 0) FROM resumen_medico)          AS citas_completadas,
        (SELECT COALESCE(SUM(canceladas),  0) FROM resumen_medico)          AS citas_canceladas,
        (SELECT COUNT(*) FROM auditoria)                                    AS eventos_auditoria;
END$$

-- ---------------------------------------------------------------------
-- 11. sp_listar_auditoria
--     Consulta la bitácora con filtros opcionales (NULL = sin filtro).
--     p_limite acota la cantidad de filas devueltas.
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_listar_auditoria(
    IN p_tabla      VARCHAR(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN p_operacion  VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN p_usuario_id INT UNSIGNED,
    IN p_desde      DATE,
    IN p_hasta      DATE,
    IN p_limite     INT
)
BEGIN
    SELECT a.id, a.tabla, a.operacion, a.registro_id,
           a.datos_anteriores, a.datos_nuevos,
           a.usuario_app_id,
           CONCAT(u.nombre, ' ', u.apellido) AS usuario_nombre,
           r.nombre                          AS usuario_rol,
           a.ip_cliente, a.usuario_bd, a.fecha
    FROM auditoria a
    LEFT JOIN usuario u ON u.id = a.usuario_app_id
    LEFT JOIN rol r     ON r.id = u.rol_id
    WHERE (p_tabla      IS NULL OR p_tabla     = '' OR a.tabla     = p_tabla)
      AND (p_operacion  IS NULL OR p_operacion = '' OR a.operacion = p_operacion)
      AND (p_usuario_id IS NULL OR a.usuario_app_id = p_usuario_id)
      AND (p_desde      IS NULL OR a.fecha >= p_desde)
      AND (p_hasta      IS NULL OR a.fecha <  DATE_ADD(p_hasta, INTERVAL 1 DAY))
    ORDER BY a.id DESC
    LIMIT p_limite;
END$$

DELIMITER ;

DROP TRIGGER IF EXISTS trg_usuario_aud_insert;
DROP TRIGGER IF EXISTS trg_usuario_aud_update;
DROP TRIGGER IF EXISTS trg_usuario_aud_delete;
DROP TRIGGER IF EXISTS trg_cita_aud_insert;
DROP TRIGGER IF EXISTS trg_cita_aud_update;
DROP TRIGGER IF EXISTS trg_cita_aud_delete;
DROP TRIGGER IF EXISTS trg_historial_aud_insert;
DROP TRIGGER IF EXISTS trg_historial_aud_update;
DROP TRIGGER IF EXISTS trg_historial_aud_delete;
DROP TRIGGER IF EXISTS trg_receta_aud_insert;
DROP TRIGGER IF EXISTS trg_receta_aud_update;
DROP TRIGGER IF EXISTS trg_receta_aud_delete;

DELIMITER $$

-- ---------------------------- usuario --------------------------------
CREATE TRIGGER trg_usuario_aud_insert AFTER INSERT ON usuario FOR EACH ROW
BEGIN
    CALL sp_registrar_auditoria('usuario', 'INSERT', NEW.id, NULL,
        JSON_OBJECT('id', NEW.id, 'rol_id', NEW.rol_id, 'ci', NEW.ci,
                    'nombre', NEW.nombre, 'apellido', NEW.apellido, 'correo', NEW.correo,
                    'clave', '[PROTEGIDA]', 'telefono', NEW.telefono,
                    'fecha_nac', NEW.fecha_nac, 'direccion', NEW.direccion,
                    'foto', NEW.foto, 'estado', NEW.estado));
END$$

CREATE TRIGGER trg_usuario_aud_update AFTER UPDATE ON usuario FOR EACH ROW
BEGIN
    IF NOT (OLD.rol_id <=> NEW.rol_id AND OLD.ci <=> NEW.ci AND OLD.nombre <=> NEW.nombre
            AND OLD.apellido <=> NEW.apellido AND OLD.correo <=> NEW.correo
            AND OLD.clave <=> NEW.clave AND OLD.telefono <=> NEW.telefono
            AND OLD.fecha_nac <=> NEW.fecha_nac AND OLD.direccion <=> NEW.direccion
            AND OLD.foto <=> NEW.foto AND OLD.estado <=> NEW.estado) THEN
        CALL sp_registrar_auditoria('usuario', 'UPDATE', NEW.id,
            JSON_OBJECT('id', OLD.id, 'rol_id', OLD.rol_id, 'ci', OLD.ci,
                        'nombre', OLD.nombre, 'apellido', OLD.apellido, 'correo', OLD.correo,
                        'clave', '[PROTEGIDA]', 'telefono', OLD.telefono,
                        'fecha_nac', OLD.fecha_nac, 'direccion', OLD.direccion,
                        'foto', OLD.foto, 'estado', OLD.estado),
            JSON_OBJECT('id', NEW.id, 'rol_id', NEW.rol_id, 'ci', NEW.ci,
                        'nombre', NEW.nombre, 'apellido', NEW.apellido, 'correo', NEW.correo,
                        'clave', IF(OLD.clave <=> NEW.clave, '[PROTEGIDA]', '[CAMBIADA]'),
                        'telefono', NEW.telefono,
                        'fecha_nac', NEW.fecha_nac, 'direccion', NEW.direccion,
                        'foto', NEW.foto, 'estado', NEW.estado));
    END IF;
END$$

CREATE TRIGGER trg_usuario_aud_delete AFTER DELETE ON usuario FOR EACH ROW
BEGIN
    CALL sp_registrar_auditoria('usuario', 'DELETE', OLD.id,
        JSON_OBJECT('id', OLD.id, 'rol_id', OLD.rol_id, 'ci', OLD.ci,
                    'nombre', OLD.nombre, 'apellido', OLD.apellido, 'correo', OLD.correo,
                    'clave', '[PROTEGIDA]', 'telefono', OLD.telefono,
                    'fecha_nac', OLD.fecha_nac, 'direccion', OLD.direccion,
                    'foto', OLD.foto, 'estado', OLD.estado),
        NULL);
END$$

-- ------------------------------ cita ---------------------------------
CREATE TRIGGER trg_cita_aud_insert AFTER INSERT ON cita FOR EACH ROW
BEGIN
    CALL sp_registrar_auditoria('cita', 'INSERT', NEW.id, NULL,
        JSON_OBJECT('id', NEW.id, 'paciente_id', NEW.paciente_id, 'medico_id', NEW.medico_id,
                    'recepcionista_id', NEW.recepcionista_id,
                    'estado', (SELECT nombre FROM estado_cita WHERE id = NEW.estado_cita_id),
                    'fecha', NEW.fecha, 'hora', NEW.hora, 'motivo', NEW.motivo));
END$$

CREATE TRIGGER trg_cita_aud_update AFTER UPDATE ON cita FOR EACH ROW
BEGIN
    IF NOT (OLD.paciente_id <=> NEW.paciente_id AND OLD.medico_id <=> NEW.medico_id
            AND OLD.recepcionista_id <=> NEW.recepcionista_id
            AND OLD.estado_cita_id <=> NEW.estado_cita_id
            AND OLD.fecha <=> NEW.fecha AND OLD.hora <=> NEW.hora
            AND OLD.motivo <=> NEW.motivo) THEN
        CALL sp_registrar_auditoria('cita', 'UPDATE', NEW.id,
            JSON_OBJECT('id', OLD.id, 'paciente_id', OLD.paciente_id, 'medico_id', OLD.medico_id,
                        'recepcionista_id', OLD.recepcionista_id,
                        'estado', (SELECT nombre FROM estado_cita WHERE id = OLD.estado_cita_id),
                        'fecha', OLD.fecha, 'hora', OLD.hora, 'motivo', OLD.motivo),
            JSON_OBJECT('id', NEW.id, 'paciente_id', NEW.paciente_id, 'medico_id', NEW.medico_id,
                        'recepcionista_id', NEW.recepcionista_id,
                        'estado', (SELECT nombre FROM estado_cita WHERE id = NEW.estado_cita_id),
                        'fecha', NEW.fecha, 'hora', NEW.hora, 'motivo', NEW.motivo));
    END IF;
END$$

CREATE TRIGGER trg_cita_aud_delete AFTER DELETE ON cita FOR EACH ROW
BEGIN
    CALL sp_registrar_auditoria('cita', 'DELETE', OLD.id,
        JSON_OBJECT('id', OLD.id, 'paciente_id', OLD.paciente_id, 'medico_id', OLD.medico_id,
                    'recepcionista_id', OLD.recepcionista_id,
                    'estado', (SELECT nombre FROM estado_cita WHERE id = OLD.estado_cita_id),
                    'fecha', OLD.fecha, 'hora', OLD.hora, 'motivo', OLD.motivo),
        NULL);
END$$

-- ---------------------------- historial ------------------------------
CREATE TRIGGER trg_historial_aud_insert AFTER INSERT ON historial FOR EACH ROW
BEGIN
    CALL sp_registrar_auditoria('historial', 'INSERT', NEW.id, NULL,
        JSON_OBJECT('id', NEW.id, 'cita_id', NEW.cita_id, 'diagnostico', NEW.diagnostico,
                    'observacion', NEW.observacion, 'receta_texto', NEW.receta_texto, 'presion_sistolica', NEW.presion_sistolica, 'presion_diastolica', NEW.presion_diastolica,
                    'peso', NEW.peso, 'talla', NEW.talla));
END$$

CREATE TRIGGER trg_historial_aud_update AFTER UPDATE ON historial FOR EACH ROW
BEGIN
    IF NOT (OLD.cita_id <=> NEW.cita_id AND OLD.diagnostico <=> NEW.diagnostico
            AND OLD.observacion <=> NEW.observacion AND OLD.receta_texto <=> NEW.receta_texto
            AND OLD.presion_sistolica <=> NEW.presion_sistolica
            AND OLD.presion_diastolica <=> NEW.presion_diastolica
            AND OLD.peso <=> NEW.peso AND OLD.talla <=> NEW.talla) THEN
        CALL sp_registrar_auditoria('historial', 'UPDATE', NEW.id,
            JSON_OBJECT('id', OLD.id, 'cita_id', OLD.cita_id, 'diagnostico', OLD.diagnostico,
                        'observacion', OLD.observacion, 'receta_texto', OLD.receta_texto, 'presion_sistolica', OLD.presion_sistolica, 'presion_diastolica', OLD.presion_diastolica,
                        'peso', OLD.peso, 'talla', OLD.talla),
            JSON_OBJECT('id', NEW.id, 'cita_id', NEW.cita_id, 'diagnostico', NEW.diagnostico,
                        'observacion', NEW.observacion, 'receta_texto', NEW.receta_texto, 'presion_sistolica', NEW.presion_sistolica, 'presion_diastolica', NEW.presion_diastolica,
                        'peso', NEW.peso, 'talla', NEW.talla));
    END IF;
END$$

CREATE TRIGGER trg_historial_aud_delete AFTER DELETE ON historial FOR EACH ROW
BEGIN
    CALL sp_registrar_auditoria('historial', 'DELETE', OLD.id,
        JSON_OBJECT('id', OLD.id, 'cita_id', OLD.cita_id, 'diagnostico', OLD.diagnostico,
                    'observacion', OLD.observacion, 'receta_texto', OLD.receta_texto, 'presion_sistolica', OLD.presion_sistolica, 'presion_diastolica', OLD.presion_diastolica,
                    'peso', OLD.peso, 'talla', OLD.talla),
        NULL);
END$$

-- ------------------------------ receta -------------------------------
CREATE TRIGGER trg_receta_aud_insert AFTER INSERT ON receta FOR EACH ROW
BEGIN
    CALL sp_registrar_auditoria('receta', 'INSERT', NEW.id, NULL,
        JSON_OBJECT('id', NEW.id, 'historial_id', NEW.historial_id, 'medicamento_id', NEW.medicamento_id,
                    'medicamento', (SELECT nombre FROM medicamento WHERE id = NEW.medicamento_id)));
END$$

CREATE TRIGGER trg_receta_aud_update AFTER UPDATE ON receta FOR EACH ROW
BEGIN
    IF NOT (OLD.historial_id <=> NEW.historial_id AND OLD.medicamento_id <=> NEW.medicamento_id) THEN
        CALL sp_registrar_auditoria('receta', 'UPDATE', NEW.id,
            JSON_OBJECT('id', OLD.id, 'historial_id', OLD.historial_id, 'medicamento_id', OLD.medicamento_id,
                    'medicamento', (SELECT nombre FROM medicamento WHERE id = OLD.medicamento_id)),
            JSON_OBJECT('id', NEW.id, 'historial_id', NEW.historial_id, 'medicamento_id', NEW.medicamento_id,
                    'medicamento', (SELECT nombre FROM medicamento WHERE id = NEW.medicamento_id)));
    END IF;
END$$

CREATE TRIGGER trg_receta_aud_delete AFTER DELETE ON receta FOR EACH ROW
BEGIN
    CALL sp_registrar_auditoria('receta', 'DELETE', OLD.id,
        JSON_OBJECT('id', OLD.id, 'historial_id', OLD.historial_id, 'medicamento_id', OLD.medicamento_id,
                    'medicamento', (SELECT nombre FROM medicamento WHERE id = OLD.medicamento_id)),
        NULL);
END$$

DELIMITER ;

-- =====================================================================
--  E. TRIGGERS DE OPTIMIZACIÓN
--     Mantienen resumen_medico al día en cada INSERT / UPDATE / DELETE de
--     `cita`. Así las consultas de totales leen UNA fila por médico en lugar
--     de recorrer y agrupar todas las citas.
-- =====================================================================
DROP TRIGGER IF EXISTS trg_cita_opt_insert;
DROP TRIGGER IF EXISTS trg_cita_opt_update;
DROP TRIGGER IF EXISTS trg_cita_opt_delete;
DROP TRIGGER IF EXISTS trg_medico_opt_insert;

DELIMITER $$

CREATE TRIGGER trg_cita_opt_insert AFTER INSERT ON cita FOR EACH ROW
BEGIN
    CALL sp_ajustar_resumen_medico(NEW.medico_id, NEW.estado_cita_id, 1);
END$$

CREATE TRIGGER trg_cita_opt_update AFTER UPDATE ON cita FOR EACH ROW
BEGIN
    -- Solo se recalcula si cambió el médico o el estado de la cita.
    IF NOT (OLD.medico_id <=> NEW.medico_id AND OLD.estado_cita_id <=> NEW.estado_cita_id) THEN
        CALL sp_ajustar_resumen_medico(OLD.medico_id, OLD.estado_cita_id, -1);
        CALL sp_ajustar_resumen_medico(NEW.medico_id, NEW.estado_cita_id,  1);
    END IF;
END$$

CREATE TRIGGER trg_cita_opt_delete AFTER DELETE ON cita FOR EACH ROW
BEGIN
    CALL sp_ajustar_resumen_medico(OLD.medico_id, OLD.estado_cita_id, -1);
END$$

-- Todo médico nuevo nace con su fila de resumen en cero.
CREATE TRIGGER trg_medico_opt_insert AFTER INSERT ON medico FOR EACH ROW
BEGIN
    INSERT IGNORE INTO resumen_medico (medico_id) VALUES (NEW.usuario_id);
END$$

DELIMITER ;

-- =====================================================================
--  F. CARGA INICIAL DEL RESUMEN (con los datos que ya existen)
-- =====================================================================
CALL sp_reconstruir_resumen_medico();

-- =====================================================================
--  PRUEBAS RÁPIDAS (opcionales, para la demostración)
-- =====================================================================
--  -- Ver todos los triggers y procedimientos creados:
--  SHOW TRIGGERS;
--  SHOW PROCEDURE STATUS WHERE Db = DATABASE();
--
--  -- Auditoría: cambiar algo y ver el registro
--  UPDATE usuario SET telefono = '70000099' WHERE id = 37;
--  SELECT * FROM auditoria ORDER BY id DESC LIMIT 5;
--
--  -- Optimización: el resumen se actualiza solo
--  SELECT * FROM resumen_medico WHERE medico_id = 6;
--  CALL sp_cambiar_estado_cita(15, 'confirmada', @r);  SELECT @r;
--  SELECT * FROM resumen_medico WHERE medico_id = 6;
--
--  -- Procedimientos con resultado y con parámetros OUT
--  CALL sp_reporte_citas('2026-10-01', '2026-10-31', NULL, 'pendiente');
--  CALL sp_resumen_sistema();
--  CALL sp_cancelar_cita(21, 37, 180, @r);  SELECT @r;
-- =====================================================================


-- =====================================================================
--  VERIFICACIÓN: debe devolver 2 tablas, 11 procedimientos y 16 triggers
-- =====================================================================
SELECT
  (SELECT COUNT(*) FROM information_schema.TABLES    WHERE TABLE_SCHEMA='cns_sistema_v2' AND TABLE_NAME IN ('auditoria','resumen_medico')) AS tablas_nuevas,
  (SELECT COUNT(*) FROM information_schema.ROUTINES  WHERE ROUTINE_SCHEMA='cns_sistema_v2' AND ROUTINE_TYPE='PROCEDURE') AS procedimientos,
  (SELECT COUNT(*) FROM information_schema.TRIGGERS  WHERE TRIGGER_SCHEMA='cns_sistema_v2') AS triggers,
  (SELECT COUNT(*) FROM information_schema.COLUMNS   WHERE TABLE_SCHEMA='cns_sistema_v2' AND TABLE_NAME='usuario' AND COLUMN_NAME IN ('ap_paterno','ap_materno')) AS cols_apellidos;


-- =====================================================================
--  TABLAS QUE USA LA APLICACIÓN Y FALTABAN EN LA INSTALACIÓN
--  (tratamientos, reasignación de citas, solicitudes de horario)
-- =====================================================================
SET NAMES utf8mb4;
USE `cns_sistema_v2`;

CREATE TABLE IF NOT EXISTS `tratamiento` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `paciente_id` INT UNSIGNED NOT NULL,
  `medico_id`   INT UNSIGNED NOT NULL,
  `cita_id`     INT UNSIGNED NULL,
  `descripcion` VARCHAR(300) NOT NULL,
  `fecha_inicio` DATE NOT NULL,
  `fecha_fin_prevista` DATE NULL,
  `proximo_control` DATE NULL,
  `estado` ENUM('activo','completado','suspendido') NOT NULL DEFAULT 'activo',
  `motivo_cierre` VARCHAR(255) NULL,
  `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_trat_paciente` (`paciente_id`, `estado`),
  KEY `idx_trat_medico` (`medico_id`),
  FOREIGN KEY (`paciente_id`) REFERENCES `usuario`(`id`),
  FOREIGN KEY (`medico_id`)   REFERENCES `usuario`(`id`),
  CHECK (`fecha_fin_prevista` IS NULL OR `fecha_fin_prevista` >= `fecha_inicio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `seguimiento_tratamiento` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `tratamiento_id` INT UNSIGNED NOT NULL,
  `medico_id` INT UNSIGNED NOT NULL,
  `evolucion` ENUM('mejora','estable','empeora') NOT NULL,
  `nota` TEXT NOT NULL,
  `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`tratamiento_id`) REFERENCES `tratamiento`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`medico_id`) REFERENCES `usuario`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `estado_cita` (`nombre`)
SELECT 'pendiente_aceptacion' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `estado_cita` WHERE `nombre` = 'pendiente_aceptacion');

ALTER TABLE `cita`
  ADD COLUMN IF NOT EXISTS `medico_anterior_id` INT UNSIGNED NULL AFTER `medico_id`,
  ADD COLUMN IF NOT EXISTS `estado_anterior_id` TINYINT UNSIGNED NULL AFTER `medico_anterior_id`;

CREATE TABLE IF NOT EXISTS `notificacion_admin` (
  `id`        INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `cita_id`   INT UNSIGNED NULL,
  `tipo`      VARCHAR(20)  NOT NULL DEFAULT 'info',
  `titulo`    VARCHAR(150) NOT NULL,
  `mensaje`   TEXT NULL,
  `leida`     TINYINT(1)   NOT NULL DEFAULT 0,
  `creado_en` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_notif_admin_leida` (`leida`, `creado_en`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `solicitud_horario` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `medico_id` INT UNSIGNED NOT NULL,
  `tipo` ENUM('cambio_horario','ausencia') NOT NULL,
  `fecha_inicio` DATE NOT NULL,
  `fecha_fin` DATE NOT NULL,
  `dia_semana` TINYINT UNSIGNED NULL,
  `hora_inicio` TIME NULL,
  `hora_fin` TIME NULL,
  `categoria` VARCHAR(20) NOT NULL,
  `detalle` VARCHAR(255) NULL,
  `urgente` TINYINT(1) NOT NULL DEFAULT 0,
  `estado` ENUM('pendiente','aprobada','rechazada','cancelada') NOT NULL DEFAULT 'pendiente',
  `respuesta` VARCHAR(255) NULL,
  `revisado_por` INT UNSIGNED NULL,
  `revisado_en` DATETIME NULL,
  `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_sol_medico` (`medico_id`, `estado`),
  KEY `idx_sol_estado` (`estado`, `creado_en`),
  CONSTRAINT `fk_sol_medico` FOREIGN KEY (`medico_id`) REFERENCES `medico`(`usuario_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
