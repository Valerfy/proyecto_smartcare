<?php
declare(strict_types=1);
require_once __DIR__ . '/../models/SolicitudHorarioModel.php';
require_once __DIR__ . '/../models/UsuarioModel.php';
require_once __DIR__ . '/../models/MedicoModel.php';
require_once __DIR__ . '/../models/AuditoriaModel.php';
require_once __DIR__ . '/../models/OptimizacionModel.php';
require_once __DIR__ . '/../models/NotificacionAdminModel.php';
require_once __DIR__ . '/../models/ReasignacionModel.php';

class AdminController {

    public function index() {
        $this->requireAuth();

        [$userData, $fotoActual] = $this->datosAdmin();
        $seccion = 'usuarios';

        $mensaje      = '';
        $errores      = [];   // error por campo: se muestra bajo cada input, igual que en el login
        $old          = [];   // lo que escribió el administrador, para no borrarle el formulario
        $editarUsuario = null;
        $editarMedico  = null;

        if (isset($_GET['editar'])) {
            $editarUsuario = UsuarioModel::findById((int)$_GET['editar']);
            if ($editarUsuario && $editarUsuario['rol'] === 'medico') {
                $editarMedico = MedicoModel::findByUsuarioId($editarUsuario['id']);
            }
        }

        // Cambiar el estado de una cuenta modifica datos: solo por POST (un enlace GET podría dispararse sin querer).
        // Y el administrador no puede desactivar su propia cuenta (se quedaría sin acceso).
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle'])) {
            $objetivo = (int)$_POST['toggle'];
            $msg = '';
            if ($objetivo === (int)$_SESSION['usuario_id']) {
                $msg = 'No puedes desactivar tu propia cuenta de administrador.';
            } elseif ($u = UsuarioModel::findById($objetivo)) {
                UsuarioModel::cambiarEstado($u['id'], $u['estado'] ? 0 : 1);
            }
            header('Location: index.php?controller=admin&action=index' . ($msg !== '' ? '&msg=' . urlencode($msg) : ''));
            exit();
        }
        if (isset($_GET['toggle'])) {   // enlaces antiguos: ya no ejecutan nada
            header('Location: index.php?controller=admin&action=index');
            exit();
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            [$mensaje, $errores, $old] = $this->procesarFormulario();
            if (!$errores && (!$mensaje || strpos($mensaje, 'correctamente') !== false)) {
                header('Location: index.php?controller=admin&action=index&msg=' . urlencode($mensaje));
                exit();
            }
        }

        if (isset($_GET['msg'])) {
            $mensaje = htmlspecialchars($_GET['msg']);
        }

        $usuarios       = UsuarioModel::listar();
        $especialidades = MedicoModel::especialidades();

        require_once __DIR__ . '/../views/admin/admin.php';
    }

    public function auditoria() {
        $this->requireAuth();
        [$userData, $fotoActual] = $this->datosAdmin();
        $seccion = 'auditoria';

        $filtros = [
            'tabla'      => $this->param('tabla'),
            'operacion'  => $this->param('operacion'),
            'usuario_id' => $this->param('usuario_id'),
            'desde'      => $this->param('desde'),
            'hasta'      => $this->param('hasta'),
        ];

        $limite      = 200;
        $eventos     = AuditoriaModel::listar($filtros, $limite);
        $stats       = AuditoriaModel::estadisticas();
        $tablas      = AuditoriaModel::tablas();
        $usuariosAud = AuditoriaModel::usuarios();

        require_once __DIR__ . '/../views/admin/auditoria.php';
    }

    /**
     * Fase 4: el apartado «Procedimientos y triggers» se retiró de la interfaz.
     * Los procedimientos almacenados y triggers siguen existiendo y funcionando en la BD.
     * Esta acción solo redirige para que marcadores antiguos no den error.
     */
    public function procedimientos() {
        $this->requireAuth();
        header('Location: index.php?controller=admin&action=index');
        exit();
    }

    public function optimizacion() {
        $this->requireAuth();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'reconstruir') {
            OptimizacionModel::reconstruir();
            header('Location: index.php?controller=admin&action=optimizacion&msg=reconstruido');
            exit();
        }

        [$userData, $fotoActual] = $this->datosAdmin();
        $seccion = 'optimizacion';

        $mensaje = (($_GET['msg'] ?? '') === 'reconstruido')
            ? 'El resumen se recalculó correctamente con sp_reconstruir_resumen_medico.' : '';

        $resumen        = OptimizacionModel::resumenMedicos();
        $inconsistentes = OptimizacionModel::inconsistencias();
        $indices        = OptimizacionModel::indices();
        $comparacion    = isset($_GET['benchmark']) ? OptimizacionModel::comparar(300) : null;

        require_once __DIR__ . '/../views/admin/optimizacion.php';
    }
    public function solicitudesHorario() {
    $this->requireAuth();
    [$userData, $fotoActual] = $this->datosAdmin();
    $seccion = 'solicitudes';
    $solicitudes = SolicitudHorarioModel::paraRevision();
    foreach ($solicitudes as &$s) {
        // Citas que el médico tiene en el rango: se conservan (no se cancelan) para reasignarlas después.
        $s['afectadas'] = ($s['tipo'] === 'ausencia' && in_array($s['estado'], ['pendiente', 'aprobada'], true))
            ? SolicitudHorarioModel::citasAfectadas((int)$s['medico_id'], max($s['fecha_inicio'], date('Y-m-d')), $s['fecha_fin'])
            : [];
    }
    unset($s);
    $error = $_SESSION['sol_error'] ?? null;
    $ok    = $_SESSION['sol_ok'] ?? null;
    unset($_SESSION['sol_error'], $_SESSION['sol_ok']);
    require_once __DIR__ . '/../views/admin/solicitudes_horario.php';
}

public function resolverSolicitud() {
    $this->requireAuth();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $e = SolicitudHorarioModel::resolver((int)($_POST['id'] ?? 0), (int)$_SESSION['usuario_id'],
                                             ($_POST['decision'] ?? '') === 'aprobar', (string)($_POST['respuesta'] ?? ''));
        $aprobo = ($_POST['decision'] ?? '') === 'aprobar';
        if ($e) $_SESSION['sol_error'] = $e;
        else    $_SESSION['sol_ok'] = $aprobo
                    ? 'Ausencia aprobada: el horario del médico queda INACTIVO solo en esas fechas. Sus citas se conservaron para reasignarlas.'
                    : 'Solicitud rechazada. El horario del médico no cambió.';
    }
    header('Location: index.php?controller=admin&action=solicitudesHorario'); exit();
}

    public function reasignar() {
        $this->requireAuth();   // solo administración inicia o retira reasignaciones
        require_once __DIR__ . '/../models/CitaModel.php';
        [$userData, $fotoActual] = $this->datosAdmin();
        $seccion = 'reasignar';
        $adminId = (int)$_SESSION['usuario_id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $ausenciaId = (int)($_POST['ausencia'] ?? 0);
            $origenId   = (int)($_POST['origen'] ?? 0);
            $volver     = $ausenciaId > 0 ? "&ausencia=$ausenciaId" : "&origen=$origenId"
                        . '&desde=' . urlencode((string)($_POST['desde'] ?? '')) . '&hasta=' . urlencode((string)($_POST['hasta'] ?? ''));
            $msgs = [];

            if (($_POST['accion'] ?? 'enviar') === 'retirar') {
                [$okR, $txt] = ReasignacionModel::retirar((int)($_POST['reasignacion_id'] ?? 0), $adminId);
                $msgs[] = [$okR ? 'success' : 'danger', $txt];
            } else {
                $nuevos = is_array($_POST['nuevo'] ?? null) ? $_POST['nuevo'] : [];
                $ok = 0;
                foreach ($nuevos as $citaId => $nuevoId) {
                    $citaId = (int)$citaId; $nuevoId = (int)$nuevoId;
                    if ($citaId <= 0 || $nuevoId <= 0) continue;                 // "No mover"
                    if ($ausenciaId <= 0) {                                     // modo manual: la cita debe ser del médico indicado
                        $cita = CitaModel::findById($citaId);
                        if (!$cita || (int)$cita['medico_id'] !== $origenId) { $msgs[] = ['danger', "Cita #$citaId: no pertenece al médico seleccionado."]; continue; }
                    }
                    [$okE, $txt] = ReasignacionModel::enviar($citaId, $nuevoId, $adminId, $ausenciaId > 0 ? $ausenciaId : null);
                    if ($okE) $ok++; else $msgs[] = ['warning', "Cita #$citaId: $txt"];
                }
                array_unshift($msgs, [$ok > 0 ? 'success' : 'info', $ok > 0
<<<<<<< HEAD
                    ? "Solicitudes enviadas: $ok. Cada médico debe aceptar o rechazar desde «Citas por aceptar»; hasta entonces la cita sigue con su médico actual."
=======
                    ? "Solicitudes enviadas: $ok. Cada médico debe aceptar o rechazar desde «Citas reasignadas»; hasta entonces la cita sigue con su médico actual."
>>>>>>> 23cc514f98f8b16ba6e8ad608db0b824f2bd5ee3
                    : 'No se envió ninguna solicitud.']);
            }
            $_SESSION['reasig_msgs'] = $msgs;
            header("Location: index.php?controller=admin&action=reasignar$volver");
            exit();
        }

        $mensajes = $_SESSION['reasig_msgs'] ?? [];
        unset($_SESSION['reasig_msgs']);

        $medicos    = array_values(array_filter(UsuarioModel::listar(), function ($u) { return $u['rol'] === 'medico'; }));
        $ausenciaId = (int)$this->param('ausencia');
        $origenId   = (int)$this->param('origen');
        $desde      = $this->fechaParam('desde') ?: date('Y-m-d');
        $hasta      = $this->fechaParam('hasta') ?: date('Y-m-d', strtotime('+30 days'));

        $ausencia = null;
        $citas    = [];
        if ($ausenciaId > 0) {
            // Todo sale de la solicitud aprobada: médico, especialidad, fechas y citas. No se vuelve a pedir nada.
            $ausencia = ReasignacionModel::ausenciaPorId($ausenciaId);
            if ($ausencia) {
                $origenId = (int)$ausencia['medico_id'];
                $citas    = ReasignacionModel::citasDeAusencia($ausencia);
            } else {
                $mensajes[] = ['danger', 'La ausencia indicada no existe o no está aprobada.'];
                $ausenciaId = 0;
            }
        } elseif ($origenId > 0) {
            $citas = ReasignacionModel::enriquecer(CitaModel::futurasDeMedico($origenId, $desde, $hasta));
        }

        $ausenciasVigentes = ReasignacionModel::ausenciasVigentes();
        $respuestas        = ReasignacionModel::respuestasAdmin(40);
        $notificaciones    = NotificacionAdminModel::recientes(15);

        require_once __DIR__ . '/../views/admin/reasignar.php';
    }
    public function marcarNotificaciones() {
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            NotificacionAdminModel::marcarTodasLeidas();
        }
        header('Location: index.php?controller=admin&action=reasignar');
        exit();
    }

    private function datosAdmin(): array {
        $userData    = UsuarioModel::findById($_SESSION['usuario_id']);
        $archivoFoto = basename((string)($userData['foto'] ?? ''));
        $fotoActual  = ($archivoFoto !== '' && is_file(__DIR__ . '/../assets/img/' . $archivoFoto))
            ? rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\') . '/assets/img/' . rawurlencode($archivoFoto)
            : '../assets/img/logo_cns.png';
        return [$userData, $fotoActual];
    }

    private function param(string $clave): string {
        $v = $_GET[$clave] ?? '';
        return is_string($v) ? trim($v) : '';
    }

    private function fechaParam(string $clave): string {
        $v  = $this->param($clave);
        $dt = DateTime::createFromFormat('Y-m-d', $v);
        return ($dt && $dt->format('Y-m-d') === $v) ? $v : '';
    }

    private function procesarFormulario(): array {
        $id             = isset($_POST['id']) ? (int)$_POST['id'] : null;
        $nombre         = trim($_POST['nombre']    ?? '');
        $ap_paterno     = preg_replace('/\s+/', ' ', trim($_POST['ap_paterno'] ?? ''));
        $ap_materno     = preg_replace('/\s+/', ' ', trim($_POST['ap_materno'] ?? ''));
        $ci             = strtoupper(trim($_POST['ci'] ?? ''));
        $correo         = trim($_POST['correo']    ?? '');
        $rol            = $_POST['rol']            ?? 'paciente';
        $matricula      = trim($_POST['matricula'] ?? '');
        $especialidadId = !empty($_POST['especialidad']) ? (int)$_POST['especialidad'] : null;
        $clave          = trim($_POST['clave']     ?? '');

        // Lo que se vuelve a mostrar en el formulario si hay errores (la contraseña nunca se devuelve)
        $old = [
            'nombre' => $nombre, 'ap_paterno' => $ap_paterno, 'ap_materno' => $ap_materno,
            'ci' => $ci, 'matricula' => $matricula, 'correo' => $correo, 'rol' => $rol,
            'especialidad' => $especialidadId ? (string)$especialidadId : '',
        ];

        $errores = array_filter([
            'nombre'     => Validador::nombre($nombre, 'Nombre'),
            'ap_paterno' => Validador::nombre($ap_paterno, 'Apellido paterno'),
            'ap_materno' => Validador::apellidoOpcional($ap_materno, 'Apellido materno'),
            'ci'         => Validador::ci($ci),
            'correo'     => (mb_strlen($correo) > 120 || !filter_var($correo, FILTER_VALIDATE_EMAIL)) ? 'Correo electrónico inválido.' : null,
            'matricula'  => Validador::matricula($matricula, $rol === 'medico'),
        ]);
        if ($rol === 'medico' && !$especialidadId) {
            $errores['especialidad'] = 'Selecciona una especialidad para el médico.';
        }
        if (!$id && $clave !== '' && ($ec = UsuarioModel::validarClaveNueva($clave, $clave))) {
            $errores['clave'] = $ec['clave'] ?? 'Contraseña inválida.';
        }
        if ($errores) {
            return ['', $errores, $old];
        }

        if ($id) {
            try {
                UsuarioModel::actualizar($id, $nombre, $ap_paterno, $ap_materno, $ci, $correo, $rol, $matricula,
                                         null, null, $especialidadId);
                return ['Usuario actualizado correctamente.', [], []];
            } catch (PDOException $e) {
                return $this->falloBD($e, 'actualizar', $old);
            } catch (InvalidArgumentException $e) {
                return ['Error: ' . $e->getMessage(), [], $old];
            }
        }

        $telefono  = trim($_POST['telefono']  ?? '');
        $direccion = trim($_POST['direccion'] ?? '');
        $ocupacion = trim($_POST['ocupacion'] ?? '');
        $fecha_nac = $_POST['fecha_nac']      ?? date('Y-m-d');

        $claveTexto = $clave ?: 'smartcare123';

        try {
            UsuarioModel::registrar(
                $nombre, $ap_paterno, $ap_materno, $ci, $telefono, $correo,
                $claveTexto, $fecha_nac, $direccion, $matricula,
                $ocupacion, null, $rol, $especialidadId
            );
            return ['Usuario creado correctamente.', [], []];
        } catch (PDOException $e) {
            return $this->falloBD($e, 'crear', $old);
        } catch (InvalidArgumentException $e) {
            return ['Error: ' . $e->getMessage(), [], $old];
        }
    }

    private function falloBD(PDOException $e, string $accion, array $old): array {
        [$campo, $texto] = $this->errorBD($e, $accion);
        return $campo ? ['', [$campo => $texto], $old] : ['Error: ' . $texto, [], $old];
    }

    private function errorBD(PDOException $e, string $accion): array {
        if ($e->getCode() === '23000') {
            $msg = $e->getMessage();
            if (strpos($msg, 'uq_usuario_ci') !== false) {
                return ['ci', 'El CI ingresado ya está registrado.'];
            }
            if (strpos($msg, 'uq_usuario_correo') !== false) {
                return ['correo', 'El correo ingresado ya está registrado.'];
            }
            if (strpos($msg, 'uq_medico_matricula') !== false) {
                return ['matricula', 'La matrícula ingresada ya está registrada.'];
            }
            if (stripos($msg, 'foreign key') !== false) {
                return [null, 'No se puede cambiar el rol de un usuario que ya tiene citas o historial.'];
            }
            return [null, 'Ya existe un usuario con esos datos.'];
        }
        return [null, 'Error inesperado al ' . $accion . ' el usuario.'];
    }

    private function requireAuth(): void {
        if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== 'admin') {
            header('Location: index.php?controller=auth&action=login');
            exit();
        }
    }
}
?>
