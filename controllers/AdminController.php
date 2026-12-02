<?php
declare(strict_types=1);
require_once __DIR__ . '/../models/SolicitudHorarioModel.php';
require_once __DIR__ . '/../models/UsuarioModel.php';
require_once __DIR__ . '/../models/MedicoModel.php';
require_once __DIR__ . '/../models/AuditoriaModel.php';
require_once __DIR__ . '/../models/ProcedimientoModel.php';
require_once __DIR__ . '/../models/OptimizacionModel.php';
require_once __DIR__ . '/../models/NotificacionAdminModel.php';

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

        if (isset($_GET['toggle'])) {
            $u = UsuarioModel::findById((int)$_GET['toggle']);
            if ($u) {
                UsuarioModel::cambiarEstado($u['id'], $u['estado'] ? 0 : 1);
            }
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

    /**
     * Módulo de AUDITORÍA (solo administrador): muestra la bitácora que llenan
     * automáticamente los triggers de la base de datos.
     */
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
     * Módulo de PROCEDIMIENTOS ALMACENADOS y TRIGGERS: demuestra en la interfaz los
     * procedimientos de reporte y lista los objetos que existen en el gestor de BD.
     */
    public function procedimientos() {
        $this->requireAuth();
        [$userData, $fotoActual] = $this->datosAdmin();
        $seccion = 'procedimientos';

        $f = [
            'desde'     => $this->fechaParam('desde'),
            'hasta'     => $this->fechaParam('hasta'),
            'medico_id' => (int)$this->param('medico_id'),
            'estado'    => $this->param('estado'),
        ];
        if (!in_array($f['estado'], ProcedimientoModel::ESTADOS_CITA, true)) {
            $f['estado'] = '';
        }

        $ejecutado = isset($_GET['reporte']);
        $reporte   = $ejecutado
            ? ProcedimientoModel::reporteCitas(
                $f['desde'] ?: null, $f['hasta'] ?: null,
                $f['medico_id'] > 0 ? $f['medico_id'] : null, $f['estado'] ?: null)
            : [];

        $resumen        = ProcedimientoModel::resumenSistema();
        $procedimientos = ProcedimientoModel::procedimientos();
        $triggers       = ProcedimientoModel::triggers();
        $medicos        = array_values(array_filter(
            UsuarioModel::listar(),
            function ($u) { return $u['rol'] === 'medico'; }
        ));

        require_once __DIR__ . '/../views/admin/procedimientos.php';
    }

    /**
     * Módulo de OPTIMIZACIÓN: resumen por médico mantenido por triggers, comparación
     * de rendimiento e índices.
     */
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
        $s['afectadas'] = ($s['tipo'] === 'ausencia' && $s['estado'] === 'pendiente')
            ? SolicitudHorarioModel::citasAfectadas((int)$s['medico_id'], $s['fecha_inicio'], $s['fecha_fin'])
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
        if ($e) $_SESSION['sol_error'] = $e; else $_SESSION['sol_ok'] = 'Solicitud resuelta.';
    }
    header('Location: index.php?controller=admin&action=solicitudesHorario'); exit();
}

    public function reasignar() {
        $this->requireAuth();
        require_once __DIR__ . '/../models/CitaModel.php';
        [$userData, $fotoActual] = $this->datosAdmin();
        $seccion = 'reasignar';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $origenId = (int)($_POST['origen'] ?? 0);
            $nuevos   = is_array($_POST['nuevo'] ?? null) ? $_POST['nuevo'] : [];
            $ok = $fallo = 0;
            foreach ($nuevos as $citaId => $nuevoId) {
                $citaId = (int)$citaId; $nuevoId = (int)$nuevoId;
                if ($citaId <= 0 || $nuevoId <= 0) continue;             // "No mover"
                $cita = CitaModel::findById($citaId);
                if (!$cita || (int)$cita['medico_id'] !== $origenId || $nuevoId === $origenId) { $fallo++; continue; }
                if (CitaModel::reasignar($citaId, $nuevoId) === 'ok') {
                    $ok++;
                    $nm = UsuarioModel::findById($nuevoId);
                    // Solo se avisa al paciente (la tabla de notificaciones es de pacientes).
                    // El médico nuevo ve la cita en "Citas reasignadas", con un contador en su menú.
                    try {
                        UsuarioModel::crearNotificacion(
                            $cita['paciente_id'],
                            'Cita reasignada',
                            'Tu cita del ' . date('d/m/Y', strtotime($cita['fecha'])) . ' a las ' . substr($cita['hora'], 0, 5)
                            . ' fue reasignada a Dr(a). ' . ($nm ? $nm['nombre'] . ' ' . $nm['apellido'] : '')
                            . ', quien debe aceptarla. La fecha y la hora no cambian; te avisaremos cuando responda.',
                            'info', $citaId
                        );
                    } catch (Throwable $e) {
                        error_log('Notificación reasignación: ' . $e->getMessage());
                    }
                } else {
                    $fallo++;
                }
            }
            header("Location: index.php?controller=admin&action=reasignar&origen=$origenId&ok=$ok&fallo=$fallo");
            exit();
        }

        $medicos  = array_values(array_filter(UsuarioModel::listar(), function ($u) { return $u['rol'] === 'medico'; }));
        $origenId = (int)$this->param('origen');
        $desde    = $this->fechaParam('desde') ?: date('Y-m-d');
        $hasta    = $this->fechaParam('hasta') ?: date('Y-m-d', strtotime('+30 days'));
        $ok       = isset($_GET['ok'])    ? (int)$_GET['ok']    : null;
        $fallo    = isset($_GET['fallo']) ? (int)$_GET['fallo'] : 0;

        $citas = [];
        if ($origenId > 0) {
            $citas = CitaModel::futurasDeMedico($origenId, $desde, $hasta);
            foreach ($citas as &$c) {
                $c['candidatos'] = CitaModel::medicosReemplazo((int)$c['id']);
            }
            unset($c);
        }

        $pendientesAceptacion = CitaModel::reasignacionesPendientes();
        $notificaciones       = NotificacionAdminModel::recientes(15);

        require_once __DIR__ . '/../views/admin/reasignar.php';
    }
    /** Marca como leídas las notificaciones del administrador y vuelve a la pantalla de reasignar. */
    public function marcarNotificaciones() {
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            NotificacionAdminModel::marcarTodasLeidas();
        }
        header('Location: index.php?controller=admin&action=reasignar');
        exit();
    }

    /** Usuario administrador en sesión y la URL de su foto (para la barra lateral). */
    private function datosAdmin(): array {
        $userData    = UsuarioModel::findById($_SESSION['usuario_id']);
        $archivoFoto = basename((string)($userData['foto'] ?? ''));
        $fotoActual  = ($archivoFoto !== '' && is_file(__DIR__ . '/../assets/img/' . $archivoFoto))
            ? rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\') . '/assets/img/' . rawurlencode($archivoFoto)
            : '../assets/img/logo_cns.png';
        return [$userData, $fotoActual];
    }

    /** Parámetro GET como texto (ignora arreglos). */
    private function param(string $clave): string {
        $v = $_GET[$clave] ?? '';
        return is_string($v) ? trim($v) : '';
    }

    /** Parámetro GET que debe ser una fecha Y-m-d válida; si no, ''. */
    private function fechaParam(string $clave): string {
        $v  = $this->param($clave);
        $dt = DateTime::createFromFormat('Y-m-d', $v);
        return ($dt && $dt->format('Y-m-d') === $v) ? $v : '';
    }

    /**
     * Valida y guarda el formulario de usuarios.
     * Devuelve [mensaje general, errores por campo, valores escritos]: si algo falla, la vista
     * vuelve a pintar el formulario con lo que el administrador escribió y cada error bajo su campo.
     */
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

    /** Error de la base de datos: si es de un campo (CI, correo, matrícula) va bajo ese campo; si no, como aviso general. */
    private function falloBD(PDOException $e, string $accion, array $old): array {
        [$campo, $texto] = $this->errorBD($e, $accion);
        return $campo ? ['', [$campo => $texto], $old] : ['Error: ' . $texto, [], $old];
    }

    /** @return array{0:?string,1:string} [campo al que pertenece el error (o null), mensaje] */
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
