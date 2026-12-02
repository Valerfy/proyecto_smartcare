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

$ausencias_mes = [];
$stAus = conexion::conectar()->prepare(
    "SELECT fecha_inicio, fecha_fin FROM solicitud_horario
     WHERE medico_id = :m AND tipo = 'ausencia' AND estado = 'aprobada'
       AND fecha_fin >= :inicio AND fecha_inicio <= :fin"
);
$inicioMes = sprintf('%04d-%02d-01', $cal_anio, $cal_mes);
$finMes    = date('Y-m-t', strtotime($inicioMes));
$stAus->execute([':m' => $medicoId, ':inicio' => $inicioMes, ':fin' => $finMes]);
foreach ($stAus->fetchAll(PDO::FETCH_ASSOC) as $a) {
    $f = strtotime($a['fecha_inicio']);
    $t = strtotime($a['fecha_fin']);
    for ($d = $f; $d <= $t; $d += 86400) {
        if ((int)date('Y', $d) === $cal_anio && (int)date('n', $d) === $cal_mes) {
            $ausencias_mes[(int)date('j', $d)] = true;
        }
    }
}

require_once __DIR__ . '/../views/medico/index.php';

    }
    public static function horarios() {
    self::requireAuth('medico');
    $uid     = (int)$_SESSION['usuario_id'];
    $medico  = MedicoModel::findByUsuarioId($uid);
    $foto    = self::fotoUrl($medico['foto'] ?? '');
    $horarios    = MedicoModel::horariosDelMedico($uid);          // solo lectura
    $solicitudes = SolicitudHorarioModel::delMedico($uid);
    $error = $_SESSION['sol_error'] ?? null;  $ok = $_SESSION['sol_ok'] ?? null;
    unset($_SESSION['sol_error'], $_SESSION['sol_ok']);
    $dias = [1=>'Lunes',2=>'Martes',3=>'Miércoles',4=>'Jueves',5=>'Viernes',6=>'Sábado',7=>'Domingo'];
    require_once __DIR__ . '/../views/medico/horarios.php';
}

public static function crearSolicitud() {
    self::requireAuth('medico');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $e = SolicitudHorarioModel::crear((int)$_SESSION['usuario_id'], $_POST);
        if ($e) $_SESSION['sol_error'] = $e;
        else    $_SESSION['sol_ok'] = 'Solicitud enviada. Recepción o administración la revisará.';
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

    public static function historial() {
        self::requireAuth('medico');
        $uid         = $_SESSION['usuario_id'];
        $medico      = MedicoModel::findByUsuarioId($uid);
        $foto        = self::fotoUrl($medico['foto'] ?? '');
        $medicoId    = $medico['medico_id'];
        $busqueda    = trim($_GET['buscar'] ?? '');
        $historiales = HistorialModel::historialMedico($medicoId, $busqueda);
        require_once __DIR__ . '/../views/medico/historial-doctor.php';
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

        $uid      = $_SESSION['usuario_id'];
        $medico   = MedicoModel::findByUsuarioId($uid);
        $foto     = self::fotoUrl($medico['foto'] ?? '');
        $medicoId = $medico['medico_id'];

        $fechaDesde = trim($_GET['fecha_desde'] ?? '');
        $fechaHasta = trim($_GET['fecha_hasta'] ?? '');
        $pacienteId = !empty($_GET['paciente_id']) ? (int)$_GET['paciente_id'] : null;

        $historiales  = ReporteModel::historialParaReporte($medicoId, $fechaDesde, $fechaHasta, $pacienteId);
        $estadisticas = ReporteModel::estadisticasMedico($medicoId, $fechaDesde, $fechaHasta);
        $pacientes    = ReporteModel::pacientesParaFiltro($medicoId);

        // Comparación con el periodo anterior (solo si hay Desde y Hasta)
        $periodoAnt      = rep_periodo_anterior($fechaDesde, $fechaHasta);
        $estadisticasAnt = $periodoAnt
            ? ReporteModel::estadisticasMedico($medicoId, $periodoAnt[0], $periodoAnt[1])
            : null;

        require_once __DIR__ . '/../views/medico/reportes.php';
    }

    public static function exportarReportePDF() {
        self::requireAuth('medico');
        require_once __DIR__ . '/../models/ReporteModel.php';
        require_once __DIR__ . '/../views/components/reporte_utils.php';

        $uid      = $_SESSION['usuario_id'];
        $medico   = MedicoModel::findByUsuarioId($uid);
        $medicoId = $medico['medico_id'];

        $fechaDesde = trim($_GET['fecha_desde'] ?? '');
        $fechaHasta = trim($_GET['fecha_hasta'] ?? '');
        $pacienteId = !empty($_GET['paciente_id']) ? (int)$_GET['paciente_id'] : null;

        $historiales  = ReporteModel::historialParaReporte($medicoId, $fechaDesde, $fechaHasta, $pacienteId);
        $estadisticas = ReporteModel::estadisticasMedico($medicoId, $fechaDesde, $fechaHasta);

        $periodoAnt      = rep_periodo_anterior($fechaDesde, $fechaHasta);
        $estadisticasAnt = $periodoAnt
            ? ReporteModel::estadisticasMedico($medicoId, $periodoAnt[0], $periodoAnt[1])
            : null;

        $nombreMedico = 'Dr(a). ' . htmlspecialchars($medico['nombre'] . ' ' . $medico['apellido']);
        $especialidad = htmlspecialchars($medico['especialidad'] ?? '');

        require_once __DIR__ . '/../views/medico/reporte_pdf.php';
        exit();
    }
      private static function fotoUrl(?string $foto): string {
        $archivo = basename((string)$foto);
        if ($archivo !== '' && is_file(__DIR__ . '/../assets/img/' . $archivo)) {
            $base = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
            return $base . '/assets/img/' . rawurlencode($archivo);
        }
        return 'https://cdn-icons-png.flaticon.com/512/3774/3774299.png';
    }

    public static function citasPendientes() {
        self::requireAuth('medico');
        $uid      = (int)$_SESSION['usuario_id'];
        $medico   = MedicoModel::findByUsuarioId($uid);
        if (!$medico) die('Error: No se encontró el perfil del médico.');
        $foto     = self::fotoUrl($medico['foto'] ?? '');
        $medicoId = (int)$medico['medico_id'];

        $citas = CitaModel::citasPendientesAceptacion($medicoId);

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

        $citaId   = (int)($_POST['cita_id'] ?? 0);
        $decision = $_POST['decision'] ?? '';
        $uid      = (int)$_SESSION['usuario_id'];
        $medico   = MedicoModel::findByUsuarioId($uid);
        $medicoId = (int)($medico['medico_id'] ?? 0);

        // Se lee antes de cambiar nada: después de aceptar/rechazar el médico de la cita puede ser otro.
        $cita = $citaId > 0 ? CitaModel::findById($citaId) : null;
        $quien   = 'Dr(a). ' . trim($_SESSION['nombre'] . ' ' . ($_SESSION['apellido'] ?? ''));
        $cuando  = $cita ? date('d/m/Y', strtotime($cita['fecha'])) . ' a las ' . substr($cita['hora'], 0, 5) : '';
        $paciente = $cita ? trim($cita['nombre'] . ' ' . $cita['apellido']) : '';
        // Justificación que escribe el médico al rechazar (obligatoria, se le muestra al administrador)
        $motivoRechazo = trim((string)($_POST['motivo'] ?? ''));
        $motivoRechazo = preg_replace('/\s+/u', ' ', $motivoRechazo);
        $motivoRechazo = mb_substr($motivoRechazo, 0, 255);
        $antes    = '';
        if ($cita && !empty($cita['medico_anterior_id'])) {
            $ant   = UsuarioModel::findById((int)$cita['medico_anterior_id']);
            $antes = $ant ? 'Dr(a). ' . trim($ant['nombre'] . ' ' . $ant['apellido']) : '';
        }

        if (!$cita || $medicoId <= 0) {
            $_SESSION['msg_reasignacion']      = 'No se encontró la cita.';
            $_SESSION['msg_reasignacion_tipo'] = 'danger';
        } elseif ($decision === 'aceptar') {
            if (CitaModel::aceptarReasignacion($citaId, $medicoId)) {
                $_SESSION['msg_reasignacion']      = 'Cita aceptada. Ya aparece en tu agenda.';
                $_SESSION['msg_reasignacion_tipo'] = 'success';
                NotificacionAdminModel::crear('Reasignación aceptada',
                    "$quien ACEPTÓ la cita de $paciente del $cuando" . ($antes !== '' ? " (antes con $antes)." : '.'),
                    'exito', $citaId);
                self::avisarPaciente($cita['paciente_id'], 'Cita reasignada: confirmada',
                    "Tu cita del $cuando será atendida por $quien. La fecha y la hora no cambian.", 'exito', $citaId);
            } else {
                $_SESSION['msg_reasignacion']      = 'No se pudo aceptar la cita (ya fue respondida o no es tuya).';
                $_SESSION['msg_reasignacion_tipo'] = 'danger';
            }
        } elseif ($decision === 'rechazar' && mb_strlen($motivoRechazo) < 5) {
            $_SESSION['msg_reasignacion']      = 'Para rechazar una cita debes escribir una justificación (mínimo 5 caracteres). La cita sigue pendiente.';
            $_SESSION['msg_reasignacion_tipo'] = 'danger';
        } elseif ($decision === 'rechazar') {
            $res = CitaModel::rechazarReasignacion($citaId, $medicoId);
            if ($res === 'devuelta') {
                $_SESSION['msg_reasignacion']      = 'Cita rechazada. Volvió al médico que la tenía antes.';
                $_SESSION['msg_reasignacion_tipo'] = 'warning';
                NotificacionAdminModel::crear('Reasignación rechazada',
                    "$quien RECHAZÓ la cita de $paciente del $cuando. La cita volvió a "
                    . ($antes !== '' ? $antes : 'su médico original') . ". Puedes reasignarla a otro médico. "
                    . "Justificación del médico: «$motivoRechazo»",
                    'advertencia', $citaId);
                self::avisarPaciente($cita['paciente_id'], 'Tu cita no cambió de médico',
                    "El médico asignado no pudo tomar tu cita del $cuando. Se mantiene con tu médico original.", 'info', $citaId);
            } elseif ($res === 'cancelada') {
                $_SESSION['msg_reasignacion']      = 'Cita rechazada. El horario anterior ya no estaba libre, por lo que la cita quedó cancelada.';
                $_SESSION['msg_reasignacion_tipo'] = 'warning';
                NotificacionAdminModel::crear('Reasignación rechazada: cita cancelada',
                    "$quien RECHAZÓ la cita de $paciente del $cuando y el horario anterior ya estaba ocupado, "
                    . "por lo que la cita quedó CANCELADA. El paciente debe agendar una nueva. "
                    . "Justificación del médico: «$motivoRechazo»",
                    'peligro', $citaId);
                self::avisarPaciente($cita['paciente_id'], 'Cita cancelada',
                    "No fue posible mantener tu cita del $cuando. Por favor agenda una nueva cita.", 'peligro', $citaId);
            } else {
                $_SESSION['msg_reasignacion']      = 'No se pudo rechazar la cita (ya fue respondida o no es tuya).';
                $_SESSION['msg_reasignacion_tipo'] = 'danger';
            }
        }

        header('Location: index.php?controller=medico&action=citasPendientes');
        exit();
    }

    /** Notifica al paciente sin que un fallo de envío (p. ej. WhatsApp) tumbe la operación. */
    private static function avisarPaciente($pacienteId, string $titulo, string $mensaje, string $tipo, int $citaId): void {
        try {
            UsuarioModel::crearNotificacion($pacienteId, $titulo, $mensaje, $tipo, $citaId);
        } catch (Throwable $e) {
            error_log('avisarPaciente: ' . $e->getMessage());
        }
    }

    private static function requireAuth(string $rol): void {
        if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== $rol) {
            header('Location: index.php?controller=auth&action=login');
            exit();
        }
    }
}
?>
