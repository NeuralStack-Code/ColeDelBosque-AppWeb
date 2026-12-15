<?php
/**
 * Página pública de un boleto (el link que se manda por WhatsApp). La pinta BoletoController::ver().
 * Recibe $base y $boleto (BoletoFamilia o null si el link no existe). Sin sesión: solo muestra ESTE boleto.
 */
$title    = 'Boleto | Colegio del Bosque';
$extraCss = ['boleto.css'];
$extraJs  = ['vendor/qrcode-generator-1.4.4.js', 'boleto.js'];
$img      = $base . '/webService/wwwroot/img';
$conQr    = $boleto !== null && $boleto->Token !== null && $boleto->Estado !== 'cerrado';
$datos    = $conQr ? [
    'IdEvento' => $boleto->IdEvento, 'Nombre' => $boleto->Nombre, 'Titulo' => $boleto->Titulo,
    'Fecha' => $boleto->Fecha, 'Hora' => $boleto->Hora, 'Lugar' => $boleto->Lugar, 'LugarDetalle' => $boleto->LugarDetalle,
    'TieneImagen' => $boleto->TieneImagen, 'Alumno' => $boleto->Alumno, 'Grado' => $boleto->Grado,
    'Folio' => $boleto->Folio, 'Token' => $boleto->Token, 'Estado' => $boleto->Estado,
] : null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
<?php require __DIR__ . '/../partials/head.php'; ?>
<meta name="robots" content="noindex, nofollow">
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
    body { background: #f4f1ea; min-height: 100vh; }
    .bv-top { display: flex; align-items: center; justify-content: center; gap: 10px; padding: 22px 16px 6px; }
    .bv-top img { width: 46px; height: 46px; object-fit: contain; }
    .bv-top span { font-family: 'Fredoka', sans-serif; font-weight: 600; font-size: 1.15rem; color: #173b2c; }
    .bv { max-width: 980px; margin: 0 auto; padding: 12px 16px 48px; }
    .bv h1 { font-family: 'Fredoka', sans-serif; text-align: center; color: #173b2c; font-size: clamp(1.4rem, 4.6vw, 2rem); margin: 8px 0 4px; }
    .bv .bv-sub { text-align: center; color: #5b6660; margin: 0 0 22px; }
    .bv-boleto { margin-top: 30px; }
    .bv-qr { margin: 8px auto 0; max-width: 360px; background: #fff; border-radius: 18px; padding: 22px 22px 18px; text-align: center;
             box-shadow: 0 12px 32px rgba(23, 59, 44, .12); }
    .bv-qr svg { width: 100%; height: auto; display: block; }
    .bv-qr .bv-folio { font-weight: 700; color: #a3262a; letter-spacing: .08em; margin: 10px 0 2px; }
    .bv-qr .bv-ayuda { font-size: .92rem; color: #5b6660; margin: 6px 0 0; }
    .bv-acciones { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; margin-top: 20px; }
    .bv-btn { display: inline-flex; align-items: center; gap: 8px; border: 0; border-radius: 999px; padding: .85em 1.6em; font: 700 1rem 'Nunito', sans-serif;
              background: #173b2c; color: #fff; cursor: pointer; text-decoration: none; }
    .bv-btn.sec { background: #fff; color: #173b2c; box-shadow: inset 0 0 0 2px #173b2c; }
    .bv-btn svg { width: 20px; height: 20px; }
    .bv-aviso { max-width: 520px; margin: 30px auto; background: #fff; border-radius: 18px; padding: 26px; text-align: center; color: #3d4742;
                box-shadow: 0 12px 32px rgba(23, 59, 44, .1); }
    .bv-aviso strong { display: block; color: #173b2c; font-size: 1.15rem; margin-bottom: 8px; }
    .bv-usado { text-align: center; color: #b45309; font-weight: 700; margin: 14px 0 0; }
</style>
</head>
<body>
    <div class="bv-top"><img src="<?= $img ?>/logo.png" alt=""><span>Colegio del Bosque</span></div>

    <main class="bv">
<?php if ($conQr): ?>
        <h1>Boleto de <?= e($boleto->Alumno) ?></h1>
        <p class="bv-sub">Presenta el código QR en la entrada, impreso o en el celular.</p>
<?php if ($boleto->Estado === 'usado'): ?>
        <p class="bv-usado">Este boleto ya se usó para entrar.</p>
<?php endif; ?>
        <div class="bv-qr">
            <div id="qr"></div>
            <p class="bv-folio" id="folio"></p>
            <p class="bv-ayuda">Es el acceso de toda la familia y vale una sola vez.</p>
        </div>
        <div class="bv-acciones">
            <button type="button" class="bv-btn" id="bajar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></svg>
                Descargar boleto
            </button>
            <a class="bv-btn sec" href="<?= $base ?>/">Ir al sitio del colegio</a>
        </div>
        <div id="boleto" class="bv-boleto"></div>
<?php elseif ($boleto !== null && in_array($boleto->Estado, ['adeudo', 'baja'], true)): ?>
        <div class="bv-aviso">
            <strong>Boleto de <?= e($boleto->Alumno) ?></strong>
            <?= $boleto->Estado === 'baja'
                ? 'La cuenta del alumno está dada de baja. Comunícate con la administración del colegio.'
                : 'El boleto se muestra en cuanto las colegiaturas estén al corriente. Comunícate con la administración del colegio.' ?>
        </div>
<?php elseif ($boleto !== null): ?>
        <div class="bv-aviso"><strong><?= e($boleto->Nombre) ?></strong>Este evento ya pasó o está cerrado.</div>
<?php else: ?>
        <div class="bv-aviso"><strong>No encontramos este boleto</strong>Revisa que el link esté completo o pide uno nuevo a la administración del colegio.</div>
<?php endif; ?>
    </main>

<?php if ($conQr): ?>
    <script>
        const b = <?= json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        Boleto.pintar(document.getElementById('boleto'), b);
        document.getElementById('qr').innerHTML = Boleto.qrSvg(b.Token);
        document.getElementById('folio').textContent = Boleto.folio(b.Folio);
        const bajar = document.getElementById('bajar');
        bajar.addEventListener('click', async () => {
            bajar.disabled = true;
            try { await Boleto.descargar(b); }
            catch { bajar.textContent = 'No se pudo descargar: toma captura de pantalla del QR'; }
            finally { bajar.disabled = false; }
        });
    </script>
<?php endif; ?>
</body>
</html>
