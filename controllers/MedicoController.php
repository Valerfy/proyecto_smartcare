<?php
declare(strict_types=1);
require_once __DIR__ . '/../models/UsuarioModel.php';
require_once __DIR__ . '/../models/CitaModel.php';
require_once __DIR__ . '/../models/HistorialModel.php';
require_once __DIR__ . '/../models/MedicoModel.php';
require_once __DIR__ . '/../models/SolicitudHorarioModel.php';
require_once __DIR__ . '/../models/TratamientoModel.php';
require_once __DIR__ . '/../models/Validador.php';
require_once __DIR__ . '/../models/NotificacionAdminModel.php';
require_once __DIR__ . '/../models/ReasignacionModel.php';
require_once __DIR__ . '/../models/RegistroMedicoModel.php';

class MedicoController {

    public static function index() {
        self::requireAuth('medico');
        $uid        = $_SESSION['usuario_id'];
        $medico     = MedicoModel::findByUsuarioId($uid);
        if (!$medico) die('Error: No se encontró el perfil del médico.');
        $medicoId   = $medico['medico_id'];
        $foto       = self::fotoUrl($medico['foto'] ?? '');
        $citas_hoy   = CitaModel::citasHoyMedico($medicoId);
        $contadores  = CitaModel::contadoresHoy($medicoId);
        $cal_anio    = isset($_GET['cal_anio']) ? (int)$_GET['cal_anio'] : (int)date('Y');
        $cal_mes     = isset($_GET['cal_mes'])  ? (int)$_GET['cal_mes']  : (int)date('m');
        if ($cal_mes < 1)  { $cal_mes = 12; $cal_anio--; }
        if ($cal_mes > 12) { $cal_mes = 1;  $cal_anio++; }
        $citas_mes   = CitaModel::citasMesMedico($medicoId, $cal_anio, $cal_mes);
        $citas_por_dia = [];
        foreach ($citas_mes as $c) {
        $dia = (int)date('j', strtotime($c['fecha']));
        $citas_por_dia[$dia][] = $c;
        }

$inicioMes = sprintf('%04d-%02d-01', $cal_anio, $cal_mes);
$finMes    = date('Y-m-t', strtotime($inicioMes));
$ausencias_mes = [];   // día del mes => true (AUSENTE: ausencia aprobada)
foreach (array_keys(SolicitudHorarioModel::fechasAusente((int)$medicoId, $inicioMes, $finMes)) as $f) {
    $ausencias_mes[(int)date('j', strtotime($f))] = true;
}
$ausente_hoy = SolicitudHorarioModel::enAusencia((int)$medicoId, date('Y-m-d'));

require_once __DIR__ . '/../views/medico/index.php';

    }
    public static function horarios() {
    self::requireAuth('medico');
    $uid     = (int)$_SESSION['usuario_id'];
    $medico  = MedicoModel::findByUsuarioId($uid);
    $foto    = self::fotoUrl($medico['foto'] ?? '');
    $horarios    = MedicoModel::horariosDelMedico($uid);
    $solicitudes = SolicitudHorarioModel::delMedico($uid);
    $ausenciasVigentes = SolicitudHorarioModel::proximasAusenciasMedico($uid);   // fechas INACTIVAS
<<<<<<< HEAD
    // Qué pasó con las citas de cada ausencia (aceptadas por otro médico / esperando respuesta)
    try {
        $avanceReasig = ReasignacionModel::resumenPorAusencias(array_map(fn($a) => (int)$a['id'], $ausenciasVigentes));
    } catch (Throwable $e) { error_log('resumenPorAusencias: ' . $e->getMessage()); $avanceReasig = []; }
=======
>>>>>>> 23cc514f98f8b16ba6e8ad608db0b824f2bd5ee3
    $error = $_SESSION['sol_error'] ?? null;  $ok = $_SESSION['sol_ok'] ?? null;
    $old   = $_SESSION['sol_old'] ?? null;     // lo que el médico había escrito si hubo error (para reabrir el formulario)
    unset($_SESSION['sol_error'], $_SESSION['sol_ok'], $_SESSION['sol_old']);
    $dias = [1=>'Lunes',2=>'Martes',3=>'Miércoles',4=>'Jueves',5=>'Viernes',6=>'Sábado',7=>'Domingo'];
    require_once __DIR__ . '/../views/medico/horarios.php';
}

public static function crearSolicitud() {
    self::requireAuth('medico');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $e = SolicitudHorarioModel::crear((int)$_SESSION['usuario_id'], $_POST);
<<<<<<< HEAD
        if ($e) {
            $_SESSION['sol_error'] = $e;
            $_SESSION['sol_old'] = array_intersect_key($_POST,
                array_flip(['tipo','fecha_inicio','fecha_fin','categoria','detalle','urgente','dia_semana','hora_inicio','hora_fin']));
        }
        else    $_SESSION['sol_ok'] = 'Solicitud enviada. Administración la revisará y verás su respuesta en «Mis solicitudes». Tu horario no cambia hasta que sea aprobada.';
=======
        if ($e) $_SESSION['sol_error'] = $e;
        else    $_SESSION['sol_ok'] = 'Solicitud enviada. Administración la revisará; tu horario no cambia hasta que sea aprobada.';
>>>>>>> 23cc514f98f8b16ba6e8ad608db0b824f2bd5ee3
    }
    header('Location: index.php?controller=medico&action=horarios'); exit();
}

public static function cancelarSolicitud() {
    self::requireAuth('medico');
    if ($_SERVER['REQUEST_METHOD'] === 'POST')
        SolicitudHorarioModel::cancelar((int)($_POST['id'] ?? 0), (int)$_SESSION['usuario_id']);
    header('Location: index.php?controller=medico&action=horarios'); exit();
}

    public static function citas() {
        self::requireAuth('medico');
        $uid      = $_SESSION['usuario_id'];
        $medico   = MedicoModel::findByUsuarioId($uid);
        $foto     = self::fotoUrl($medico['foto'] ?? '');
        $medicoId = $medico['medico_id'];
        $citas    = CitaModel::citasMedico($medicoId);
        require_once __DIR__ . '/../views/medico/citas_doctor.php';
    }

    public static function atenderCita() {
        self::requireAuth('medico');
        $id   = (int)($_GET['id'] ?? 0);
        $cita = CitaModel::findById($id);
        if (!$cita || (int)$cita['medico_id'] !== (int)$_SESSION['usuario_id']) {
            header('Location: index.php?controller=medico&action=index');
            exit();
        }
        if ($motivo = CitaModel::motivoNoAtendible($cita)) {
            header('Location: index.php?controller=medico&action=index&msg=' . $motivo);
            exit();
        }
        $uid    = $_SESSION['usuario_id'];
        $medico = MedicoModel::findByUsuarioId($uid);
        $foto   = self::fotoUrl($medico['foto'] ?? '');
        $errores = $_SESSION['consulta_errores'] ?? []; $old = $_SESSION['consulta_old'] ?? [];
        unset($_SESSION['consulta_errores'], $_SESSION['consulta_old']);
        require_once __DIR__ . '/../views/medico/atender_cita.php';
    }
    
   public static function guardarDiagnostico() {
    self::requireAuth('medico');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: index.php?controller=medico&action=index');
        exit();
    }

    $citaId           = (int)($_POST['cita_id']          ?? 0);
    $iniciaTrat = !empty($_POST['iniciar_tratamiento']);
    $diagnostico      = trim($_POST['diagnostico']        ?? '');
    $observacion      = trim($_POST['observacion']        ?? '');
    $receta = trim($_POST['receta'] ?? '');
    $tipo_sangre      = trim($_POST['tipo_sangre']        ?? '');
    $enfermedades     = trim($_POST['enfermedades']       ?? '');
    $alergias         = trim($_POST['alergias']           ?? '');
    $medicamentos     = trim($_POST['medicamentos']       ?? '');
    $presion_arterial = trim($_POST['presion_arterial']   ?? '');
    $peso             = ($_POST['peso'] ?? '') !== '' ? (float)$_POST['peso']  : null;
    $talla            = ($_POST['talla'] ?? '') !== '' ? (float)$_POST['talla'] : null;

    if (!$citaId || empty($diagnostico)) {
        header('Location: index.php?controller=medico&action=index');
        exit();
    }

    $errores = array_filter([
    Validador::textoClinico($diagnostico, 'Diagnóstico', 5, 500, true),
    Validador::textoClinico($observacion, 'Observaciones', 5, 1000),
    Validador::receta($receta),
    Validador::listaClinica($medicamentos, 'Medicamentos', 150),
    Validador::listaClinica($enfermedades, 'Enfermedades', 200),
    Validador::listaClinica($alergias, 'Alergias', 200),
    Validador::presion($presion_arterial),
    Validador::tipoSangre($tipo_sangre),
    Validador::numeroEntre((string)($_POST['peso']  ?? ''), 'Peso (kg)', 1, 300),
    Validador::numeroEntre((string)($_POST['talla'] ?? ''), 'Talla (m)', 0.5, 2.5),
    $iniciaTrat ? TratamientoModel::validar(trim($_POST['trat_descripcion'] ?? ''),
                                        trim($_POST['trat_fin'] ?? ''), trim($_POST['trat_proximo'] ?? '')) : null,
]);
if ($errores) {
    $_SESSION['consulta_errores'] = array_values($errores);
    $_SESSION['consulta_old']     = $_POST;
    header("Location: index.php?controller=medico&action=atenderCita&id=$citaId");
    exit();
}

    $citaProp = CitaModel::findById($citaId);
if (!$citaProp || (int)$citaProp['medico_id'] !== (int)$_SESSION['usuario_id']) {
    header('Location: index.php?controller=medico&action=index'); exit();
}
    if ($motivo = CitaModel::motivoNoAtendible($citaProp)) {
        header('Location: index.php?controller=medico&action=index&msg=' . $motivo); exit();
    }

    $ok = HistorialModel::guardarDiagnostico(
        $citaId, $diagnostico, $observacion,
        $tipo_sangre, $enfermedades, $alergias,
        $medicamentos, $presion_arterial, $peso, $talla, $receta
    );
    if ($ok) {
        $cita = CitaModel::findById($citaId);
        if ($cita && !empty($cita['paciente_id'])) {
            UsuarioModel::crearNotificacion(
                $cita['paciente_id'],
                'Diagnóstico disponible',
                'El médico ha registrado tu diagnóstico. Puedes verlo en tu historial clínico.',
                'info',
                $citaId
            );
        if ($iniciaTrat) {
            try {
                TratamientoModel::crear((int)$cita['paciente_id'], (int)$_SESSION['usuario_id'], $citaId,
                    trim($_POST['trat_descripcion'] ?? ''), trim($_POST['trat_fin'] ?? ''), trim($_POST['trat_proximo'] ?? ''));
            } catch (Throwable $e) {
                error_log('crear tratamiento: ' . $e->getMessage());
            }
        }
        }
        header('Location: index.php?controller=medico&action=index&msg=exito');
    } else {
        header("Location: index.php?controller=medico&action=atenderCita&id=$citaId&error=1");
    }
    exit();
}

    public static function misPacientes() {
        self::requireAuth('medico');
        $uid       = $_SESSION['usuario_id'];
        $medico    = MedicoModel::findByUsuarioId($uid);
        $foto      = self::fotoUrl($medico['foto'] ?? '');
        $medicoId  = $medico['medico_id'];
        $busqueda  = trim($_GET['buscar'] ?? '');
        $pacientes = MedicoModel::pacientesDelMedico($medicoId, $busqueda);
        require_once __DIR__ . '/../views/medico/mis_pacientes.php';
    }

    /** FASE 3: «Historial clínico» pasó a ser «Registro semanal». La URL antigua se conserva y redirige. */
    public static function historial() {
        self::requireAuth('medico');
        header('Location: index.php?controller=medico&action=registroSemanal');
        exit();
    }

    /** FASE 3-B: Registro semanal de actividad médica (solo lectura). */
    public static function registroSemanal() {
        self::requireAuth('medico');
        $uid      = $_SESSION['usuario_id'];
        $medico   = MedicoModel::findByUsuarioId($uid);
        if (!$medico) die('Error: No se encontró el perfil del médico.');
        $foto     = self::fotoUrl($medico['foto'] ?? '');
        $medicoId = (int)$medico['medico_id'];

        $fechaParam = isset($_GET['fecha']) && is_string($_GET['fecha']) ? $_GET['fecha'] : null;
        $semana     = RegistroMedicoModel::rangoSemana($fechaParam);
        $errorCarga = null;
        $datos      = null;
        $semanas    = [];
        try {
            $datos   = RegistroMedicoModel::registroSemanal($medicoId, $semana['desde'], $semana['hasta']);
            $semanas = RegistroMedicoModel::semanasConActividad($medicoId);
        } catch (Throwable $e) {
            error_log('registroSemanal: ' . $e->getMessage());
            $errorCarga = 'No se pudo cargar el registro de esta semana. Inténtalo de nuevo; si persiste, avisa al administrador.';
        }
        require_once __DIR__ . '/../views/medico/registro_semanal.php';
    }

    /**
     * FASE 3-A: historial clínico de un paciente para la ventana flotante de «Mis pacientes» (JSON).
     * El médico sale SIEMPRE de la sesión; el paciente solo se acepta si ese médico ya tiene citas con él.
     */
    public static function historialPaciente() {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');
        header('X-Content-Type-Options: nosniff');
        $flags = JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE;

        if (!isset($_SESSION['usuario_id']) || ($_SESSION['rol'] ?? '') !== 'medico') {
            http_response_code(401);
            echo json_encode(['ok' => false, 'error' => 'Tu sesión expiró. Vuelve a iniciar sesión.'], $flags);
            exit();
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            echo json_encode(['ok' => false, 'error' => 'Método no permitido.'], $flags);
            exit();
        }
        $pid = filter_var($_GET['paciente_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($pid === false || $pid === null) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Paciente no válido.'], $flags);
            exit();
        }
        try {
            $h = RegistroMedicoModel::historialDePaciente((int)$_SESSION['usuario_id'], (int)$pid);
        } catch (Throwable $e) {
            error_log('historialPaciente: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'No se pudo cargar el historial. Inténtalo de nuevo.'], $flags);
            exit();
        }
        if ($h === null) {   // sin cita con ese paciente (o paciente inexistente): misma respuesta
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'No tienes autorización para consultar el historial de este paciente.'], $flags);
            exit();
        }
        echo json_encode(['ok' => true] + $h, $flags);
        exit();
    }

    public static function perfil() {
        self::requireAuth('medico');
        $uid     = $_SESSION['usuario_id'];
        $medico  = MedicoModel::findByUsuarioId($uid);
        $foto    = self::fotoUrl($medico['foto'] ?? '');
        $mensaje = '';
        $mensajeError = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $telefono  = trim($_POST['telefono']  ?? '');
            $direccion = preg_replace('/\s+/', ' ', trim($_POST['direccion'] ?? ''));
            $errores   = array_filter([Validador::telefono($telefono), Validador::direccion($direccion)]);
            if ($errores) {
                $mensajeError = implode(' ', $errores);
            } else {
                $uBase = UsuarioModel::findById($uid);
                UsuarioModel::actualizar(
                    $uid, $medico['nombre'], $uBase['ap_paterno'], $uBase['ap_materno'],
                    $medico['ci'], $medico['correo'], $medico['rol'],
                    $medico['matricula'] ?? '', $telefono, $direccion
                );
                $mensaje = 'Datos actualizados correctamente.';
                $medico  = MedicoModel::findByUsuarioId($uid);
            }
        }
        $datos      = $medico;
        $fotoActual = self::fotoUrl($medico['foto'] ?? '');
        require_once __DIR__ . '/../views/medico/mi-perfil.php';
    }
    public static function reportes() {
        self::requireAuth('medico');
        require_once __DIR__ . '/../models/ReporteModel.php';
        require_once __DIR__ . '/../views/components/reporte_utils.php';

        $medico   = MedicoModel::findByUsuarioId($_SESSION['usuario_id']);
        $foto     = self::fotoUrl($medico['foto'] ?? '');
        $medicoId = $medico['medico_id'];

        extract(self::cargarReporte($medicoId));
        $pacientes = ReporteModel::pacientesParaFiltro($medicoId);

        require_once __DIR__ . '/../views/medico/reportes.php';
    }

    public static function exportarReportePDF() {
        self::requireAuth('medico');
        require_once __DIR__ . '/../models/ReporteModel.php';
        require_once __DIR__ . '/../views/components/reporte_utils.php';

        $medico   = MedicoModel::findByUsuarioId($_SESSION['usuario_id']);
        $medicoId = $medico['medico_id'];

        extract(self::cargarReporte($medicoId));

        $nombreMedico = 'Dr(a). ' . htmlspecialchars($medico['nombre'] . ' ' . $medico['apellido']);
        $especialidad = htmlspecialchars($medico['especialidad'] ?? '');

        require_once __DIR__ . '/../views/medico/reporte_pdf.php';
        exit();
    }

    private static function cargarReporte($medicoId): array {
        $fechaDesde  = trim($_GET['fecha_desde'] ?? '');
        $fechaHasta  = trim($_GET['fecha_hasta'] ?? '');
        $pacienteId  = !empty($_GET['paciente_id']) ? (int)$_GET['paciente_id'] : null;
        $tipoSangre  = ReporteModel::tipoValido($_GET['tipo_sangre'] ?? '');
        $compatibles = $tipoSangre !== '' && !empty($_GET['compatibles']);
        $tipos       = $tipoSangre !== '' ? [$tipoSangre] : [];

        $historiales  = ReporteModel::historialParaReporte($medicoId, $fechaDesde, $fechaHasta, $pacienteId, $tipos);
        $estadisticas = ReporteModel::estadisticasMedico($medicoId, $fechaDesde, $fechaHasta, $tipos);
        $tratamientos = ReporteModel::tratamientosResumen($medicoId, $fechaDesde, $fechaHasta, $tipos);
        $porDia       = ReporteModel::citasPorDiaSemana($medicoId, $fechaDesde, $fechaHasta, $tipos);
        $conteoSangre = ReporteModel::conteoSangrePacientes($medicoId);
        $donantes     = $tipoSangre !== '' ? ReporteModel::pacientesPorSangre($medicoId, $tipoSangre, $compatibles) : [];

        $periodoAnt      = rep_periodo_anterior($fechaDesde, $fechaHasta);
        $estadisticasAnt = $periodoAnt
            ? ReporteModel::estadisticasMedico($medicoId, $periodoAnt[0], $periodoAnt[1], $tipos)
            : null;

        return compact(
            'fechaDesde', 'fechaHasta', 'pacienteId', 'tipoSangre', 'compatibles',
            'historiales', 'estadisticas', 'tratamientos', 'porDia', 'conteoSangre',
            'donantes', 'periodoAnt', 'estadisticasAnt'
        );
    }

    private static function fotoUrl(?string $foto): string {
        $archivo = basename((string)$foto);
        if ($archivo !== '' && is_file(__DIR__ . '/../assets/img/' . $archivo)) {
            $base = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
            return $base . '/assets/img/' . rawurlencode($archivo);
        }
        return '../assets/img/logo_cns.png';
    }

    public static function citasPendientes() {
        self::requireAuth('medico');
        $uid      = (int)$_SESSION['usuario_id'];
        $medico   = MedicoModel::findByUsuarioId($uid);
        if (!$medico) die('Error: No se encontró el perfil del médico.');
        $foto     = self::fotoUrl($medico['foto'] ?? '');
        $medicoId = (int)$medico['medico_id'];

        $citas      = ReasignacionModel::pendientesDeMedico($medicoId);
        $respondidas = ReasignacionModel::respondidasDeMedico($medicoId);

        $mensaje     = $_SESSION['msg_reasignacion']      ?? null;
        $mensajeTipo = $_SESSION['msg_reasignacion_tipo'] ?? 'info';
        unset($_SESSION['msg_reasignacion'], $_SESSION['msg_reasignacion_tipo']);

        require_once __DIR__ . '/../views/medico/citas_pendientes.php';
    }

    public static function responderReasignacion() {
        self::requireAuth('medico');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?controller=medico&action=citasPendientes');
            exit();
        }
        $reasigId = (int)($_POST['reasignacion_id'] ?? 0);
        $decision = (string)($_POST['decision'] ?? '');
        $medicoId = (int)$_SESSION['usuario_id'];   // el receptor siempre es el médico con sesión: no se confía en el formulario

        if ($reasigId <= 0 || !in_array($decision, ['aceptar', 'rechazar'], true)) {
            [$ok, $msg] = [false, 'Solicitud inválida.'];
        } elseif ($decision === 'aceptar') {
            [$ok, $msg] = ReasignacionModel::aceptar($reasigId, $medicoId);
        } else {
            [$ok, $msg] = ReasignacionModel::rechazar($reasigId, $medicoId, (string)($_POST['motivo'] ?? ''));
        }
        $_SESSION['msg_reasignacion']      = $msg;
        $_SESSION['msg_reasignacion_tipo'] = $ok ? ($decision === 'aceptar' ? 'success' : 'warning') : 'danger';
        header('Location: index.php?controller=medico&action=citasPendientes');
        exit();
    }

    private static function requireAuth(string $rol): void {
        if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== $rol) {
            header('Location: index.php?controller=auth&action=login');
            exit();
        }
    }
}
?>
