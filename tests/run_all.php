<?php
require_once __DIR__ . '/Prueba.php';

require __DIR__ . '/test_registro_paciente.php';
require __DIR__ . '/test_login.php';
require __DIR__ . '/test_filtros_y_horarios.php';

exit(Prueba::resumen());
