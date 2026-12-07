<?php
declare(strict_types=1);

session_start();
date_default_timezone_set('America/La_Paz');

define('ROOT', dirname(__DIR__));

require ROOT . '/config/conexion.php';

spl_autoload_register(function ($class) {
    $paths = [ROOT . '/models/', ROOT . '/controllers/'];

    foreach ($paths as $path) {
        $file = $path . $class . '.php';

        if (file_exists($file)) {
            require $file;
            return;
        }
    }
});

// Si un administrador desactiva una cuenta, su sesión abierta deja de funcionar en la siguiente petición.
if (isset($_SESSION['usuario_id'])) {
    try {
        $stEstado = conexion::conectar()->prepare('SELECT estado FROM usuario WHERE id = :id');
        $stEstado->execute([':id' => (int)$_SESSION['usuario_id']]);
        $estadoActual = $stEstado->fetchColumn();
        if ($estadoActual === false || (int)$estadoActual === 0) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
    } catch (Throwable $e) {
        error_log('[SmartCare] No se pudo verificar el estado de la sesión: ' . $e->getMessage());
    }
}

$controller = $_GET['controller'] ?? 'auth';
$action     = $_GET['action']     ?? 'index';

if (!is_string($controller) || !is_string($action)) {
    http_response_code(400);
    die("Solicitud inválida.");
}

$controllerMap = [
    'auth'      => 'AuthController',
    'paciente'  => 'PacienteController',
    'medico'    => 'MedicoController',
    'admin'     => 'AdminController',
    'helper'    => 'HelperController',
    'chatbot'   => 'ChatbotController',
];

$controllerClass = $controllerMap[$controller] ?? 'AuthController';

if (!class_exists($controllerClass)) {
    http_response_code(404);
    die("Controlador no encontrado.");
}

if (!preg_match('/^[a-zA-Z][a-zA-Z0-9]*$/', $action) || !method_exists($controllerClass, $action)) {
    http_response_code(404);
    die("Acción no encontrada.");
}

$metodo = new ReflectionMethod($controllerClass, $action);

if (!$metodo->isPublic() || $metodo->isConstructor() || $metodo->isAbstract()) {
    http_response_code(404);
    die("Acción no encontrada.");
}

if ($metodo->isStatic()) {
    $controllerClass::$action();
} else {
    $ctrl = new $controllerClass();
    $ctrl->$action();
}