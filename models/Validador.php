<?php
declare(strict_types=1);

class Validador {

    public static function nombre(string $v, string $campo): ?string {
        $v = preg_replace('/\s+/', ' ', trim($v)); $n = mb_strlen($v);
        if ($v === '')        return "Ingresa $campo.";
        if ($n < 2 || $n > 40) return "$campo: entre 2 y 40 caracteres.";
        if (!preg_match('/^\p{L}+(?: \p{L}+)*$/u', $v)) return "$campo: solo letras y espacios.";
        return null;
    }
    /** Apellido que puede ir vacío (ej. apellido materno): si viene, se valida igual que un nombre. */
    public static function apellidoOpcional(?string $v, string $campo): ?string {
        $v = preg_replace('/\s+/', ' ', trim((string)$v));
        return $v === '' ? null : self::nombre($v, $campo);
    }
    public static function ci(string $v): ?string {
        return preg_match('/^\d{5,9}(-[0-9A-Z]{1,2})?$/', strtoupper($v)) ? null
             : 'CI inválido (5 a 9 dígitos, complemento opcional: 1234567-1A).';
    }
    public static function telefono(string $v): ?string {
        return preg_match('/^[67]\d{7}$/', $v) ? null : 'Celular inválido (8 dígitos, empieza con 6 o 7).';
    }
    public static function fechaNacimiento(string $f): ?string {
        $dt = DateTime::createFromFormat('Y-m-d', $f);
        if (!$dt || $dt->format('Y-m-d') !== $f) return 'Fecha de nacimiento inválida.';
        if ($dt > new DateTime())                 return 'La fecha no puede ser futura.';
        $edad = (new DateTime())->diff($dt)->y;
        if ($edad < 18 || $edad > 110)            return 'La edad debe estar entre 18 y 110 años.';
        return null;
    }

    /** Dirección: 10 a 150 caracteres, al menos 3 letras y 2 palabras, sin símbolos raros. */
    public static function direccion(string $d): ?string {
        $d = preg_replace('/\s+/', ' ', trim($d)); $n = mb_strlen($d);
        if ($d === '')           return 'Ingresa tu dirección.';
        if ($n < 10 || $n > 150) return 'La dirección debe tener entre 10 y 150 caracteres.';
        if (!preg_match('/^[\p{L}\p{N} .,#\-\/°ºª()]+$/u', $d))
                                 return 'La dirección solo puede tener letras, números, espacios y . , # - / ( ) º';
        if (preg_match_all('/\p{L}/u', $d) < 3) return 'Incluye el nombre de la calle o zona.';
        if (count(explode(' ', $d)) < 2)        return 'Escribe al menos dos palabras (ej: Calle Murillo 123).';
        if (preg_match('/(.)\1{4,}/u', $d))     return 'La dirección tiene caracteres repetidos sin sentido.';
        return null;
    }

    /** Texto libre clínico (diagnóstico, observación, motivo...). */
    public static function textoClinico(string $t, string $campo, int $min, int $max, bool $obligatorio = false): ?string {
        $t = trim($t);
        if ($t === '') return $obligatorio ? "$campo es obligatorio." : null;
        $n = mb_strlen($t);
        if ($n < $min || $n > $max) return "$campo: entre $min y $max caracteres.";
        if (!preg_match('/^[\p{L}\p{N} .,;:()\/%+\-°ºª\'"¿?¡!\r\n]+$/u', $t))
            return $campo . ': tiene caracteres no permitidos (por ejemplo < > { } [ ] $ | @).';
        if (preg_match_all('/\p{L}/u', $t) < 3) return "$campo: escribe texto, no solo números o símbolos.";
        if (preg_match('/(.)\1{4,}/u', $t))     return "$campo: tiene caracteres repetidos sin sentido.";
        if (preg_match('/(?:(?![aeiouyáéíóúüàèìòùâêîôûäëïöÿ])\p{L}){5,}/iu', $t))
                                                return "$campo: hay palabras sin sentido (muchas consonantes seguidas).";
        if (preg_match('~https?:|www\.~i', $t)) return "$campo: no se permiten enlaces.";
        return null;
    }

    /** Listas separadas por coma/salto de línea (medicamentos, alergias, enfermedades). */
    public static function listaClinica(string $t, string $campo, int $maxItem): ?string {
        $t = trim($t);
        if ($t === '') return null;
        if (mb_strlen($t) > 600) return "$campo: máximo 600 caracteres.";
        foreach (preg_split('/[\r\n,;]+/', $t) as $item) {
            if (trim($item) === '') continue;
            if ($e = self::textoClinico($item, $campo, 3, $maxItem)) return $e;
        }
        return null;
    }
    public static function receta(string $r): ?string {
        $r = trim($r);
        if ($r === '') return null;
        if ($e = self::textoClinico($r, 'Receta', 5, 1000)) return $e;
        if (!preg_match('/\d/', $r))
        return 'Receta: indica la dosis o frecuencia (ej: 500 mg cada 8 horas).';
    if (count(preg_split('/\r\n|\r|\n/', $r)) > 15)
        return 'Receta: máximo 15 líneas.';

    return null;
}


    public static function presion(string $p): ?string {
        if ($p === '') return null;
        if (!preg_match('/^(\d{2,3})\/(\d{2,3})( ?mmHg)?$/', $p, $m))
            return 'Presión arterial: usa el formato 120/80.';
        $s = (int)$m[1]; $d = (int)$m[2];
        if ($s <= $d || $s < 50 || $s > 260 || $d < 30 || $d > 160)
            return 'Presión arterial: valores inconsistentes (la sistólica debe ser mayor que la diastólica).';
        return null;
    }

    /**
     * Clasifica la presión arterial (orientativo, guías AHA/ESC).
     * Devuelve ['nivel' => baja|normal|elevada|alta, 'etiqueta' => ..., 'clase' => clase Bootstrap] o null.
     */
    public static function clasificarPresion(?string $p): ?array {
        if (!$p || !preg_match('/^\s*(\d{2,3})\s*\/\s*(\d{2,3})/', $p, $m)) return null;
        $s = (int)$m[1]; $d = (int)$m[2];
        if ($s <= $d || $s < 50 || $s > 260 || $d < 30 || $d > 160) return null;
        if ($s >= 180 || $d >= 120) return ['nivel' => 'alta',    'etiqueta' => 'Alta (crisis)',   'clase' => 'danger'];
        if ($s >= 140 || $d >= 90)  return ['nivel' => 'alta',    'etiqueta' => 'Alta (etapa 2)',  'clase' => 'danger'];
        if ($s >= 130 || $d >= 80)  return ['nivel' => 'alta',    'etiqueta' => 'Alta (etapa 1)',  'clase' => 'warning'];
        if ($s >= 120)              return ['nivel' => 'elevada', 'etiqueta' => 'Elevada',         'clase' => 'warning'];
        if ($s < 90 || $d < 60)     return ['nivel' => 'baja',    'etiqueta' => 'Baja',            'clase' => 'info'];
        return ['nivel' => 'normal', 'etiqueta' => 'Normal', 'clase' => 'success'];
    }
    public static function numeroEntre(string $v, string $campo, float $min, float $max): ?string {
        if ($v === '') return null;
        return (!is_numeric($v) || (float)$v < $min || (float)$v > $max)
            ? "$campo: debe estar entre $min y $max." : null;
    }


    public static function matricula(string $m, bool $obligatoria = true): ?string {
        if ($m === '') return $obligatoria ? 'Ingresa el número de matrícula.' : null;
        return preg_match('/^[A-Za-z0-9\-]{3,20}$/', $m) ? null
             : 'Matrícula inválida (3 a 20 letras, números o guiones).';
    }
    public static function tipoSangre(string $t): ?string {
        return ($t === '' || in_array($t, ['A+','A-','B+','B-','AB+','AB-','O+','O-'], true)) ? null
             : 'Tipo de sangre inválido.';
    }
}