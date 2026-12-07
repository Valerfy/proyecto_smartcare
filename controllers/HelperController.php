<?php
declare(strict_types=1);
require_once __DIR__ . '/../models/UsuarioModel.php';
require_once __DIR__ . '/../models/CitaModel.php';
require_once __DIR__ . '/../models/MedicoModel.php';
require_once __DIR__ . '/../models/SolicitudHorarioModel.php';
require_once __DIR__ . '/../models/ReporteRecepcionModel.php';

class HelperController {

    public static function index() {
        self::requireAuth('recepcionista');
        $uid          = $_SESSION['usuario_id'];
        $userData     = UsuarioModel::findById($uid);
        $mensaje      = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['agendar'])) {
            $mensaje = self::agendarCita();
        }
        $tab          = $_GET['tab']          ?? 'agenda';
        $fecha_filtro = $_GET['fecha_filtro'] ?? date('Y-m-d');
        $cita_editar  = null;
        if (isset($_GET['editar'])) {
            $cita_editar = CitaModel::findById((int)$_GET['editar']);
        }
        
        $listaCitas = CitaModel::citasPorFecha($fecha_filtro);
$medicos    = MedicoModel::listar();
$pacientes  = UsuarioModel::listarPacientes();

// Disponibilidad real de cada médico (para que el formulario muestre solo sus horas libres)
$horariosMedicos = [];
$ocupadosMedicos = [];
$ausenciasMedicos = [];
if ($tab === 'agendar' || $cita_editar) {
    $idsMedicos       = array_map(function ($m) { return (int)$m['medico_id']; }, $medicos);
    $horariosMedicos  = MedicoModel::bloquesPorMedico($idsMedicos);
    $ocupadosMedicos  = CitaModel::horariosOcupados();
    $ausenciasMedicos = SolicitudHorarioModel::ausenciasPorMedico(
        $idsMedicos, date('Y-m-d'), date('Y-m-d', strtotime('+' . CitaModel::DIAS_MAX_ANTICIPACION . ' days')));
}
$reporteFichas = [];
$filtros = ReporteRecepcionModel::filtrosDesdeGet($_GET);
if ($tab === 'reportes') {
    $reporteFichas = ReporteRecepcionModel::listarFichas($filtros);
}

require_once __DIR__ . '/../views/helper/helper.php';
    }

    public static function editarCita() {
        self::requireAuth('recepcionista');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?controller=helper&action=index');
            exit();
        }
        $cita_id   = (int)($_POST['cita_id']  ?? 0);
        $medico_id = (int)($_POST['medico']    ?? 0);
        $fecha     = $_POST['fecha']           ?? '';
        $hora      = $_POST['hora']            ?? '';
        $motivo    = trim($_POST['motivo']     ?? '');
        if (Validador::textoClinico($motivo, 'Motivo', 3, 255)) {
            header("Location: index.php?controller=helper&action=index&editar={$cita_id}&error=motivo_invalido");
            exit();
        }
        if (!$cita_id || !$medico_id || !$fecha || !$hora) {
            header('Location: index.php?controller=helper&action=index&error=datos_incompletos');
            exit();
        }
        if (!CitaModel::horaValida((string)$hora) || CitaModel::validarFecha((string)$fecha) !== null) {
            header("Location: index.php?controller=helper&action=index&editar={$cita_id}&error=fecha_invalida");
            exit();
        }
        $ok = CitaModel::editarCita($cita_id, $medico_id, $fecha, $hora, $motivo);
        if ($ok !== 'ok') {
            $codigos = ['ocupado' => 'ocupado', 'ausente' => 'ausente', 'cerrada' => 'cerrada',
                        'medico_inactivo' => 'medico_inactivo', 'fuera_horario' => 'fuera_horario'];
            header("Location: index.php?controller=helper&action=index&editar={$cita_id}&error=" . ($codigos[$ok] ?? 'no_guardado'));
        } else {
            header("Location: index.php?controller=helper&action=index&tab=agenda&fecha_filtro={$fecha}&msg=actualizado");
        }
        exit();
    }

    /**
     * Transiciones permitidas para recepción. «completada» NO está aquí: solo la fija el médico al guardar el
     * diagnóstico (así nunca hay citas «completadas» sin registro clínico). Cancelada y completada son estados finales.
     */
    private const TRANSICIONES_RECEPCION = [
        'pendiente'  => ['confirmada', 'cancelada'],
        'confirmada' => ['pendiente', 'cancelada'],
    ];

    public static function cambiarEstado() {
        self::requireAuth('recepcionista');
        $id     = (int)($_GET['id']    ?? 0);
        $estado = trim((string)($_GET['estado'] ?? ''));
        $fecha  = (string)($_GET['fecha'] ?? '');
        $dt     = DateTime::createFromFormat('Y-m-d', $fecha);
        if (!$dt || $dt->format('Y-m-d') !== $fecha) $fecha = date('Y-m-d');
        $error  = '';

        $c = $id > 0 ? CitaModel::findById($id) : null;
        if (!$c) {
            $error = '&error=cita_inexistente';
        } elseif (!in_array($estado, self::TRANSICIONES_RECEPCION[$c['estado']] ?? [], true)) {
            error_log("[SmartCare] Transición de cita rechazada: #$id {$c['estado']} -> $estado");
            $error = '&error=transicion';
        } elseif (CitaModel::cambiarEstado($id, $estado)) {
            if (!empty($c['paciente_id'])) {
                $cuando = date('d/m/Y', strtotime($c['fecha'])) . ' a las ' . substr($c['hora'], 0, 5);
                if ($estado === 'confirmada' || $estado === 'cancelada') {
                    UsuarioModel::crearNotificacion(
                        $c['paciente_id'],
                        $estado === 'confirmada' ? 'Cita confirmada' : 'Cita cancelada',
                        $estado === 'confirmada' ? "Tu cita del $cuando fue confirmada." : "Tu cita del $cuando fue cancelada por recepción.",
                        $estado === 'confirmada' ? 'exito' : 'advertencia',
                        $id
                    );
                }
            }
        } else {
            $error = '&error=no_guardado';
        }
        header("Location: index.php?controller=helper&action=index&tab=agenda&fecha_filtro={$fecha}{$error}");
        exit();
    }

    public static function ficha() {
    self::requireAuth('recepcionista');

    $id = (int)($_GET['id'] ?? 0);

    $cita = CitaModel::fichaCompleta($id);

    if (!$cita) {
        die('Cita no encontrada.');
    }

    $paciente = trim($cita['paciente_nombre'] . ' ' . $cita['paciente_apellido']);
    $medico   = trim($cita['medico_nombre'] . ' ' . $cita['medico_apellido']);

    $numero_ficha = str_pad((string)$id, 4, '0', STR_PAD_LEFT);

    require_once __DIR__ . '/../views/helper/ficha.php';
}
    // Clave para firmar el enlace del QR (cámbiala por una frase tuya).
    // Producción: define la variable de entorno SMARTCARE_FICHA_KEY (o crea config/ficha_clave.php que haga `return 'frase';`).
    // Sin ninguna de las dos se usa la clave por defecto (compatible con los QR ya impresos), pero ES PÚBLICA en el código.
    private const CLAVE_FICHA = 'smartcare-cns-ficha-cambia-esta-frase';

    private static function claveFicha(): string {
        $env = getenv('SMARTCARE_FICHA_KEY');
        if (is_string($env) && $env !== '') return $env;
        $archivo = __DIR__ . '/../config/ficha_clave.php';
        if (is_file($archivo)) {
            $k = include $archivo;
            if (is_string($k) && $k !== '') return $k;
        }
        return self::CLAVE_FICHA;
    }

    private static function tokenFicha(int $id): string {
        return substr(hash_hmac('sha256', 'ficha:' . $id, self::claveFicha()), 0, 16);
    }

    // Lo abre el QR de la ficha: muestra la ficha a quien la escanee (sin iniciar sesión).
    public static function verFicha() {
        $codigo = (string)($_GET['codigo'] ?? '');
        $t      = (string)($_GET['t'] ?? '');
        if (!preg_match('/^FICHA-(\d{1,10})$/', $codigo, $m)
            || !hash_equals(self::tokenFicha((int)$m[1]), $t)) {
            http_response_code(404);
            die('Ficha no válida o enlace incompleto.');
        }
        $id   = (int)$m[1];
        $cita = CitaModel::fichaCompleta($id);
        if (!$cita) { http_response_code(404); die('Ficha no encontrada.'); }

        $paciente     = trim($cita['paciente_nombre'] . ' ' . $cita['paciente_apellido']);
        $medico       = trim($cita['medico_nombre'] . ' ' . $cita['medico_apellido']);
        $numero_ficha = str_pad((string)$id, 4, '0', STR_PAD_LEFT);
        $esHoy        = $cita['fecha'] === date('Y-m-d');
        // Solo el recepcionista con sesión iniciada ve el botón de confirmar llegada
        $puedeConfirmar = ($_SESSION['rol'] ?? '') === 'recepcionista'
                          && $esHoy && $cita['estado'] === 'pendiente';
        require_once __DIR__ . '/../views/helper/ver_ficha.php';
    }

public static function escanear() {
    self::requireAuth('recepcionista');
    require_once __DIR__ . '/../views/helper/escanear.php';
}
public static function buscarFicha() {          // lo llama el escáner
    self::requireAuth('recepcionista');
    header('Content-Type: application/json; charset=utf-8');
    // Acepta "FICHA-0024" o el enlace completo que lleva el QR (…&codigo=FICHA-0024)
    if (!preg_match('/FICHA-(\d{1,10})(?!\d)/', (string)($_GET['codigo'] ?? ''), $m)) {
        echo json_encode(['ok' => false, 'msg' => 'Este QR no es una ficha de SmartCare.']); exit();
    }
    $id = (int)$m[1];
    $c  = CitaModel::fichaCompleta($id);
    if (!$c) { echo json_encode(['ok' => false, 'msg' => 'Ficha no encontrada.']); exit(); }
    echo json_encode([
        'ok' => true, 'id' => $id,
        'paciente' => trim($c['paciente_nombre'] . ' ' . $c['paciente_apellido']),
        'medico'   => trim($c['medico_nombre'] . ' ' . $c['medico_apellido']),
        'fecha'    => date('d/m/Y', strtotime($c['fecha'])), 'hora' => substr($c['hora'], 0, 5),
        'fecha_iso'=> $c['fecha'],
        'estado'   => $c['estado'],
        'es_hoy'   => $c['fecha'] === date('Y-m-d'),
        'puede_confirmar' => $c['fecha'] === date('Y-m-d') && $c['estado'] === 'pendiente',
    ]);
    exit();
}
    private static function agendarCita(): string {
        $medicoId   = (int)($_POST['medico'] ?? 0);
        $fecha      = $_POST['fecha']        ?? '';
        $hora       = $_POST['hora']         ?? '';
        $motivo     = trim($_POST['motivo']  ?? '');
        if ($errMotivo = Validador::textoClinico($motivo, 'Motivo', 3, 255)) {
            return '<div class="alert alert-danger">' . htmlspecialchars($errMotivo) . '</div>';
        }
        $pacienteId = null;
        if (!empty($_POST['paciente'])) {
            $pacienteId = (int)$_POST['paciente'];
        } elseif (!empty($_POST['nombre_nuevo']) && !empty($_POST['ap_paterno_nuevo'])) {
            $ci     = trim($_POST['ci_nuevo'] ?? '');
            $errNuevo = Validador::nombre(trim($_POST['nombre_nuevo']), 'Nombre')
                     ?? Validador::nombre(trim($_POST['ap_paterno_nuevo']), 'Apellido paterno')
                     ?? Validador::apellidoOpcional(trim($_POST['ap_materno_nuevo'] ?? ''), 'Apellido materno')
                     ?? ($ci !== '' ? Validador::ci($ci) : null);
            if ($errNuevo) return '<div class="alert alert-danger">' . htmlspecialchars($errNuevo) . '</div>';
            $correo = 'temp.' . time() . rand(100, 999) . '@temp.com';
            try {
                $pacienteId = UsuarioModel::registrar(
                    trim($_POST['nombre_nuevo']),
                    trim($_POST['ap_paterno_nuevo']),
                    trim($_POST['ap_materno_nuevo'] ?? ''),
                    $ci ?: ('TEMP' . time()),
                    '00000000', $correo,
                    bin2hex(random_bytes(16)),   // clave aleatoria: la cuenta temporal no tiene una contraseña conocida
                    '2000-01-01', 'No especificada', '0', 'No especificada', null
                );
            } catch (PDOException $e) {
                return '<div class="alert alert-danger">No se pudo registrar al paciente: el CI ya existe.</div>';
            }
        }
        if (!$pacienteId || !$medicoId || !$fecha || !$hora) {
            return '<div class="alert alert-danger">Faltan datos para agendar la cita.</div>';
        }
        if (!CitaModel::horaValida((string)$hora)) {
            return '<div class="alert alert-danger">La hora seleccionada no es válida.</div>';
        }
        if (($errFecha = CitaModel::validarFecha((string)$fecha)) !== null) {
            return '<div class="alert alert-danger">' . htmlspecialchars($errFecha) . '</div>';
        }
        if (!MedicoModel::atiendeEn($medicoId, $fecha, $hora)) {
            return '<div class="alert alert-danger">El médico no atiende en ese día u horario.</div>';
        }
        if ($fecha . ' ' . substr($hora, 0, 5) < date('Y-m-d H:i')) {
            return '<div class="alert alert-danger">No puedes agendar una cita en una hora que ya pasó.</div>';
        }
        if (!CitaModel::horarioDisponible($medicoId, $fecha, $hora)) {
            return '<div class="alert alert-warning">El horario ya está ocupado.</div>';
        }
        if (!CitaModel::pacienteDisponible($pacienteId, $fecha, $hora)) {
            return '<div class="alert alert-warning">El paciente ya tiene otra cita a esa fecha y hora.</div>';
        }
        $citaId = CitaModel::agendar($pacienteId, $medicoId, $fecha, $hora, $motivo, $_SESSION['usuario_id'] ?? null);
        if (!$citaId) {
            return '<div class="alert alert-danger">No se pudo agendar la cita. Intenta con otro horario.</div>';
        }
        UsuarioModel::crearNotificacion(
            $pacienteId,
            'Cita agendada',
            'Recepción registró tu cita para el ' . date('d/m/Y', strtotime($fecha)) . ' a las ' . substr($hora, 0, 5) . '.',
            'exito',
            $citaId
        );
        return '<div class="alert alert-success">Cita agendada correctamente.</div>';
    }
    
        public static function exportarReportePDF() {
        self::requireAuth('recepcionista');
        require_once __DIR__ . '/../views/components/reporte_utils.php';

        $filtros = ReporteRecepcionModel::filtrosDesdeGet($_GET);
        $fichas  = ReporteRecepcionModel::listarFichas($filtros);

        // Nombre del médico filtrado (para mostrarlo en el encabezado del PDF)
        $medicoNombre = '';
        if (!empty($filtros['medico_id'])) {
            foreach (MedicoModel::listar() as $m) {
                if ((int)$m['medico_id'] === (int)$filtros['medico_id']) {
                    $medicoNombre = trim($m['nombre'] . ' ' . $m['apellido']);
                    break;
                }
            }
        }

        $periodoAnt = rep_periodo_anterior($filtros['fecha_desde'], $filtros['fecha_hasta']);
        $antTotal = $antNuevos = $antAntiguos = null;
        if ($periodoAnt) {
            $fAnt = $filtros;
            $fAnt['fecha_desde'] = $periodoAnt[0];
            $fAnt['fecha_hasta'] = $periodoAnt[1];
            $fichasAnt   = ReporteRecepcionModel::listarFichas($fAnt);
            $antTotal    = count($fichasAnt);
            $antNuevos   = count(array_filter($fichasAnt, fn($f) => ($f['tipo_usuario'] ?? '') === 'Nuevo'));
            $antAntiguos = $antTotal - $antNuevos;
        }

        require_once __DIR__ . '/../views/helper/reporte_pdf.php';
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
