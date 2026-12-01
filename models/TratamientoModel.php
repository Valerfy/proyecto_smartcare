<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/Validador.php';

class TratamientoModel {

    private static function fecha(?string $v): ?string {
        $v = trim((string)$v);
        if ($v === '') return null;
        $d = DateTime::createFromFormat('Y-m-d', $v);
        return ($d && $d->format('Y-m-d') === $v) ? $v : null;
    }

    /** Valida los datos del formulario. Devuelve el primer error o null. */
    public static function validar(string $desc, string $fin, string $prox): ?string {
        if ($e = Validador::textoClinico($desc, 'Descripción del tratamiento', 5, 300, true)) return $e;
        $hoy = date('Y-m-d');
        foreach ([['Fecha fin prevista', $fin], ['Próximo control', $prox]] as [$n, $v]) {
            if (trim($v) === '') continue;
            $f = self::fecha($v);
            if (!$f)       return "$n: fecha inválida.";
            if ($f < $hoy) return "$n: no puede ser una fecha pasada.";
        }
        return null;
    }

    public static function crear(int $pacId, int $medId, int $citaId, string $desc, string $fin, string $prox): bool {
        $cn = conexion::conectar();
        $st = $cn->prepare("SELECT COUNT(*) FROM tratamiento WHERE cita_id = :c");   // evita duplicar al re-guardar
        $st->execute([':c' => $citaId]);
        if ((int)$st->fetchColumn() > 0) return true;

        return $cn->prepare(
            "INSERT INTO tratamiento (paciente_id, medico_id, cita_id, descripcion, fecha_inicio, fecha_fin_prevista, proximo_control)
             VALUES (:p, :m, :c, :d, CURDATE(), :fin, :prox)"
        )->execute([':p'=>$pacId, ':m'=>$medId, ':c'=>$citaId, ':d'=>trim($desc),
                    ':fin'=>self::fecha($fin), ':prox'=>self::fecha($prox)]);
    }

    /** Tratamientos del paciente con este médico, con sus seguimientos. */
    public static function delPaciente(int $pacId, int $medId): array {
        $cn = conexion::conectar();
        $st = $cn->prepare("SELECT * FROM tratamiento WHERE paciente_id=:p AND medico_id=:m
                            ORDER BY estado='activo' DESC, fecha_inicio DESC");
        $st->execute([':p'=>$pacId, ':m'=>$medId]);
        $lista = $st->fetchAll(PDO::FETCH_ASSOC);
        $sg = $cn->prepare("SELECT evolucion, nota, creado_en FROM seguimiento_tratamiento
                            WHERE tratamiento_id=:t ORDER BY creado_en DESC");
        foreach ($lista as &$t) { $sg->execute([':t'=>$t['id']]); $t['seguimientos'] = $sg->fetchAll(PDO::FETCH_ASSOC); }
        return $lista;
    }

    public static function agregarSeguimiento(int $tratId, int $medId, string $evolucion, string $nota, string $proximo): ?string {
        if (!in_array($evolucion, ['mejora','estable','empeora'], true)) return 'Elige la evolución.';
        if ($e = Validador::textoClinico($nota, 'Nota de seguimiento', 5, 1000, true)) return $e;
        if ($e = self::validar('Seguimiento', '', $proximo)) return $e;

        $cn = conexion::conectar();
        $st = $cn->prepare("SELECT id FROM tratamiento WHERE id=:t AND medico_id=:m AND estado='activo'");
        $st->execute([':t'=>$tratId, ':m'=>$medId]);
        if (!$st->fetchColumn()) return 'Tratamiento no encontrado o ya cerrado.';

        $cn->prepare("INSERT INTO seguimiento_tratamiento (tratamiento_id, medico_id, evolucion, nota)
                      VALUES (:t,:m,:e,:n)")->execute([':t'=>$tratId, ':m'=>$medId, ':e'=>$evolucion, ':n'=>trim($nota)]);
        $cn->prepare("UPDATE tratamiento SET proximo_control=:p WHERE id=:t")
           ->execute([':p'=>self::fecha($proximo), ':t'=>$tratId]);
        return null;
    }

    public static function cerrar(int $tratId, int $medId, string $estado, string $motivo): ?string {
        if (!in_array($estado, ['completado','suspendido'], true)) return 'Estado inválido.';
        if ($e = Validador::textoClinico($motivo, 'Motivo de cierre', 5, 255, true)) return $e;
        $st = conexion::conectar()->prepare(
            "UPDATE tratamiento SET estado=:e, motivo_cierre=:mo, proximo_control=NULL
             WHERE id=:t AND medico_id=:m AND estado='activo'");
        $st->execute([':e'=>$estado, ':mo'=>trim($motivo), ':t'=>$tratId, ':m'=>$medId]);
        return $st->rowCount() ? null : 'Tratamiento no encontrado o ya cerrado.';
    }
}