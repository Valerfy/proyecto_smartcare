<?php

if (!function_exists('rep_pct')) {
    function rep_pct($parte, $total): string {
        if ((float)$total <= 0) return '0 %';
        $v = round(((float)$parte / (float)$total) * 100, 1);
        $txt = rtrim(rtrim(number_format($v, 1, ',', ''), '0'), ',');
        return $txt . ' %';
    }
}

if (!function_exists('rep_delta')) {
    function rep_delta($actual, $anterior, $subeEsBueno = null): string {
        if ($anterior === null) return '';
        $actual   = (int)$actual;
        $anterior = (int)$anterior;

        if ($actual === $anterior) {
            $txt   = '= igual que antes (' . $anterior . ')';
            $color = '#64748b';
        } else {
            $sube    = $actual > $anterior;
            $flecha  = $sube ? '▲' : '▼';
            if ($anterior === 0) {
                $txt = $flecha . ' nuevo (antes 0)';
            } else {
                $v   = round(abs($actual - $anterior) / $anterior * 100, 1);
                $num = rtrim(rtrim(number_format($v, 1, ',', ''), '0'), ',');
                $txt = $flecha . ' ' . ($sube ? '+' : '-') . $num . ' % (antes ' . $anterior . ')';
            }
            if ($subeEsBueno === null) {
                $color = '#64748b';
            } else {
                $color = ($sube === (bool)$subeEsBueno) ? '#16a34a' : '#dc2626';
            }
        }
        return '<span style="color:' . $color . ';font-weight:600;font-size:11px;white-space:nowrap;">'
             . htmlspecialchars($txt) . '</span>';
    }
}

if (!function_exists('rep_periodo_anterior')) {
    function rep_periodo_anterior(string $desde, string $hasta): ?array {
        if ($desde === '' || $hasta === '') return null;
        try {
            $d = new DateTime($desde);
            $h = new DateTime($hasta);
        } catch (Exception $e) {
            return null;
        }
        if ($h < $d) return null;
        $dias  = (int)$d->diff($h)->days + 1;
        $prevH = (clone $d)->modify('-1 day');
        $prevD = (clone $prevH)->modify('-' . ($dias - 1) . ' days');
        return [$prevD->format('Y-m-d'), $prevH->format('Y-m-d')];
    }
}

if (!function_exists('rep_fecha')) {
    function rep_fecha(?string $f): string {
        return $f ? date('d/m/Y', strtotime($f)) : '';
    }
}

if (!function_exists('rep_estado')) {
    function rep_estado(?array $estadisticas, string $estado): int {
        foreach (($estadisticas['citas_por_estado'] ?? []) as $e) {
            if ($e['estado'] === $estado) return (int)$e['total'];
        }
        return 0;
    }
}

if (!function_exists('rep_total_citas')) {
    function rep_total_citas(?array $estadisticas): int {
        $t = 0;
        foreach (($estadisticas['citas_por_estado'] ?? []) as $e) $t += (int)$e['total'];
        return $t;
    }
}

if (!function_exists('rep_edad_rangos')) {
    function rep_edad_rangos(array $historiales): array {
        $rangos = [
            'Menores de 18' => 0,
            '18 a 29 años'  => 0,
            '30 a 44 años'  => 0,
            '45 a 59 años'  => 0,
            '60 o más'      => 0,
            'Sin dato'      => 0,
        ];
        $vistos = [];
        $hoy    = new DateTime('today');
        foreach ($historiales as $i => $h) {
            $clave = $h['ci'] ?? ('fila' . $i);
            if (isset($vistos[$clave])) continue;
            $vistos[$clave] = true;

            $fn = $h['fecha_nac'] ?? '';
            if (empty($fn) || $fn === '0000-00-00') { $rangos['Sin dato']++; continue; }
            try {
                $edad = (new DateTime($fn))->diff($hoy)->y;
            } catch (Exception $e) { $rangos['Sin dato']++; continue; }

            if     ($edad < 18) $rangos['Menores de 18']++;
            elseif ($edad < 30) $rangos['18 a 29 años']++;
            elseif ($edad < 45) $rangos['30 a 44 años']++;
            elseif ($edad < 60) $rangos['45 a 59 años']++;
            else                $rangos['60 o más']++;
        }
        return array_filter($rangos, fn($n) => $n > 0);
    }
}

if (!function_exists('rep_sangre_pacientes')) {
    function rep_sangre_pacientes(array $historiales): array {
        $porPaciente = [];
        foreach ($historiales as $i => $h) {
            $clave = $h['ci'] ?? ('fila' . $i);
            $porPaciente[$clave] = !empty($h['tipo_sangre']) ? $h['tipo_sangre'] : 'Sin dato';
        }
        $conteo = array_count_values($porPaciente);
        arsort($conteo);
        return $conteo;
    }
}

if (!function_exists('rep_edad')) {
    function rep_edad(?string $nacimiento): ?int {
        if (empty($nacimiento) || $nacimiento === '0000-00-00') return null;
        try {
            return (new DateTime($nacimiento))->diff(new DateTime('today'))->y;
        } catch (Exception $e) {
            return null;
        }
    }
}

if (!function_exists('rep_color_sangre')) {
    function rep_color_sangre(string $tipo): string {
        $mapa = [
            'A+' => '#dc3545', 'A-' => '#fd7e14', 'B+' => '#ffc107', 'B-' => '#198754',
            'AB+' => '#0dcaf0', 'AB-' => '#0d6efd', 'O+' => '#6f42c1', 'O-' => '#d63384',
        ];
        return $mapa[$tipo] ?? '#94a3b8';
    }
}

if (!function_exists('rep_etiqueta_estado')) {
    function rep_etiqueta_estado(string $estado): string {
        $mapa = [
            'completada'           => 'Completadas',
            'confirmada'           => 'Confirmadas',
            'pendiente'            => 'Pendientes',
            'cancelada'            => 'Canceladas',
            'pendiente_aceptacion' => 'Por aceptar',
        ];
        return $mapa[$estado] ?? ucfirst(str_replace('_', ' ', $estado));
    }
}

if (!function_exists('rep_items_estado')) {
    function rep_items_estado(?array $estadisticas): array {
        $colores = [
            'completada' => '#198754', 'confirmada' => '#0d6efd', 'pendiente' => '#ffc107',
            'cancelada' => '#dc3545', 'pendiente_aceptacion' => '#6f42c1',
        ];
        $orden = array_keys($colores);
        $filas = $estadisticas['citas_por_estado'] ?? [];
        usort($filas, function ($a, $b) use ($orden) {
            $ia = array_search($a['estado'], $orden, true);
            $ib = array_search($b['estado'], $orden, true);
            return ($ia === false ? 99 : $ia) <=> ($ib === false ? 99 : $ib);
        });
        $items = [];
        foreach ($filas as $f) {
            $items[] = [
                'label' => rep_etiqueta_estado($f['estado']),
                'valor' => (int)$f['total'],
                'color' => $colores[$f['estado']] ?? '#6c757d',
            ];
        }
        return $items;
    }
}

if (!function_exists('rep_items_diagnosticos')) {
    function rep_items_diagnosticos(array $historiales, int $top = 4): array {
        $conteo  = [];
        $nombres = [];
        foreach ($historiales as $h) {
            $d = trim((string)($h['diagnostico'] ?? ''));
            if ($d === '') continue;
            $k = mb_strtolower(rtrim($d, ". \t"), 'UTF-8');
            $conteo[$k] = ($conteo[$k] ?? 0) + 1;
            if (!isset($nombres[$k])) $nombres[$k] = rtrim($d, ". \t");
        }
        arsort($conteo);
        $paleta = ['#0b6b57', '#2a9d82', '#0d6efd', '#fd7e14'];
        $items  = [];
        $otros  = 0;
        $i      = 0;
        foreach ($conteo as $k => $n) {
            if ($i < $top) {
                $l = $nombres[$k];
                if (mb_strlen($l, 'UTF-8') > 30) $l = mb_substr($l, 0, 28, 'UTF-8') . '…';
                $items[] = ['label' => $l, 'valor' => $n, 'color' => $paleta[$i % count($paleta)]];
            } else {
                $otros += $n;
            }
            $i++;
        }
        if ($otros > 0) $items[] = ['label' => 'Otros', 'valor' => $otros, 'color' => '#94a3b8'];
        return $items;
    }
}

if (!function_exists('rep_items_tratamientos')) {
    function rep_items_tratamientos(array $t): array {
        return [
            ['label' => 'Activos',     'valor' => (int)($t['activo'] ?? 0),     'color' => '#0d6efd'],
            ['label' => 'Completados', 'valor' => (int)($t['completado'] ?? 0), 'color' => '#198754'],
            ['label' => 'Suspendidos', 'valor' => (int)($t['suspendido'] ?? 0), 'color' => '#fd7e14'],
        ];
    }
}

if (!function_exists('rep_dona')) {
    function rep_dona(array $items, string $centro, string $sub = '', bool $lado = false, string $vacio = 'Sin datos para graficar.'): string {
        $total = 0;
        foreach ($items as $it) $total += (int)$it['valor'];
        if ($total <= 0) return '<div class="rg-vacio">' . htmlspecialchars($vacio) . '</div>';

        $r        = 42;
        $c        = 2 * M_PI * $r;
        $visibles = 0;
        foreach ($items as $it) if ((int)$it['valor'] > 0) $visibles++;
        $sep   = $visibles > 1 ? 1.6 : 0.0;
        $arcos = '';
        $acum  = 0.0;
        $resumen = [];

        foreach ($items as $it) {
            $v = (int)$it['valor'];
            $resumen[] = $it['label'] . ' ' . $v;
            if ($v <= 0) continue;
            $color  = preg_match('/^#[0-9a-fA-F]{3,6}$/', (string)$it['color']) ? $it['color'] : '#94a3b8';
            $largo  = $v / $total * $c;
            $trazo  = max($largo - $sep, 0.5);
            $arcos .= sprintf(
                '<circle cx="60" cy="60" r="%d" fill="none" stroke="%s" stroke-width="16" stroke-dasharray="%.2F %.2F" stroke-dashoffset="%.2F" transform="rotate(-90 60 60)"/>',
                $r, $color, $trazo, $c - $trazo, -$acum
            );
            $acum += $largo;
        }

        $aria = htmlspecialchars($centro . ' ' . $sub . ': ' . implode(', ', $resumen));
        $svg  = '<svg class="rg-dona" viewBox="0 0 120 120" role="img" aria-label="' . $aria . '">'
              . '<title>' . $aria . '</title>'
              . '<circle cx="60" cy="60" r="' . $r . '" fill="none" stroke="#eef2f1" stroke-width="16"/>'
              . $arcos
              . '<text x="60" y="61" text-anchor="middle" font-size="22" font-weight="700" fill="#0f172a">' . htmlspecialchars($centro) . '</text>'
              . '<text x="60" y="76" text-anchor="middle" font-size="8.5" fill="#64748b">' . htmlspecialchars($sub) . '</text>'
              . '</svg>';

        $li = '';
        foreach ($items as $it) {
            $v     = (int)$it['valor'];
            $color = preg_match('/^#[0-9a-fA-F]{3,6}$/', (string)$it['color']) ? $it['color'] : '#94a3b8';
            $cuerpo = '<span class="sw" style="background:' . $color . '"></span>'
                    . '<span class="tx">' . htmlspecialchars($it['label']) . '</span>'
                    . '<span class="n">' . $v . ' · ' . rep_pct($v, $total) . '</span>';
            $cls = trim(($v === 0 ? 'cero ' : '') . (!empty($it['activo']) ? 'act' : ''));
            $li .= '<li' . ($cls !== '' ? ' class="' . $cls . '"' : '') . '>'
                 . (!empty($it['href'])
                        ? '<a class="fila" href="' . htmlspecialchars($it['href']) . '">' . $cuerpo . '</a>'
                        : '<span class="fila">' . $cuerpo . '</span>')
                 . '</li>';
        }

        return '<div class="rg-wrap' . ($lado ? ' rg-lado' : '') . '">' . $svg . '<ul class="rg-ley">' . $li . '</ul></div>';
    }
}

if (!function_exists('rep_barras')) {
    function rep_barras(array $etiquetas, array $valores, string $vacio = 'Sin datos para graficar.'): string {
        $max = $valores ? max($valores) : 0;
        if ($max <= 0) return '<div class="rg-vacio">' . htmlspecialchars($vacio) . '</div>';

        $n     = count($valores);
        $ancho = 420 / $n;
        $bw    = min(38, $ancho * 0.6);
        $base  = 150;
        $alto  = 112;
        $svg   = '';
        $resumen = [];

        foreach ($valores as $i => $v) {
            $v   = (int)$v;
            $h   = $v / $max * $alto;
            $x   = $i * $ancho + ($ancho - $bw) / 2;
            $y   = $base - $h;
            $col = $v === $max ? '#0b6b57' : '#b7dcd3';
            $resumen[] = $etiquetas[$i] . ' ' . $v;
            if ($v > 0) {
                $svg .= sprintf('<rect x="%.1F" y="%.1F" width="%.1F" height="%.1F" rx="4" fill="%s"/>', $x, $y, $bw, $h, $col);
            }
            $svg .= sprintf('<text x="%.1F" y="%.1F" text-anchor="middle" font-size="12" font-weight="600" fill="#0f172a">%d</text>', $x + $bw / 2, $y - 6, $v);
            $svg .= sprintf('<text x="%.1F" y="%d" text-anchor="middle" font-size="12" fill="#64748b">%s</text>', $x + $bw / 2, $base + 18, htmlspecialchars($etiquetas[$i]));
        }

        $aria = htmlspecialchars('Citas por día: ' . implode(', ', $resumen));
        return '<div class="rg-barras"><svg viewBox="0 0 420 180" role="img" aria-label="' . $aria . '"><title>' . $aria . '</title>'
             . '<line x1="0" y1="' . $base . '" x2="420" y2="' . $base . '" stroke="#e2e8f0" stroke-width="1"/>'
             . $svg . '</svg></div>';
    }
}

if (!function_exists('rep_estilos_graficos')) {
    function rep_estilos_graficos(): string {
        return '<style>'
            . '.rg-wrap{display:block}'
            . '.rg-wrap.rg-lado{display:flex;align-items:center;gap:20px;flex-wrap:wrap}'
            . '.rg-dona{display:block;width:150px;height:150px;margin:0 auto 10px;flex:none}'
            . '.rg-lado .rg-dona{margin:0}'
            . '.rg-ley{list-style:none;margin:0;padding:0;font-size:12.5px;flex:1;min-width:170px}'
            . '.rg-ley li{margin:0}'
            . '.rg-ley .fila{display:flex;align-items:center;gap:8px;padding:3px 6px;border-radius:6px;color:inherit;text-decoration:none}'
            . '.rg-ley li:not(.cero) .fila{color:#0f172a}'
            . '.rg-ley a.fila:hover{background:#f1f7f5}'
            . '.rg-ley .sw{width:10px;height:10px;border-radius:2px;flex:none;-webkit-print-color-adjust:exact;print-color-adjust:exact}'
            . '.rg-ley .n{margin-left:auto;font-weight:600;white-space:nowrap}'
            . '.rg-ley .cero{opacity:.55}'
            . '.rg-ley .act .fila{background:#e6f4f0;font-weight:700}'
            . '.rg-vacio{text-align:center;color:#64748b;padding:56px 0;font-size:13px}'
            . '.rg-barras svg{display:block;width:100%;height:auto}'
            . '.rg-nota{font-size:12px;margin:10px 0 0;color:#64748b}'
            . '.rg-nota.alerta{color:#b45309}'
            . '</style>';
    }
}
