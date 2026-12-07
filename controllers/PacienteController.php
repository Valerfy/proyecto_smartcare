<?php
declare(strict_types=1);
require_once __DIR__ . '/../models/UsuarioModel.php';
require_once __DIR__ . '/../models/CitaModel.php';
require_once __DIR__ . '/../models/HistorialModel.php';
require_once __DIR__ . '/../models/MedicoModel.php';
require_once __DIR__ . '/../models/SolicitudHorarioModel.php';

class PacienteController {

    public static function index() {
        self::requireAuth('paciente');
        $uid        = (int)$_SESSION['usuario_id'];
        $usuario    = UsuarioModel::findById($uid);
        $fotoPerfil = self::fotoUrl($usuario['foto'] ?? '', $uid);
        $proximas   = CitaModel::proximasPaciente($uid, 10);
        require_once __DIR__ . '/../views/paciente/index.php';
    }

    public static function solicitarCita() {
    self::requireAuth('paciente');
    $uid            = (int)$_SESSION['usuario_id'];
    $usuario        = UsuarioModel::findById($uid);
    $fotoPerfil     = self::fotoUrl($usuario['foto'] ?? '', $uid);
    $medicos        = MedicoModel::listar();
    $especialidades = MedicoModel::especialidades();
    $mensaje        = '';
    $error          = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $medicoId = (int)($_POST['medico_id'] ?? 0);
        $fecha    = $_POST['fecha']    ?? '';
        $hora     = $_POST['hora']     ?? '';
        $motivo   = trim($_POST['motivo'] ?? '');

        if (!$medicoId || !$fecha || !$hora) {
            $error = 'Faltan datos para agendar la cita.';
        } elseif (($errMotivo = Validador::textoClinico($motivo, 'Motivo', 3, 255)) !== null) {
            $error = $errMotivo;
        } elseif (!CitaModel::horaValida((string)$hora)) {
            $error = 'La hora seleccionada no es válida.';
        } elseif (($errFecha = CitaModel::validarFecha((string)$fecha)) !== null) {
            $error = $errFecha;
        } elseif (!MedicoModel::atiendeEn($medicoId, $fecha, $hora)) {
            $error = 'El médico no atiende en ese día u horario. Por favor elige otro.';
        } elseif ($fecha . ' ' . substr($hora, 0, 5) < date('Y-m-d H:i')) {
            $error = 'No puedes agendar una cita en una fecha u hora que ya pasó.';
        } elseif (!CitaModel::horarioDisponible($medicoId, $fecha, $hora)) {
            $error = 'Ese horario ya está ocupado. Por favor elige otro.';
        } elseif (!CitaModel::pacienteDisponible($uid, $fecha, $hora)) {
            $error = 'Ya tienes otra cita a esa misma fecha y hora.';
        } else {
            $citaId = CitaModel::agendar($uid, $medicoId, $fecha, $hora, $motivo);
            if ($citaId) {
                UsuarioModel::crearNotificacion(
                    $uid,
                    'Cita agendada',
                    'Tu cita fue registrada para el ' . date('d/m/Y', strtotime($fecha)) . ' a las ' . substr($hora, 0, 5) . '. Te esperamos puntualmente.',
                    'exito',
                    $citaId
                );
                header('Location: index.php?controller=paciente&action=misCitas&msg=cita_agendada');
                exit();
            }
            switch (CitaModel::$ultimoResultado) {
                case 'medico_ocupado':    $error = 'Ese horario ya está ocupado. Por favor elige otro.'; break;
                case 'paciente_ocupado':  $error = 'Ya tienes otra cita a esa misma fecha y hora.'; break;
                case 'paciente_invalido': $error = 'Tu cuenta no tiene perfil de paciente. Contacta a recepción.'; break;
                case 'medico_invalido':   $error = 'El médico seleccionado ya no está disponible.'; break;
                case 'medico_ausente':    $error = 'El médico no atiende en esa fecha. Por favor elige otra.'; break;
                default:
                    // El detalle técnico ya quedó en el registro de errores (CitaModel::agendar); no se muestra al usuario.
                    $error = 'No se pudo registrar la cita. Inténtalo de nuevo o elige otro horario.';
            }
        }
    }

    $idsMedicos        = array_map(function ($m) { return (int)$m['medico_id']; }, $medicos);
    $horariosPorMedico = MedicoModel::horariosPorMedico($idsMedicos);
    $ocupados          = CitaModel::horariosOcupados();
    // Fechas en que cada médico está AUSENTE (ausencia aprobada): el calendario las deshabilita.
    $ausenciasPorMedico = SolicitudHorarioModel::ausenciasPorMedico(
        $idsMedicos, date('Y-m-d'), date('Y-m-d', strtotime('+' . CitaModel::DIAS_MAX_ANTICIPACION . ' days')));

    $medicosData = [];
    foreach ($medicos as $m) {
        $mid   = (int)$m['medico_id'];
        $espId = $m['especialidad_id'] ?? 0;
        $medicosData[$espId][] = [
            'id'       => $mid,
            'nombre'   => 'Dr(a). ' . $m['nombre'] . ' ' . $m['apellido'],
            'horarios' => $horariosPorMedico[$mid] ?? [],
            'ausencias' => $ausenciasPorMedico[$mid] ?? [],
        ];
    }
    require_once __DIR__ . '/../views/paciente/solicitar-cita.php';
}

    public static function misCitas() {
        self::requireAuth('paciente');
        $uid         = (int)$_SESSION['usuario_id'];
        $usuario     = UsuarioModel::findById($uid);
        $fotoPerfil  = self::fotoUrl($usuario['foto'] ?? '', $uid);
        $todas_citas = CitaModel::todasCitasPaciente($uid);
        require_once __DIR__ . '/../views/paciente/mis-citas.php';
    }

    public static function cancelarCita() {
        self::requireAuth('paciente');
        $uid = (int)$_SESSION['usuario_id'];

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?controller=paciente&action=misCitas');
            exit();
        }

        $citaId    = (int)($_POST['cita_id'] ?? 0);
        $resultado = $citaId ? CitaModel::cancelarPorPaciente($citaId, $uid) : 'no_cancelable';

        if ($resultado === 'ok') {
            UsuarioModel::crearNotificacion(
                $uid,
                'Cita cancelada',
                'Cancelaste tu cita correctamente.',
                'advertencia',
                $citaId
            );
        }

        header('Location: index.php?controller=paciente&action=misCitas&msg=cita_' . $resultado);
        exit();
    }

    public static function historial() {
        self::requireAuth('paciente');
        $uid        = (int)$_SESSION['usuario_id'];
        $usuario    = UsuarioModel::findById($uid);
        $fotoPerfil = self::fotoUrl($usuario['foto'] ?? '', $uid);
        $historial  = HistorialModel::historialPaciente($uid);
        require_once __DIR__ . '/../views/paciente/historial.php';
    }

    public static function perfil() {
        self::requireAuth('paciente');
        $uid        = (int)$_SESSION['usuario_id'];
        $usuario    = UsuarioModel::findById($uid);
        $fotoPerfil = self::fotoUrl($usuario['foto'] ?? '', $uid);
        $mensaje    = '';
        $errores    = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Nombre, apellidos, fecha de nacimiento y CI NO son editables:
            // siempre se toman de la base de datos, nunca de lo que llegue en el POST.
            $nombre      = $usuario['nombre'];
            $ap_paterno  = $usuario['ap_paterno'] ?? '';
            $ap_materno  = $usuario['ap_materno'] ?? '';
            $fecha_nac   = $usuario['fecha_nac']  ?? '';
            $telefono    = trim($_POST['telefono']  ?? '');
            $direccion   = preg_replace('/\s+/', ' ', trim($_POST['direccion'] ?? ''));
            $ocupacion   = preg_replace('/\s+/', ' ', trim($_POST['ocupacion'] ?? ''));

            $errOcupacion = null;
            $lo = mb_strlen($ocupacion);
            if ($ocupacion === '')
                $errOcupacion = 'Ingresa tu ocupación.';
            elseif ($lo < 3 || $lo > 50 || !preg_match('/^[A-Za-zÁÉÍÓÚÜáéíóúüÑñ .,\-]+$/u', $ocupacion))
                $errOcupacion = 'Ocupación inválida (3 a 50 letras).';

            $errores = array_filter([
                Validador::telefono($telefono),
                Validador::direccion($direccion),
                $errOcupacion,
            ]);

            // La foto se valida por su CONTENIDO real (no por el nombre que traiga)
            $mimes   = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
            $extFoto = null;
            if (!empty($_FILES['foto']['name'])) {
                $info = ($_FILES['foto']['error'] === UPLOAD_ERR_OK) ? @getimagesize($_FILES['foto']['tmp_name']) : false;
                if (!$info || !isset($mimes[$info['mime']]))        $errores[] = 'La foto debe ser JPG o PNG.';
                elseif ($_FILES['foto']['size'] > 2 * 1024 * 1024)  $errores[] = 'La foto no debe superar 2 MB.';
                else                                                $extFoto = $mimes[$info['mime']];
            }

            if (!$errores) {
                $foto_nombre = $usuario['foto'] ?? null;
                if ($extFoto) {
                    $ruta = __DIR__ . '/../assets/img/';
                    if (!is_dir($ruta)) mkdir($ruta, 0755, true);
                    $foto_nombre = 'perfil_' . bin2hex(random_bytes(8)) . '.' . $extFoto;
                    move_uploaded_file($_FILES['foto']['tmp_name'], $ruta . $foto_nombre);
                }
                UsuarioModel::actualizarPaciente(
                    $uid, $nombre, $ap_paterno, $ap_materno,
                    $usuario['ci'], $fecha_nac, $telefono, $direccion
                );
                UsuarioModel::actualizarOcupacionPaciente($uid, $ocupacion);
                if ($foto_nombre !== ($usuario['foto'] ?? null)) {
                    UsuarioModel::actualizarFoto($uid, $foto_nombre);
                }
                $_SESSION['nombre']   = $nombre;
                $_SESSION['apellido'] = trim($ap_paterno . ' ' . $ap_materno);
                $mensaje    = 'Perfil actualizado correctamente.';
                $usuario    = UsuarioModel::findById($uid);
                $fotoPerfil = self::fotoUrl($usuario['foto'] ?? '', $uid);
            } else {
                // se muestran los datos que el paciente escribió, no los viejos
                $usuario = array_merge($usuario, compact('telefono', 'direccion', 'ocupacion'));
            }
        }
        $userData = $usuario;
        require_once __DIR__ . '/../views/paciente/mi-perfil.php';
    }

    public static function notificaciones() {
        self::requireAuth('paciente');
        $uid        = (int)$_SESSION['usuario_id'];
        $usuario    = UsuarioModel::findById($uid);
        $fotoPerfil = self::fotoUrl($usuario['foto'] ?? '', $uid);
        $userData   = $usuario;
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['marcar_leidas'])) {
            UsuarioModel::marcarNotificacionesLeidas($uid);
            header('Location: index.php?controller=paciente&action=notificaciones');
            exit();
        }
        $notifs = UsuarioModel::obtenerNotificaciones($uid);
        require_once __DIR__ . '/../views/paciente/notificaciones.php';
    }

    public static function seguro() {
        self::requireAuth('paciente');
        $uid        = (int)$_SESSION['usuario_id'];
        $usuario    = UsuarioModel::findById($uid);
        $fotoPerfil = self::fotoUrl($usuario['foto'] ?? '', $uid);
        $seguro     = UsuarioModel::obtenerSeguro($uid);
        require_once __DIR__ . '/../views/paciente/seguro.php';
    }

    public static function pagos() {
        self::requireAuth('paciente');
        $uid        = (int)$_SESSION['usuario_id'];
        $usuario    = UsuarioModel::findById($uid);
        $fotoPerfil = self::fotoUrl($usuario['foto'] ?? '', $uid);
        $pagos      = UsuarioModel::obtenerPagos($uid);
        $saldo      = UsuarioModel::obtenerSaldoPendiente($uid);
        require_once __DIR__ . '/../views/paciente/pagos.php';
    }

    public static function ayuda() {
        self::requireAuth('paciente');
        $uid        = (int)$_SESSION['usuario_id'];
        $usuario    = UsuarioModel::findById($uid);
        $fotoPerfil = self::fotoUrl($usuario['foto'] ?? '', $uid);
        require_once __DIR__ . '/../views/paciente/ayuda.php';
    }

    private static function fotoUrl(?string $foto, int $uid): string {
        $archivo = basename((string)$foto);
        if ($archivo !== '' && is_file(__DIR__ . '/../assets/img/' . $archivo)) {
            $base = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
            return $base . '/assets/img/' . rawurlencode($archivo);
        }
        return '../assets/img/logo_cns.png';
    }

    private static function requireAuth(string $rol): void {
        if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== $rol) {
            header('Location: index.php?controller=auth&action=login');
            exit();
        }
    }
}
?>
