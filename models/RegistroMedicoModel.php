<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/Validador.php';
require_once __DIR__ . '/TratamientoModel.php';

/**
 * FASE 3 · Consultas de solo lectura para el panel del médico:
 *   A) Historial del paciente (ventana flotante de «Mis pacientes»).
 *   B) Registro semanal de actividad médica (antes «Historial clínico»).
 *
 * NO crea ni modifica registros: reutiliza cita, historial, receta, medicamento,
 * tratamiento, seguimiento_tratamiento, antecedente, solicitud_horario y reasignacion_cita.
 *
 * Regla de acceso (la misma que ya usa «Mis pacientes»): un médico solo ve a los pacientes con los
 * que tiene al menos una cita (cita.medico_id = su usuario_id) y, de ellos, SOLO los registros
 * clínicos de sus propias consultas. Los antecedentes del paciente (grupo sanguíneo, enfermedades,
 * alergias) son datos del paciente que el médico ya veía en el historial anterior.
 * El id del médico SIEMPRE viene de la sesión, nunca de la solicitud.
 *
 * Las consultas usan solo SQL estándar y parámetros enlazados; las fechas de la semana se calculan
 * en PHP (zona America/La_Paz fijada en public/index.php).
 */
class RegistroMedicoModel {

    private const LIMITE_CONSULTAS_PACIENTE = 300;

    // ---------------------------------------------------------------- A) Historial del paciente

    /** ¿Tiene este médico al menos una cita con este paciente? (misma regla que «Mis pacientes») */
    public static function medicoAtiendePaciente(int $medicoId, int $pacienteId): bool {
        if ($medicoId <= 0 || $pacienteId <= 0) return false;
        $st = conexion::conectar()->prepare(
            "SELECT 1 FROM cita WHERE medico_id = :m AND paciente_id = :p LIMIT 1"
        );
        $st->execute([':m' => $medicoId, ':p' => $pacienteId]);
        return $st->fetchColumn() !== false;
    }

    /**
     * Historial clínico del paciente visible para el médico, o null si NO está autorizado
     * (o el paciente no existe: ambos casos son indistinguibles para quien consulta).
     */
    public static function historialDePaciente(int $medicoId, int $pacienteId): ?array {
        if (!self::medicoAtiendePaciente($medicoId, $pacienteId)) return null;
        $cn = conexion::conectar();

        $st = $cn->prepare(
            "SELECT u.id, u.ci, u.nombre, u.apellido, u.telefono, u.fecha_nac, ts.nombre AS tipo_sangre
             FROM usuario u
             INNER JOIN paciente pa ON pa.usuario_id = u.id
             LEFT JOIN tipo_sangre ts ON ts.id = pa.tipo_sangre_id
             WHERE u.id = :p"
        );
        $st->execute([':p' => $pacienteId]);
        $pac = $st->fetch(PDO::FETCH_ASSOC);
        if (!$pac) return null;

        $edad = null;
        if (!empty($pac['fecha_nac']) && $pac['fecha_nac'] !== '0000-00-00') {
            try { $edad = (int)(new DateTime($pac['fecha_nac']))->diff(new DateTime('today'))->y; } catch (Throwable $e) {}
        }
        $paciente = [
            'id'          => (int)$pac['id'],
            'nombre'      => trim($pac['nombre'] . ' ' . $pac['apellido']),
            'ci'          => (string)$pac['ci'],
            'telefono'    => $pac['telefono'] ?: null,
            'edad'        => $edad,
            'tipo_sangre' => $pac['tipo_sangre'] ?: null,
        ];

        // Antecedentes (enfermedades y alergias)
        $st = $cn->prepare(
            "SELECT ta.nombre AS tipo, a.descripcion
             FROM antecedente a
             INNER JOIN tipo_antecedente ta ON ta.id = a.tipo_antecedente_id
             WHERE a.paciente_id = :p ORDER BY a.id"
        );
        $st->execute([':p' => $pacienteId]);
        $antecedentes = ['enfermedades' => [], 'alergias' => []];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $a) {
            if ($a['tipo'] === 'enfermedad') $antecedentes['enfermedades'][] = $a['descripcion'];
            if ($a['tipo'] === 'alergia')    $antecedentes['alergias'][]     = $a['descripcion'];
        }

        // Consultas de ESTE médico con ESTE paciente (+ su registro clínico si existe; 1 historial por cita)
        $st = $cn->prepare(
            "SELECT c.id AS cita_id, c.fecha, c.hora, c.motivo, ec.nombre AS estado,
                    h.id AS historial_id, h.diagnostico, h.observacion, h.receta_texto,
                    h.presion_sistolica, h.presion_diastolica, h.peso, h.talla, h.creado_en
             FROM cita c
             INNER JOIN estado_cita ec ON ec.id = c.estado_cita_id
             LEFT JOIN historial h     ON h.cita_id = c.id
             WHERE c.paciente_id = :p AND c.medico_id = :m
             ORDER BY c.fecha DESC, c.hora DESC
             LIMIT " . self::LIMITE_CONSULTAS_PACIENTE
        );
        $st->execute([':p' => $pacienteId, ':m' => $medicoId]);
        $filas = $st->fetchAll(PDO::FETCH_ASSOC);

        $meds = self::medicamentosPorHistorial($cn, array_values(array_filter(array_map(
            fn($f) => $f['historial_id'] !== null ? (int)$f['historial_id'] : null, $filas
        ))));

        $consultas = []; $medicamentos = []; $observaciones = []; $atendidas = 0; $ultima = null;
        foreach ($filas as $f) {
            $presion = ($f['presion_sistolica'] !== null && $f['presion_diastolica'] !== null)
                ? $f['presion_sistolica'] . '/' . $f['presion_diastolica'] : null;
            $clas = $presion ? Validador::clasificarPresion($presion) : null;
            $hid  = $f['historial_id'] !== null ? (int)$f['historial_id'] : null;
            $lista = $hid !== null ? ($meds[$hid] ?? []) : [];
            $esAtendida = $f['estado'] === 'completada';
            if ($esAtendida) { $atendidas++; $ultima = $ultima ?? $f['fecha']; }

            $consultas[] = [
                'cita_id'         => (int)$f['cita_id'],
                'fecha'           => self::fmtFecha($f['fecha']),
                'hora'            => substr((string)$f['hora'], 0, 5),
                'motivo'          => $f['motivo'] ?: null,
                'estado'          => $f['estado'],
                'estado_etiqueta' => self::etiquetaEstado($f['estado']),
                'diagnostico'     => $f['diagnostico'] ?: null,
                'presion'         => $presion,
                'presion_etiqueta'=> $clas['etiqueta'] ?? null,
                'presion_clase'   => $clas['clase'] ?? null,
                'peso'            => $f['peso'] !== null ? (string)(float)$f['peso'] : null,
                'talla'           => $f['talla'] !== null ? (string)(float)$f['talla'] : null,
                'registrado_el'   => $f['creado_en'] ? self::fmtFechaHora($f['creado_en']) : null,
            ];
            if ($lista || !empty($f['receta_texto'])) {
                $medicamentos[] = [
                    'cita_id' => (int)$f['cita_id'], 'fecha' => self::fmtFecha($f['fecha']),
                    'medicamentos' => $lista, 'receta' => $f['receta_texto'] ?: null,
                ];
            }
            if (!empty($f['observacion'])) {
                $observaciones[] = ['fecha' => self::fmtFecha($f['fecha']), 'origen' => 'Consulta', 'texto' => $f['observacion']];
            }
        }

        // Tratamientos y seguimientos: se reutiliza el modelo existente (ya filtra por paciente Y médico)
        $tratamientos = [];
        foreach (TratamientoModel::delPaciente($pacienteId, $medicoId) as $t) {
            $segs = [];
            foreach ($t['seguimientos'] as $s) {
                $segs[] = ['fecha' => self::fmtFechaHora($s['creado_en']), 'evolucion' => $s['evolucion'], 'nota' => $s['nota']];
                $observaciones[] = ['fecha' => self::fmtFecha(substr((string)$s['creado_en'], 0, 10)),
                                    'origen' => 'Seguimiento de tratamiento', 'texto' => $s['nota']];
            }
            $tratamientos[] = [
                'descripcion'  => $t['descripcion'],
                'estado'       => $t['estado'],
                'inicio'       => self::fmtFecha($t['fecha_inicio']),
                'fin_prevista' => self::fmtFecha($t['fecha_fin_prevista']),
                'proximo_control' => self::fmtFecha($t['proximo_control']),
                'motivo_cierre'=> $t['motivo_cierre'] ?: null,
                'seguimientos' => $segs,
            ];
        }

        return [
            'paciente'      => $paciente,
            'antecedentes'  => $antecedentes,
            'resumen'       => [
                'total_consultas'  => count($consultas),
                'atendidas'        => $atendidas,
                'ultima_atencion'  => self::fmtFecha($ultima),
                'limitado'         => count($filas) >= self::LIMITE_CONSULTAS_PACIENTE,
            ],
            'consultas'     => $consultas,
            'tratamientos'  => $tratamientos,
            'medicamentos'  => $medicamentos,
            'observaciones' => $observaciones,
        ];
    }

    // ---------------------------------------------------------------- B) Registro semanal

    /**
     * Semana ISO (lunes a domingo) que contiene $fecha (Y-m-d). Si es nula o inválida, la semana actual.
     * 'invalida' = true cuando se pidió una fecha que no se pudo interpretar.
     */
    public static function rangoSemana(?string $fecha): array {
        $hoy = new DateTimeImmutable('today');
        $d = null; $invalida = false;
        if ($fecha !== null && trim($fecha) !== '') {
            $x = DateTimeImmutable::createFromFormat('!Y-m-d', trim($fecha));
            $okFmt = $x && $x->format('Y-m-d') === trim($fecha);
            if ($okFmt && $x >= new DateTimeImmutable('2000-01-01') && $x <= $hoy->modify('+3 years')) $d = $x;
            else $invalida = true;
        }
        $d = $d ?? $hoy;
        $lunes   = $d->modify('-' . ((int)$d->format('N') - 1) . ' days');
        $domingo = $lunes->modify('+6 days');
        $lunesHoy = $hoy->modify('-' . ((int)$hoy->format('N') - 1) . ' days');
        $difSem = (int)round(((int)$lunes->format('U') - (int)$lunesHoy->format('U')) / 604800);
        return [
            'desde'      => $lunes->format('Y-m-d'),
            'hasta'      => $domingo->format('Y-m-d'),
            'anterior'   => $lunes->modify('-7 days')->format('Y-m-d'),
            'siguiente'  => $lunes->modify('+7 days')->format('Y-m-d'),
            'actual'     => $lunesHoy->format('Y-m-d'),
            'es_actual'  => $difSem === 0,
            'relativa'   => $difSem === 0 ? 'Semana actual' : ($difSem === -1 ? 'Semana pasada' : ($difSem === 1 ? 'Próxima semana' : ($difSem < 0 ? 'Semana anterior' : 'Semana futura'))),
            'etiqueta'   => $lunes->format('d/m/Y') . ' al ' . $domingo->format('d/m/Y'),
            'invalida'   => $invalida,
        ];
    }

    /** Semanas (lunes) en las que el médico tiene citas, más recientes primero; siempre incluye la actual. */
    public static function semanasConActividad(int $medicoId, int $max = 26): array {
        $st = conexion::conectar()->prepare(
            "SELECT DISTINCT fecha FROM cita WHERE medico_id = :m ORDER BY fecha DESC LIMIT 800"
        );
        $st->execute([':m' => $medicoId]);
        $lunes = [];
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $f) {
            $d = new DateTimeImmutable((string)$f);
            $l = $d->modify('-' . ((int)$d->format('N') - 1) . ' days');
            $lunes[$l->format('Y-m-d')] = true;
        }
        $hoy = new DateTimeImmutable('today');
        $lunes[$hoy->modify('-' . ((int)$hoy->format('N') - 1) . ' days')->format('Y-m-d')] = true;
        krsort($lunes);
        $res = [];
        foreach (array_slice(array_keys($lunes), 0, $max) as $l) {
            $dom = (new DateTimeImmutable($l))->modify('+6 days');
            $res[] = ['lunes' => $l, 'etiqueta' => date('d/m/Y', strtotime($l)) . ' al ' . $dom->format('d/m/Y')];
        }
        return $res;
    }

    /**
     * Todo el contenido del registro semanal. $desde/$hasta = lunes/domingo (Y-m-d) ya validados.
     * Criterio de semana: la FECHA DE LA CITA (cita.fecha) para consultas, atenciones, diagnósticos,
     * medicamentos y observaciones de consulta; así una misma atención nunca se cuenta en dos semanas.
     */
    public static function registroSemanal(int $medicoId, string $desde, string $hasta): array {
        $cn = conexion::conectar();

        // A. Resumen de citas (todas las citas del médico con fecha en la semana, una fila = una cita)
        $st = $cn->prepare(
            "SELECT ec.nombre AS estado, COUNT(*) AS total
             FROM cita c INNER JOIN estado_cita ec ON ec.id = c.estado_cita_id
             WHERE c.medico_id = :m AND c.fecha BETWEEN :d AND :h
             GROUP BY ec.nombre"
        );
        $st->execute([':m' => $medicoId, ':d' => $desde, ':h' => $hasta]);
        $citas = ['total' => 0, 'atendidas' => 0, 'pendientes' => 0, 'canceladas' => 0];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $n = (int)$r['total']; $citas['total'] += $n;
            if ($r['estado'] === 'completada')      $citas['atendidas'] += $n;
            elseif ($r['estado'] === 'cancelada')   $citas['canceladas'] += $n;
            else                                    $citas['pendientes'] += $n;   // pendiente, confirmada, pendiente_aceptacion
        }

        // B. Atenciones realizadas (citas completadas). LEFT JOIN a historial: 1 historial por cita (UNIQUE), sin duplicados.
        $st = $cn->prepare(
            "SELECT c.id AS cita_id, c.fecha, c.hora, c.motivo, c.paciente_id,
                    u.nombre, u.apellido, u.ci, h.id AS historial_id
             FROM cita c
             INNER JOIN estado_cita ec ON ec.id = c.estado_cita_id
             INNER JOIN usuario u      ON u.id = c.paciente_id
             LEFT JOIN historial h     ON h.cita_id = c.id
             WHERE c.medico_id = :m AND ec.nombre = 'completada' AND c.fecha BETWEEN :d AND :h
             ORDER BY c.fecha, c.hora, c.id"
        );
        $st->execute([':m' => $medicoId, ':d' => $desde, ':h' => $hasta]);
        $atenciones = []; $pacientesUnicos = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $pacientesUnicos[(int)$r['paciente_id']] = true;
            $atenciones[] = [
                'cita_id' => (int)$r['cita_id'], 'fecha' => self::fmtFecha($r['fecha']), 'hora' => substr((string)$r['hora'], 0, 5),
                'paciente' => trim($r['nombre'] . ' ' . $r['apellido']), 'ci' => $r['ci'], 'motivo' => $r['motivo'] ?: null,
                'tiene_historial' => $r['historial_id'] !== null,
            ];
        }

        // Registros clínicos (historial) de las citas de la semana: base de diagnósticos, medicamentos y observaciones
        $st = $cn->prepare(
            "SELECT h.id AS historial_id, h.diagnostico, h.observacion, h.receta_texto, h.creado_en,
                    c.id AS cita_id, c.fecha, c.hora, u.nombre, u.apellido
             FROM historial h
             INNER JOIN cita c    ON c.id = h.cita_id
             INNER JOIN usuario u ON u.id = c.paciente_id
             WHERE c.medico_id = :m AND c.fecha BETWEEN :d AND :h
             ORDER BY c.fecha, c.hora, h.id"
        );
        $st->execute([':m' => $medicoId, ':d' => $desde, ':h' => $hasta]);
        $hist = $st->fetchAll(PDO::FETCH_ASSOC);
        $meds = self::medicamentosPorHistorial($cn, array_map(fn($h) => (int)$h['historial_id'], $hist));

        $diagnosticos = []; $medicamentos = []; $observaciones = [];
        foreach ($hist as $h) {
            $pac = trim($h['nombre'] . ' ' . $h['apellido']);
            $f = self::fmtFecha($h['fecha']); $hora = substr((string)$h['hora'], 0, 5);
            if (trim((string)$h['diagnostico']) !== '') {
                $diagnosticos[] = ['cita_id' => (int)$h['cita_id'], 'fecha' => $f, 'hora' => $hora, 'paciente' => $pac,
                                   'diagnostico' => $h['diagnostico'], 'registrado_el' => self::fmtFechaHora($h['creado_en'])];
            }
            $lista = $meds[(int)$h['historial_id']] ?? [];
            if ($lista || trim((string)$h['receta_texto']) !== '') {
                $medicamentos[] = ['cita_id' => (int)$h['cita_id'], 'fecha' => $f, 'paciente' => $pac,
                                   'medicamentos' => $lista, 'receta' => trim((string)$h['receta_texto']) ?: null];
            }
            if (trim((string)$h['observacion']) !== '') {
                $observaciones[] = ['fecha' => $f, 'hora' => $hora, 'paciente' => $pac, 'origen' => 'Consulta', 'texto' => $h['observacion'], 'orden' => $h['fecha'] . ' ' . $hora];
            }
        }

        // D. Tratamientos indicados en consultas de la semana (por cita); si no tienen cita, por su fecha de inicio.
        $st = $cn->prepare(
            "SELECT t.id, t.cita_id, t.descripcion, t.estado, t.fecha_inicio, t.fecha_fin_prevista, t.proximo_control,
                    u.nombre, u.apellido, c.fecha AS fecha_consulta
             FROM tratamiento t
             INNER JOIN usuario u ON u.id = t.paciente_id
             LEFT JOIN cita c     ON c.id = t.cita_id
             WHERE t.medico_id = :m
               AND ( (c.id IS NOT NULL AND c.fecha BETWEEN :d1 AND :h1)
                  OR (c.id IS NULL     AND t.fecha_inicio BETWEEN :d2 AND :h2) )
             ORDER BY COALESCE(c.fecha, t.fecha_inicio), t.id"
        );
        $st->execute([':m' => $medicoId, ':d1' => $desde, ':h1' => $hasta, ':d2' => $desde, ':h2' => $hasta]);
        $tratamientos = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $t) {
            $tratamientos[] = [
                'id' => (int)$t['id'], 'paciente' => trim($t['nombre'] . ' ' . $t['apellido']),
                'fecha' => self::fmtFecha($t['fecha_consulta'] ?? $t['fecha_inicio']),
                'descripcion' => $t['descripcion'], 'estado' => $t['estado'],
                'fin_prevista' => self::fmtFecha($t['fecha_fin_prevista']), 'proximo_control' => self::fmtFecha($t['proximo_control']),
            ];
        }

        // E. Tareas y actividades: solo registros reales (no existe una tabla de tareas; ver informe)
        $hoy = date('Y-m-d');
        $actividades = ['pendientes' => [], 'realizadas' => [], 'otras' => []];
        $ts0 = $desde . ' 00:00:00';
        $ts1 = (new DateTimeImmutable($hasta))->modify('+1 day')->format('Y-m-d') . ' 00:00:00';

        // E1. Controles de tratamiento programados en la semana (pendientes o vencidos)
        $st = $cn->prepare(
            "SELECT t.descripcion, t.proximo_control, u.nombre, u.apellido
             FROM tratamiento t INNER JOIN usuario u ON u.id = t.paciente_id
             WHERE t.medico_id = :m AND t.estado = 'activo' AND t.proximo_control BETWEEN :d AND :h
             ORDER BY t.proximo_control, t.id"
        );
        $st->execute([':m' => $medicoId, ':d' => $desde, ':h' => $hasta]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $vencido = $r['proximo_control'] < $hoy;
            $actividades['pendientes'][] = [
                'fecha' => self::fmtFecha($r['proximo_control']),
                'titulo' => 'Control de tratamiento — ' . trim($r['nombre'] . ' ' . $r['apellido']),
                'detalle' => $r['descripcion'],
                'etiqueta' => $vencido ? 'Vencido, sin seguimiento registrado' : 'Programado',
                'clase' => $vencido ? 'danger' : 'warning',
            ];
        }

        // E2. Seguimientos de tratamiento registrados en la semana (realizadas) y sus notas (observaciones)
        $st = $cn->prepare(
            "SELECT s.evolucion, s.nota, s.creado_en, t.descripcion, u.nombre, u.apellido
             FROM seguimiento_tratamiento s
             INNER JOIN tratamiento t ON t.id = s.tratamiento_id
             INNER JOIN usuario u     ON u.id = t.paciente_id
             WHERE s.medico_id = :m AND s.creado_en >= :a AND s.creado_en < :b
             ORDER BY s.creado_en, s.id"
        );
        $st->execute([':m' => $medicoId, ':a' => $ts0, ':b' => $ts1]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $pac = trim($r['nombre'] . ' ' . $r['apellido']);
            $actividades['realizadas'][] = [
                'fecha' => self::fmtFechaHora($r['creado_en']),
                'titulo' => 'Seguimiento de tratamiento — ' . $pac,
                'detalle' => $r['descripcion'], 'etiqueta' => 'Evolución: ' . $r['evolucion'], 'clase' => 'success',
            ];
            $observaciones[] = ['fecha' => self::fmtFecha(substr((string)$r['creado_en'], 0, 10)), 'hora' => substr((string)$r['creado_en'], 11, 5),
                                'paciente' => $pac, 'origen' => 'Seguimiento de tratamiento', 'texto' => $r['nota'],
                                'orden' => substr((string)$r['creado_en'], 0, 16)];
        }
        usort($observaciones, fn($a, $b) => strcmp($a['orden'], $b['orden']));

        // E3. Otras: solicitudes de horario/ausencia hechas en la semana y reasignaciones de citas recibidas
        $st = $cn->prepare(
            "SELECT tipo, fecha_inicio, fecha_fin, categoria, estado, creado_en
             FROM solicitud_horario WHERE medico_id = :m AND creado_en >= :a AND creado_en < :b ORDER BY creado_en, id"
        );
        $st->execute([':m' => $medicoId, ':a' => $ts0, ':b' => $ts1]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $actividades['otras'][] = [
                'fecha' => self::fmtFechaHora($r['creado_en']),
                'titulo' => ($r['tipo'] === 'ausencia' ? 'Solicitud de ausencia' : 'Solicitud de cambio de horario'),
                'detalle' => 'Del ' . self::fmtFecha($r['fecha_inicio']) . ' al ' . self::fmtFecha($r['fecha_fin']) . ' · ' . $r['categoria'],
                'etiqueta' => ucfirst($r['estado']), 'clase' => $r['estado'] === 'aprobada' ? 'success' : ($r['estado'] === 'pendiente' ? 'warning' : 'secondary'),
            ];
        }
        $reasignacionesDisponibles = true;
        try {
            $st = $cn->prepare(
                "SELECT r.estado, r.creado_en, c.fecha, c.hora
                 FROM reasignacion_cita r INNER JOIN cita c ON c.id = r.cita_id
                 WHERE r.medico_destino_id = :m AND r.creado_en >= :a AND r.creado_en < :b ORDER BY r.creado_en, r.id"
            );
            $st->execute([':m' => $medicoId, ':a' => $ts0, ':b' => $ts1]);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $esp = $r['estado'] === 'pendiente_respuesta';
                $item = [
                    'fecha' => self::fmtFechaHora($r['creado_en']),
                    'titulo' => 'Cita reasignada recibida',
                    'detalle' => 'Cita del ' . self::fmtFecha($r['fecha']) . ' ' . substr((string)$r['hora'], 0, 5),
                    'etiqueta' => str_replace('_', ' ', ucfirst($r['estado'])),
                    'clase' => $esp ? 'warning' : ($r['estado'] === 'aceptada' ? 'success' : 'secondary'),
                ];
                $actividades[$esp ? 'pendientes' : 'otras'][] = $item;
            }
        } catch (Throwable $e) {
            $reasignacionesDisponibles = false;   // migración de la Fase 2 no aplicada
            error_log('registroSemanal reasignaciones: ' . $e->getMessage());
        }

        return [
            'citas' => $citas,
            'pacientes_atendidos' => count($pacientesUnicos),
            'atenciones' => $atenciones,
            'diagnosticos' => $diagnosticos,
            'tratamientos' => $tratamientos,
            'medicamentos' => $medicamentos,
            'actividades' => $actividades,
            'observaciones' => $observaciones,
            'reasignaciones_disponibles' => $reasignacionesDisponibles,
        ];
    }

    // ---------------------------------------------------------------- utilidades

    /** @return array<int,string[]> historial_id => nombres de medicamentos (en orden de receta) */
    private static function medicamentosPorHistorial(PDO $cn, array $ids): array {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) return [];
        $ph = []; $p = [];
        foreach ($ids as $i => $id) { $ph[] = ":h$i"; $p[":h$i"] = $id; }
        $st = $cn->prepare(
            "SELECT r.historial_id, md.nombre FROM receta r
             INNER JOIN medicamento md ON md.id = r.medicamento_id
             WHERE r.historial_id IN (" . implode(',', $ph) . ") ORDER BY r.id"
        );
        $st->execute($p);
        $res = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) $res[(int)$r['historial_id']][] = $r['nombre'];
        return $res;
    }

    private static function fmtFecha($f): ?string {
        if ($f === null || $f === '' || $f === '0000-00-00') return null;
        $t = strtotime((string)$f);
        return $t === false ? null : date('d/m/Y', $t);
    }

    private static function fmtFechaHora($f): ?string {
        if ($f === null || $f === '') return null;
        $t = strtotime((string)$f);
        return $t === false ? null : date('d/m/Y H:i', $t);
    }

    private static function etiquetaEstado(string $e): string {
        return match ($e) {
            'completada' => 'Atendida', 'confirmada' => 'Confirmada', 'cancelada' => 'Cancelada',
            'pendiente_aceptacion' => 'Reasignada', default => 'Pendiente',
        };
    }
}
