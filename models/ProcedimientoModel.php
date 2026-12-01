<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/conexion.php';

/**
 * Acceso a los procedimientos almacenados de reporte y al catálogo de la base de datos
 * (procedimientos y triggers que existen en el gestor).
 */
class ProcedimientoModel {

    public const ESTADOS_CITA = ['pendiente', 'confirmada', 'completada', 'cancelada'];

    /** Descripción y dónde lo usa el sistema (para mostrar en el módulo del administrador). */
    private const CATALOGO = [
        'sp_registrar_auditoria'        => ['Guarda un evento en la bitácora (quién, desde qué IP, antes y después).', 'Triggers de auditoría'],
        'sp_ajustar_resumen_medico'     => ['Suma o resta una cita al contador del médico según su estado.', 'Triggers de optimización'],
        'sp_reconstruir_resumen_medico' => ['Recalcula todo el resumen de citas por médico desde cero.', 'Módulo Optimización (botón Recalcular)'],
        'sp_agendar_cita'               => ['Valida, libera horarios cancelados e inserta la cita en una transacción.', 'Paciente y Recepción: agendar cita'],
        'sp_cancelar_cita'              => ['Cancela una cita pendiente/confirmada dentro de la ventana permitida.', 'Paciente: Mis citas > Cancelar'],
        'sp_cambiar_estado_cita'        => ['Cambia el estado de una cita (pendiente, confirmada, completada, cancelada).', 'Recepción: cambiar estado de cita'],
        'sp_registrar_usuario'          => ['Crea el usuario y su perfil por rol en una sola transacción.', 'Registro de pacientes y alta de usuarios (Admin / Recepción)'],
        'sp_cambiar_estado_usuario'     => ['Activa o desactiva una cuenta.', 'Admin: Usuarios > Estado'],
        'sp_reporte_citas'              => ['Reporte de citas con filtros opcionales de fechas, médico y estado.', 'Admin: Procedimientos > Reporte de citas'],
        'sp_resumen_sistema'            => ['Indicadores generales del sistema en una sola fila.', 'Admin: Procedimientos > Resumen'],
        'sp_listar_auditoria'           => ['Consulta la bitácora con filtros opcionales.', 'Admin: módulo Auditoría'],
    ];

    /** Reporte de citas con sp_reporte_citas. Filtros nulos = sin filtro. */
    public static function reporteCitas(?string $desde, ?string $hasta, ?int $medicoId, ?string $estado): array {
        $conexion = conexion::conectar();
        $stmt = $conexion->prepare("CALL sp_reporte_citas(:desde, :hasta, :medico, :estado)");
        $stmt->bindValue(':desde',  $desde);
        $stmt->bindValue(':hasta',  $hasta);
        $stmt->bindValue(':medico', $medicoId, $medicoId ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':estado', $estado);
        $stmt->execute();
        $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        return $filas;
    }

    /** Indicadores generales con sp_resumen_sistema. */
    public static function resumenSistema(): array {
        $conexion = conexion::conectar();
        $stmt = $conexion->query("CALL sp_resumen_sistema()");
        $fila = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $stmt->closeCursor();
        return $fila;
    }

    /** Procedimientos que existen realmente en el gestor (information_schema). */
    public static function procedimientos(): array {
        $conexion = conexion::conectar();
        $stmt = $conexion->query(
            "SELECT ROUTINE_NAME AS nombre, CREATED AS creado
             FROM information_schema.ROUTINES
             WHERE ROUTINE_SCHEMA = DATABASE() AND ROUTINE_TYPE = 'PROCEDURE'
             ORDER BY ROUTINE_NAME"
        );
        $lista = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $info = self::CATALOGO[$r['nombre']] ?? ['—', '—'];
            $lista[] = $r + ['descripcion' => $info[0], 'usado_en' => $info[1]];
        }
        return $lista;
    }

    /** Triggers que existen realmente en el gestor, clasificados por tipo. */
    public static function triggers(): array {
        $conexion = conexion::conectar();
        $stmt = $conexion->query(
            "SELECT TRIGGER_NAME AS nombre, EVENT_OBJECT_TABLE AS tabla,
                    ACTION_TIMING AS momento, EVENT_MANIPULATION AS evento
             FROM information_schema.TRIGGERS
             WHERE TRIGGER_SCHEMA = DATABASE()
             ORDER BY EVENT_OBJECT_TABLE, TRIGGER_NAME"
        );
        $lista = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $t) {
            if (strpos($t['nombre'], '_aud_') !== false)      $t['tipo'] = 'Auditoría';
            elseif (strpos($t['nombre'], '_opt_') !== false)  $t['tipo'] = 'Optimización';
            else                                              $t['tipo'] = 'Otro';
            $lista[] = $t;
        }
        return $lista;
    }
}
