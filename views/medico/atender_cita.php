<?php
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Atención Médica - SmartCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/clinico.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/tema_cns.css">
    <link rel="icon" type="image/png" href="../assets/img/logo_cns.png">
</head>
<body class="bg-light py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7">
                <?php include __DIR__ . '/../components/volver.php'; ?>
                <div class="card border-0 shadow-lg">
                    <div class="card-header bg-primary text-white py-3">
                        <h5 class="mb-0">Registrar Consulta: <?= htmlspecialchars($cita['nombre'] . ' ' . $cita['apellido']) ?></h5>
                    </div>
                    <div class="card-body p-4">
                        <form action="index.php?controller=medico&action=guardarDiagnostico" method="POST">
                            <?php foreach ($errores as $e): ?>
                                <div class="alert alert-danger"><?= htmlspecialchars($e)
                                ?></div>
                                <?php endforeach; ?>
                         <input type="hidden" name="cita_id" value="<?= $cita['id'] ?>">

                        <h6 class="fw-bold text-primary mb-3">
                        <i class="bi bi-clipboard2-pulse me-1"></i> Diagnóstico y tratamiento
                        </h6>

                    <div class="mb-3">
                     <label class="form-label fw-bold">Diagnóstico <span class="text-danger">*</span></label>
                     <textarea name="diagnostico" minlength="5" maxlength="500" class="form-control" rows="3" required
                     placeholder="Ej: Faringitis aguda, hipertensión arterial..."><?= htmlspecialchars($old['diagnostico'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Observaciones</label>
                        <textarea name="observacion" maxlength="1000" class="form-control" rows="3"
                        placeholder="Ej: Reposo 3 días, evitar esfuerzo físico, control en una semana..."><?= htmlspecialchars($old['observacion'] ?? '') ?></textarea>
                    </div>

<div class="mb-4">
    <label class="form-label fw-bold">Receta (indicaciones de medicamentos)</label>
    <textarea name="receta" id="receta" minlength="5" maxlength="1000" class="form-control" rows="3"
    placeholder="Ej: Paracetamol 500 mg cada 8 horas por 3 días..."><?= htmlspecialchars($old['receta'] ?? '') ?></textarea>
<div class="d-flex justify-content-between">
    <small id="recetaAviso" class="text-danger"></small>
    <small class="text-muted"><span id="recetaCont">0</span>/1000</small>
</div>
</div>
<div class="mb-4 border rounded p-3">
  <div class="form-check mb-2">
    <input class="form-check-input" type="checkbox" name="iniciar_tratamiento" id="iniciarTrat" value="1"
           <?= !empty($old['iniciar_tratamiento']) ? 'checked' : '' ?>>
    <label class="form-check-label fw-bold" for="iniciarTrat">Iniciar seguimiento de tratamiento</label>
  </div>
  <div id="camposTrat" style="display:none">
    <input type="text" name="trat_descripcion" maxlength="300" class="form-control mb-2"
           placeholder="Ej: Antibiótico por 7 días y control de fiebre"
           value="<?= htmlspecialchars($old['trat_descripcion'] ?? '') ?>">
    <div class="row g-2">
      <div class="col-md-6"><label class="small">Fin previsto</label>
        <input type="date" name="trat_fin" min="<?= date('Y-m-d') ?>" class="form-control" value="<?= htmlspecialchars($old['trat_fin'] ?? '') ?>"></div>
      <div class="col-md-6"><label class="small">Próximo control</label>
        <input type="date" name="trat_proximo" min="<?= date('Y-m-d') ?>" class="form-control" value="<?= htmlspecialchars($old['trat_proximo'] ?? '') ?>"></div>
    </div>
  </div>
</div>

                     <hr class="my-4">

                    <h6 class="fw-bold text-primary mb-3">
                    <i class="bi bi-heart-pulse me-1"></i> Datos clínicos del paciente
                    </h6>

    <div class="row g-3 mb-3">
         <div class="col-md-4">
            <label class="form-label fw-bold">Tipo de sangre</label>
            <select name="tipo_sangre" class="form-select">
                <option value="">— Seleccionar —</option>
                <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $ts): ?>
                    <option value="<?= $ts ?>" <?= ($old['tipo_sangre'] ?? '') === $ts ? 'selected' : '' ?>><?= $ts ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label fw-bold">Peso (kg)</label>
            <input type="number" name="peso" class="form-control"
                   step="0.1" min="1" max="300" placeholder="Ej: 70.5" value="<?= htmlspecialchars($old['peso'] ?? '') ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label fw-bold">Talla (m)</label>
            <input type="number" name="talla" class="form-control"
                   step="0.01" min="0.5" max="2.5" placeholder="Ej: 1.75" value="<?= htmlspecialchars($old['talla'] ?? '') ?>">
        </div>
        </div>

    <div class="mb-3">
        <label class="form-label fw-bold">Presión arterial</label>
        <input type="text" maxlength="12" pattern="\d{2,3}/\d{2,3}( ?mmHg)?" name="presion_arterial" class="form-control"
               autocomplete="off" data-indicador="presionIndicador"
               placeholder="Ej: 120/80 mmHg" value="<?= htmlspecialchars($old['presion_arterial'] ?? '') ?>">
        <div id="presionIndicador" class="mt-1" aria-live="polite"></div>
    </div>

    <div class="mb-3">
        <label class="form-label fw-bold">Enfermedades preexistentes</label>
        <div class="tag-input" data-catalogo="enfermedades" data-max-item="200">
            <div class="ti-box"><input type="text" class="ti-input" autocomplete="off"
                 placeholder="Escribe y elige, o escribe y pulsa Enter (Ej: diabetes, asma...)"></div>
            <ul class="ti-list" hidden></ul>
            <div class="ti-aviso"></div>
            <input type="hidden" name="enfermedades" value="<?= htmlspecialchars($old['enfermedades'] ?? '') ?>">
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label fw-bold">Alergias</label>
        <div class="tag-input" data-catalogo="alergias" data-max-item="200">
            <div class="ti-box"><input type="text" class="ti-input" autocomplete="off"
                 placeholder="Ej: penicilina, ibuprofeno, látex..."></div>
            <ul class="ti-list" hidden></ul>
            <div class="ti-aviso"></div>
            <input type="hidden" name="alergias" value="<?= htmlspecialchars($old['alergias'] ?? '') ?>">
        </div>
    </div>

    <div class="mb-4">
        <label class="form-label fw-bold">Medicamentos actuales</label>
        <div class="tag-input" data-catalogo="medicamentos" data-max-item="150">
            <div class="ti-box"><input type="text" class="ti-input" autocomplete="off"
                 placeholder="Ej: anti → antibióticos, antigripales...; o metformina, enalapril..."></div>
            <ul class="ti-list" hidden></ul>
            <div class="ti-aviso"></div>
            <input type="hidden" name="medicamentos" value="<?= htmlspecialchars($old['medicamentos'] ?? '') ?>">
        </div>
        <div class="form-text">Puedes elegir de la lista o escribir uno nuevo y pulsar Enter o coma.</div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary px-4">
            <i class="bi bi-check-circle me-1"></i> Guardar y Finalizar Cita
        </button>
        <a href="index.php?controller=medico&action=index" class="btn btn-outline-secondary">
            Cancelar
        </a>
    </div>
</form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="../assets/js/catalogo_clinico.js"></script>
    <script src="../assets/js/clinico.js"></script>
    <script>
const prohibidos = /[^\p{L}\p{N} .,;:()\/%+\-°ºª'"¿?¡!\r\n]/gu;
document.querySelectorAll('textarea, input[name=presion_arterial]').forEach(el =>
  el.addEventListener('input', () => {
    const limpio = el.value.replace(prohibidos, '');
    if (limpio !== el.value) el.value = limpio;
  }));
  const receta = document.getElementById('receta');
const aviso  = document.getElementById('recetaAviso');
const cont   = document.getElementById('recetaCont');
const validarReceta = () => {
  const v = receta.value.trim();
  cont.textContent = receta.value.length;
  let m = '';
  if (v !== '') {
    if (v.length < 5)               m = 'Mínimo 5 caracteres.';
    else if (!/\d/.test(v))         m = 'Indica la dosis o frecuencia (ej: 500 mg cada 8 horas).';
    else if (/https?:|www\./i.test(v)) m = 'No se permiten enlaces.';
  }
  aviso.textContent = m;
  receta.setCustomValidity(m);
};
receta.addEventListener('input', validarReceta);
validarReceta();

const chk = document.getElementById('iniciarTrat'), camposT = document.getElementById('camposTrat');
const mostrarT = () => camposT.style.display = chk.checked ? 'block' : 'none';
chk.addEventListener('change', mostrarT); mostrarT();

  </script>
</body>
</html>