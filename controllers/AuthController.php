<?php
declare(strict_types=1);
require_once __DIR__ . '/../models/UsuarioModel.php';
require_once __DIR__ . '/../models/RecuperacionModel.php';
require_once __DIR__ . '/../models/CorreoService.php';

class AuthController {

    private const MAX_INTENTOS = 5;      // intentos fallidos de login
    private const BLOQUEO_SEG  = 60;     // segundos de espera tras superarlos
    private const DOMINIOS_BLOQUEADOS = ['@cns.com', '@cns.org.bo', '@cns.rec.bo'];
    private const REGEX_NOMBRE = '/^[A-Za-zÁÉÍÓÚÜáéíóúüÑñ]+(?: [A-Za-zÁÉÍÓÚÜáéíóúüÑñ]+)*$/u';

    public function index(): void {
        $this->login();
    }

    private function render(string $modo, array $old = [], array $errores = [], string $error = ''): void {
        require __DIR__ . '/../views/auth/auth.php';
    }

    public function login(): void {
        $error = '';
        $old   = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $correo = trim($_POST['correo'] ?? '');
            $clave  = $_POST['clave'] ?? '';
            $old['correo'] = $correo;

            $espera = ($_SESSION['login_bloqueo'] ?? 0) - time();

            if ($espera > 0) {
                $error = "Demasiados intentos fallidos. Intenta de nuevo en {$espera} segundos.";
            } elseif ($correo === '' || $clave === '') {
                $error = 'Todos los campos son obligatorios.';
            } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                $error = 'Correo inválido.';
            } else {
                try {
                    $usuario = UsuarioModel::autenticar($correo, $clave);
                } catch (PDOException $e) {
                    error_log('Login DB error: ' . $e->getMessage());
                    $usuario = null;
                    $error   = 'No se pudo conectar con la base de datos. Intenta nuevamente en unos segundos.';
                }

                if ($error === '') {
                    if (!$usuario) {
                        $_SESSION['login_fallos'] = ($_SESSION['login_fallos'] ?? 0) + 1;
                        if ($_SESSION['login_fallos'] >= self::MAX_INTENTOS) {
                            $_SESSION['login_bloqueo'] = time() + self::BLOQUEO_SEG;
                            $_SESSION['login_fallos']  = 0;
                        }
                        $error = 'Correo o contraseña incorrectos.';
                    } elseif ((int)$usuario['estado'] === 0) {
                        $error = 'Usuario desactivado.';
                    } else {
                        $_SESSION = [];
                        session_regenerate_id(true);
                        $_SESSION['usuario_id'] = $usuario['id'];
                        $_SESSION['nombre']     = $usuario['nombre'];
                        $_SESSION['apellido']   = trim(($usuario['ap_paterno'] ?? '') . ' ' . ($usuario['ap_materno'] ?? '')) ?: ($usuario['apellido'] ?? '');
                        $_SESSION['rol']        = $usuario['rol'];

                        switch ($usuario['rol']) {
                            case 'admin':         header('Location: index.php?controller=admin');  break;
                            case 'medico':        header('Location: index.php?controller=medico'); break;
                            case 'recepcionista': header('Location: index.php?controller=helper'); break;
                            default:              header('Location: index.php?controller=paciente'); break;
                        }
                        exit();
                    }
                }
            }
        }

        $this->render('login', $old, [], $error);
    }

    public function register(): void {
        $old     = [];
        $errores = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $campos = ['nombre', 'ap_paterno', 'ap_materno', 'ci', 'telefono', 'correo', 'fecha_nac', 'direccion', 'ocupacion', 'matricula'];
            foreach ($campos as $c) {
                $old[$c] = trim($_POST[$c] ?? '');
            }
            $old['nombre']   = preg_replace('/\s+/', ' ', $old['nombre']);
            $old['ap_paterno'] = preg_replace('/\s+/', ' ', $old['ap_paterno']);
            $old['ap_materno'] = preg_replace('/\s+/', ' ', $old['ap_materno']);
            $old['direccion'] = preg_replace('/\s+/', ' ', $old['direccion']);
            $old['ci']       = strtoupper($old['ci']);
            $old['terminos'] = !empty($_POST['terminos']) ? '1' : '';

            $clave  = $_POST['clave']  ?? '';
            $clave2 = $_POST['clave2'] ?? '';
            extract($old, EXTR_SKIP);

            foreach (['nombre' => 'Nombre', 'ap_paterno' => 'Apellido paterno'] as $k => $et) {
                $len = mb_strlen($old[$k]);
                if ($old[$k] === '')                                   $errores[$k] = "Ingresa tu " . strtolower($et) . ".";
                elseif ($len < 2 || $len > 40)                         $errores[$k] = "$et: entre 2 y 40 caracteres.";
                elseif (!preg_match(self::REGEX_NOMBRE, $old[$k]))     $errores[$k] = "$et: solo letras y espacios.";
            }

            if ($old['ap_materno'] !== '') {
                $lenM = mb_strlen($old['ap_materno']);
                if ($lenM < 2 || $lenM > 40)                           $errores['ap_materno'] = 'Apellido materno: entre 2 y 40 caracteres.';
                elseif (!preg_match(self::REGEX_NOMBRE, $old['ap_materno'])) $errores['ap_materno'] = 'Apellido materno: solo letras y espacios.';
            }

            if ($ci === '')                                            $errores['ci'] = 'Ingresa tu CI.';
            elseif (!preg_match('/^\d{5,9}(-[0-9A-Z]{1,2})?$/', $ci))  $errores['ci'] = 'CI inválido (5 a 9 dígitos, complemento opcional: 1234567-1A).';

            if ($telefono === '')                                      $errores['telefono'] = 'Ingresa tu celular.';
            elseif (!preg_match('/^[67]\d{7}$/', $telefono))           $errores['telefono'] = 'Celular inválido (8 dígitos, empieza con 6 o 7).';

            if ($fecha_nac === '') {
                $errores['fecha_nac'] = 'Ingresa tu fecha de nacimiento.';
            } else {
                $f = DateTime::createFromFormat('Y-m-d', $fecha_nac);
                if (!$f || $f->format('Y-m-d') !== $fecha_nac)         $errores['fecha_nac'] = 'Fecha de nacimiento inválida.';
                elseif ($f > new DateTime())                           $errores['fecha_nac'] = 'La fecha no puede ser futura.';
                else {
                    $edad = (new DateTime())->diff($f)->y;
                    if ($edad < 18)                                    $errores['fecha_nac'] = 'Debes ser mayor de 18 años.';
                    elseif ($edad > 110)                               $errores['fecha_nac'] = 'Fecha de nacimiento no válida.';
                }
            }

            $lo = mb_strlen($ocupacion);
            if ($ocupacion === '')                                     $errores['ocupacion'] = 'Ingresa tu ocupación.';
            elseif ($lo < 3 || $lo > 50 || !preg_match('/^[A-Za-zÁÉÍÓÚÜáéíóúüÑñ .,\-]+$/u', $ocupacion))
                                                                       $errores['ocupacion'] = 'Ocupación inválida (3 a 50 letras).';
            if ($errDir = Validador::direccion($direccion))            $errores['direccion'] = $errDir;
            if ($matricula === '')                                     $errores['matricula'] = 'Ingresa tu número de matrícula.';
            elseif (!preg_match('/^[A-Za-z0-9\-]{3,20}$/', $matricula)) $errores['matricula'] = 'Matrícula inválida (3 a 20 letras, números o guiones).';

            if ($correo === '')                                        $errores['correo'] = 'Ingresa tu correo.';
            elseif (mb_strlen($correo) > 120 || !filter_var($correo, FILTER_VALIDATE_EMAIL))
                                                                       $errores['correo'] = 'Correo electrónico inválido.';
            else {
                foreach (self::DOMINIOS_BLOQUEADOS as $dom) {
                    if (str_ends_with(strtolower($correo), $dom)) {
                        $errores['correo'] = 'No puedes usar un correo institucional.';
                        break;
                    }
                }
            }

            if (strlen($clave) < 8 || strlen($clave) > 72)             $errores['clave'] = 'La contraseña debe tener entre 8 y 72 caracteres.';
            elseif (!preg_match('/[A-Za-z]/', $clave) || !preg_match('/\d/', $clave))
                                                                       $errores['clave'] = 'La contraseña debe incluir al menos una letra y un número.';
            if ($clave2 === '' || $clave !== $clave2)                  $errores['clave2'] = 'Las contraseñas no coinciden.';

            if ($old['terminos'] !== '1')                              $errores['terminos'] = 'Debes aceptar los términos y condiciones.';

            $extFoto = null;
            if (!empty($_FILES['foto']['name'])) {
                if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
                    $errores['foto'] = 'No se pudo subir la foto. Intenta con otra imagen.';
                } elseif ($_FILES['foto']['size'] > 2 * 1024 * 1024) {
                    $errores['foto'] = 'La foto no debe superar 2 MB.';
                } else {
                    $info = @getimagesize($_FILES['foto']['tmp_name']);
                    $mimes = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
                    if (!$info || !isset($mimes[$info['mime']])) $errores['foto'] = 'La foto debe ser JPG o PNG.';
                    else $extFoto = $mimes[$info['mime']];
                }
            }

            if (!$errores) {
                try {
                    $dup = UsuarioModel::camposDuplicados($ci, $correo, $telefono);
                } catch (PDOException $e) {
                    error_log('Registro DB error: ' . $e->getMessage());
                    $this->render('register', $old, [], 'No se pudo conectar con la base de datos. Intenta nuevamente.');
                    return;
                }
                if (in_array('ci', $dup, true))       $errores['ci']       = 'Este CI ya está registrado.';
                if (in_array('correo', $dup, true))   $errores['correo']   = 'Este correo ya está registrado.';
                if (in_array('telefono', $dup, true)) $errores['telefono'] = 'Este celular ya está registrado.';
            }

            if ($errores) {
                $this->render('register', $old, $errores, 'Revisa los campos marcados en rojo.');
                return;
            }

            $foto_nombre = null;
            if ($extFoto) {
                $ruta = __DIR__ . '/../assets/img/';
                if (!is_dir($ruta)) mkdir($ruta, 0755, true);
                $foto_nombre = 'perfil_' . bin2hex(random_bytes(8)) . '.' . $extFoto;
                move_uploaded_file($_FILES['foto']['tmp_name'], $ruta . $foto_nombre);
            }

            try {
                UsuarioModel::registrar(
                    $nombre, $ap_paterno, ($ap_materno !== '' ? $ap_materno : null), $ci, $telefono, $correo,
                    $clave, $fecha_nac, $direccion, $matricula,
                    $ocupacion, $foto_nombre
                );
            } catch (Throwable $e) {
                error_log('Registro error: ' . $e->getMessage());
                $this->render('register', $old, [], 'No se pudo completar el registro. Intenta nuevamente.');
                return;
            }

            header('Location: index.php?controller=auth&action=login&registro=ok');
            exit();
        }

        $this->render('register', $old, $errores);
    }

    // ================================================================
    //  RECUPERACIÓN DE CUENTA (3 pasos: correo -> código -> nueva clave)
    // ================================================================

    private function csrfToken(): string {
        if (empty($_SESSION['rec_csrf'])) {
            $_SESSION['rec_csrf'] = bin2hex(random_bytes(16));
        }
        return $_SESSION['rec_csrf'];
    }

    private function csrfValido(): bool {
        $token = $_POST['csrf'] ?? '';
        return is_string($token) && !empty($_SESSION['rec_csrf']) && hash_equals($_SESSION['rec_csrf'], $token);
    }

    private function renderRecuperar(int $paso, array $datos = []): void {
        $csrf       = $this->csrfToken();
        $error      = $datos['error']   ?? '';
        $info       = $datos['info']    ?? '';
        $errores    = $datos['errores'] ?? [];
        $old        = $datos['old']     ?? [];
        $correoMask = RecuperacionModel::enmascararCorreo((string)($_SESSION['rec_correo'] ?? ''));
        $espera     = max(0, (int)($_SESSION['rec_envio'] ?? 0) + RecuperacionModel::REENVIO_SEG - time());
        $minutos    = intdiv(RecuperacionModel::VIGENCIA_SEG, 60);
        require __DIR__ . '/../views/auth/recuperar.php';
    }

    private function irA(string $accion): void {
        header('Location: index.php?controller=auth&action=' . $accion);
        exit();
    }

    /**
     * Genera y envía el código al correo. Devuelve un mensaje de error ('' si todo salió bien).
     * Si el correo no existe o la cuenta está desactivada NO se envía nada, pero la respuesta es la
     * misma: así nadie puede averiguar qué correos están registrados.
     */
    private function emitirCodigo(string $correo): string {
        $_SESSION['rec_uid']    = null;
        $_SESSION['rec_fallos'] = 0;

        try {
            $usuario = UsuarioModel::buscarParaRecuperar($correo);
            if ($usuario && (int)$usuario['estado'] === 1) {
                $uid = (int)$usuario['id'];
                $_SESSION['rec_uid'] = $uid;

                $codigo = RecuperacionModel::emitir($uid, time());
                if ($codigo !== null) {
                    $enviado = CorreoService::enviarCodigoRecuperacion(
                        (string)$usuario['correo'],
                        (string)$usuario['nombre'],
                        $codigo,
                        intdiv(RecuperacionModel::VIGENCIA_SEG, 60)
                    );
                    if (!$enviado) {
                        RecuperacionModel::anular($uid);
                        return 'No pudimos enviar el correo en este momento. Intenta de nuevo en unos minutos.';
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('Recuperación error: ' . $e->getMessage());
            return 'No se pudo procesar la solicitud. Intenta nuevamente en unos segundos.';
        }

        $_SESSION['rec_envio'] = time();
        return '';
    }

    /** Paso 1: el usuario escribe su correo y se le envía un código. */
    public function recuperar(): void {
        $error = '';
        $old   = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $correo = trim((string)($_POST['correo'] ?? ''));
            $old['correo'] = $correo;

            if (!$this->csrfValido()) {
                $error = 'La sesión expiró. Intenta de nuevo.';
            } elseif ($correo === '') {
                $error = 'Ingresa tu correo.';
            } elseif (mb_strlen($correo) > 120 || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                $error = 'Correo electrónico inválido.';
            } else {
                $error = $this->emitirCodigo($correo);
                if ($error === '') {
                    $_SESSION['rec_correo'] = $correo;
                    unset($_SESSION['rec_ok_uid'], $_SESSION['rec_ok_exp']);
                    $this->irA('codigo');
                }
            }
        }

        $this->renderRecuperar(1, ['error' => $error, 'old' => $old]);
    }

    /** Paso 2: el usuario escribe el código que le llegó al correo (o pide uno nuevo). */
    public function codigo(): void {
        if (empty($_SESSION['rec_correo'])) {
            $this->irA('recuperar');
        }

        $error = '';
        $info  = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->csrfValido()) {
                $error = 'La sesión expiró. Intenta de nuevo.';
            } elseif (($_POST['accion'] ?? '') === 'reenviar') {
                $espera = (int)($_SESSION['rec_envio'] ?? 0) + RecuperacionModel::REENVIO_SEG - time();
                if ($espera > 0) {
                    $error = "Espera {$espera} segundos para pedir otro código.";
                } else {
                    $error = $this->emitirCodigo((string)$_SESSION['rec_correo']);
                    if ($error === '') {
                        $info = 'Te enviamos un nuevo código. Revisa también la carpeta de spam.';
                    }
                }
            } else {
                $codigo = (string)preg_replace('/\D+/', '', (string)($_POST['codigo'] ?? ''));
                $fallos = (int)($_SESSION['rec_fallos'] ?? 0);
                $edad   = time() - (int)($_SESSION['rec_envio'] ?? 0);

                if (!preg_match('/^\d{6}$/', $codigo)) {
                    $error = 'Ingresa los 6 dígitos del código.';
                } elseif ($fallos >= RecuperacionModel::MAX_INTENTOS) {
                    $error = 'Superaste los intentos permitidos. Solicita un código nuevo.';
                } elseif ($edad > RecuperacionModel::VIGENCIA_SEG) {
                    $error = 'El código venció. Solicita uno nuevo.';
                } else {
                    $uid = (int)($_SESSION['rec_uid'] ?? 0);
                    $res = ['estado' => 'invalido', 'restantes' => 0];

                    if ($uid > 0) {
                        try {
                            $res = RecuperacionModel::verificar($uid, $codigo, time());
                        } catch (Throwable $e) {
                            error_log('Recuperación verificar error: ' . $e->getMessage());
                            $res = null;
                            $error = 'No se pudo verificar el código. Intenta nuevamente.';
                        }
                    }

                    if ($res !== null) {
                        if ($res['estado'] === 'ok') {
                            session_regenerate_id(true);
                            $_SESSION['rec_ok_uid'] = $uid;
                            $_SESSION['rec_ok_exp'] = time() + RecuperacionModel::VENTANA_CLAVE_SEG;
                            $this->irA('nuevaClave');
                        }

                        if ($res['estado'] === 'vencido') {
                            $error = 'El código venció. Solicita uno nuevo.';
                        } elseif ($res['estado'] === 'bloqueado') {
                            $_SESSION['rec_fallos'] = RecuperacionModel::MAX_INTENTOS;
                            $error = 'Superaste los intentos permitidos. Solicita un código nuevo.';
                        } else {
                            $_SESSION['rec_fallos'] = $fallos + 1;
                            $restantes = RecuperacionModel::MAX_INTENTOS - $_SESSION['rec_fallos'];
                            $error = $restantes > 0
                                ? "Código incorrecto. Te quedan {$restantes} " . ($restantes === 1 ? 'intento.' : 'intentos.')
                                : 'Superaste los intentos permitidos. Solicita un código nuevo.';
                        }
                    }
                }
            }
        }

        $this->renderRecuperar(2, ['error' => $error, 'info' => $info]);
    }

    /** Paso 3: con el código ya validado, el usuario elige su nueva contraseña. */
    public function nuevaClave(): void {
        $uid = (int)($_SESSION['rec_ok_uid'] ?? 0);
        if ($uid <= 0 || (int)($_SESSION['rec_ok_exp'] ?? 0) < time()) {
            unset($_SESSION['rec_ok_uid'], $_SESSION['rec_ok_exp']);
            $this->irA('recuperar');
        }

        $error   = '';
        $errores = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->csrfValido()) {
                $error = 'La sesión expiró. Intenta de nuevo.';
            } else {
                $clave  = (string)($_POST['clave']  ?? '');
                $clave2 = (string)($_POST['clave2'] ?? '');
                $errores = UsuarioModel::validarClaveNueva($clave, $clave2);

                if ($errores) {
                    $error = 'Revisa los campos marcados en rojo.';
                } else {
                    try {
                        $ok = UsuarioModel::actualizarClave($uid, $clave);
                    } catch (Throwable $e) {
                        error_log('Recuperación cambio de clave error: ' . $e->getMessage());
                        $ok = false;
                    }

                    if ($ok) {
                        try {
                            RecuperacionModel::anular($uid);
                        } catch (Throwable $e) {
                            error_log('Recuperación anular error: ' . $e->getMessage());
                        }
                        foreach (['rec_correo', 'rec_uid', 'rec_envio', 'rec_fallos', 'rec_ok_uid', 'rec_ok_exp', 'rec_csrf'] as $k) {
                            unset($_SESSION[$k]);
                        }
                        session_regenerate_id(true);
                        header('Location: index.php?controller=auth&action=login&clave=ok');
                        exit();
                    }
                    $error = 'No se pudo actualizar la contraseña. Intenta nuevamente.';
                }
            }
        }

        $this->renderRecuperar(3, ['error' => $error, 'errores' => $errores]);
    }

    public function logout(): void {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']);
        }
        session_destroy();
        header('Location: index.php');
        exit();
    }
}
?>
