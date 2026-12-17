<?php
/** Panel del administrador. Lo pinta DashboardController::index(). Recibe $nombre (quien está en sesión) y $base. Sus números los pide a /dashboard/resumen
 * (wwwroot/JavaScript/dashboard.js pinta los indicadores y las gráficas). */
$title    = 'Panel de administración | Colegio del Bosque';
$extraCss = ['admin.css', 'dashboard.css'];
$img      = $base . '/webService/wwwroot/img';

// Separador de onda reutilizable
function olaSep(string $fill = 'rgba(91,62,224,.07)'): void { ?>
<div class="ola-sep"><svg viewBox="0 0 1440 46" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg"><path fill="<?= $fill ?>" d="M0,24 C180,4 360,44 540,26 C720,8 900,44 1080,28 C1260,14 1350,30 1440,24 L1440,46 L0,46 Z"/></svg></div>
<?php }
?>
<!DOCTYPE html>
<html lang="es">
<head><?php require __DIR__ . '/../partials/head.php'; ?></head>
<body>
<?php require __DIR__ . '/../partials/notificador.php'; ?>

    <!-- Topbar -->
    <header class="panel-top">
        <div class="contenedor inner">
            <a href="<?= $base ?>/dashboard/index" class="marca">
                <img src="<?= $img ?>/logo.png" alt="Colegio del Bosque">
                <span>Colegio del Bosque<small>Panel de administración</small></span>
            </a>
            <div class="db-sesion">
                <span class="user">Hola, <strong><?= htmlspecialchars($nombre) ?></strong></span>
                <button class="btn-salir" onclick="cerrarSesion()">
                    <svg class="ic-s" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                    Cerrar sesión
                </button>
            </div>
        </div>
    </header>

    <!-- Bienvenida -->
    <section class="admin-hero">
        <span class="eyebrow">Panel de administración</span>
        <h1>Bienvenido, <?= htmlspecialchars($nombre) ?> 👋</h1>
        <p>Resumen general del colegio.</p>
    </section>

    <!-- Accesos rápidos: arriba y a la vista -->
    <nav class="accesos-lista db-accesos" aria-labelledby="db-acc-tit">
        <h2 class="db-acc-tit" id="db-acc-tit">Accesos rápidos</h2>
        <div class="acceso-panel">
            <?php foreach ($accesos as $acc): /* salen del catálogo: lo que el perfil concede (libs/Accesos.php) */ ?>
            <a class="acceso" href="<?= $base . e($acc['ruta']) ?>">
                <span class="a-ico"><svg class="ic-s" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?= $acc['icono'] ?></svg></span>
                <span class="a-txt"><strong><?= e($acc['titulo']) ?></strong><span><?= e($acc['descripcion']) ?></span></span>
                <span class="chev"><svg class="ic-s" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg></span>
            </a>
            <?php endforeach; ?>
        </div>
    </nav>

    <?php olaSep(); ?>

    <!-- Indicadores -->
    <section class="stats db-stats" id="stats" aria-label="Indicadores generales">
        <?php if (can('alumno/index')): ?><a class="stat-card db-stat-link" href="<?= $base ?>/alumno/index"><span class="s-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9"/></svg></span><div><div class="s-num" id="m-alumnos">—</div><div class="s-lbl" id="m-alumnos-lbl">Alumnos</div></div></a><?php else: ?><div class="stat-card"><span class="s-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9"/></svg></span><div><div class="s-num" id="m-alumnos">—</div><div class="s-lbl" id="m-alumnos-lbl">Alumnos</div></div></div><?php endif; ?>
        <?php if (can('docente/index')): ?><a class="stat-card db-stat-link" href="<?= $base ?>/docente/index"><span class="s-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c3 2.5 9 2.5 12 0v-5"/></svg></span><div><div class="s-num" id="m-maestros">—</div><div class="s-lbl">Maestros</div></div></a><?php else: ?><div class="stat-card"><span class="s-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c3 2.5 9 2.5 12 0v-5"/></svg></span><div><div class="s-num" id="m-maestros">—</div><div class="s-lbl">Maestros</div></div></div><?php endif; ?>
        <?php if (can('grupo/index')): ?><a class="stat-card db-stat-link" href="<?= $base ?>/grupo/index"><span class="s-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg></span><div><div class="s-num" id="m-grupos">—</div><div class="s-lbl">Grupos</div></div></a><?php else: ?><div class="stat-card"><span class="s-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg></span><div><div class="s-num" id="m-grupos">—</div><div class="s-lbl">Grupos</div></div></div><?php endif; ?>
        <?php if (can('colegiatura/index')): ?><?php if (can('recibo/index')): ?><a class="stat-card db-stat-link" href="<?= $base ?>/recibo/index"><span class="s-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 1v22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></span><div><div class="s-num" id="m-cobrar">—</div><div class="s-lbl">Por cobrar</div></div></a><?php else: ?><div class="stat-card"><span class="s-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 1v22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></span><div><div class="s-num" id="m-cobrar">—</div><div class="s-lbl">Por cobrar</div></div></div><?php endif; ?><?php endif; ?>
    </section>

    <!-- Finanzas: el mes (efectivo, transferencia, gastos, balance) y lo que debe cada grupo. Mismas cuentas que Finanzas (finanzas.js) -->
    <?php if (can('recibo/index') || can('colegiatura/index')): ?>
    <section class="db-wrap db-dos">
        <?php if (can('recibo/index')): ?>
        <div class="dash-card db-card" aria-labelledby="db-fin-tit">
            <header class="db-head">
                <div>
                    <h3 class="db-tit" id="db-fin-tit">Finanzas del mes</h3>
                    <p class="db-sub" id="db-fin-sub">Cargando…</p>
                </div>
            </header>
            <div class="db-fin">
                <div class="db-fin-item ingreso"><span>Efectivo</span><strong id="f-efectivo">—</strong></div>
                <div class="db-fin-item ingreso"><span>Transferencia</span><strong id="f-transferencia">—</strong></div>
                <div class="db-fin-item egreso"><span>Gastos</span><strong id="f-gastos">—</strong></div>
                <div class="db-fin-item saldo"><span>Balance</span><strong id="f-balance">—</strong></div>
            </div>
            <a class="db-link" href="<?= $base ?>/recibo/index">Ver finanzas <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></a>
        </div>
        <?php endif; ?>
        <?php if (can('colegiatura/index')): ?>
        <div class="dash-card db-card" aria-labelledby="db-deb-tit">
            <header class="db-head">
                <div>
                    <h3 class="db-tit" id="db-deb-tit">Por cobrar por grupo</h3>
                    <p class="db-sub" id="db-deb-sub">Cargando…</p>
                </div>
            </header>
            <div class="db-tabla-scroll">
                <table class="db-tabla">
                    <thead><tr><th scope="col">Grupo</th><th scope="col">Alumnos que deben</th><th scope="col">Debe</th></tr></thead>
                    <tbody id="db-deb-filas"></tbody>
                </table>
            </div>
            <?php if (can('recibo/index')): ?>
            <a class="db-link" href="<?= $base ?>/recibo/index">Ver quién debe <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <!-- Colegiaturas por mes -->
    <section class="db-wrap" aria-labelledby="db-col-tit">
        <div class="dash-card db-card">
            <header class="db-head">
                <div>
                    <h3 class="db-tit" id="db-col-tit">Colegiaturas por mes</h3>
                    <p class="db-sub" id="db-col-sub">Cargando…</p>
                </div>
                <div class="db-vista" role="group" aria-label="Cómo ver las colegiaturas">
                    <button type="button" class="activo" data-vista="grafica" aria-pressed="true">Gráfica</button>
                    <button type="button" data-vista="tabla" aria-pressed="false">Tabla</button>
                </div>
            </header>

            <div class="db-totales" id="db-totales">
                <div class="db-total t-pagadas"><span class="db-key"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></span><div><strong id="t-pagadas">—</strong><span>Pagadas</span><small id="t-cobrado">&nbsp;</small></div></div>
                <div class="db-total t-pendientes"><span class="db-key"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span><div><strong id="t-pendientes">—</strong><span>Pendientes</span><small>Aún no vencen</small></div></div>
                <div class="db-total t-vencidas"><span class="db-key"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg></span><div><strong id="t-vencidas">—</strong><span>Vencidas</span><small id="t-vencido">&nbsp;</small></div></div>
            </div>

            <div class="db-panel" id="db-col-grafica">
                <ul class="db-leyenda" aria-hidden="true">
                    <li><i class="k-pagadas"></i>Pagadas</li>
                    <li><i class="k-vencidas"></i>Vencidas</li>
                    <li><i class="k-pendientes"></i>Pendientes</li>
                </ul>
                <div class="db-meses" id="db-meses"></div>
            </div>
            <div class="db-panel" id="db-col-tabla" hidden>
                <div class="db-tabla-scroll">
                    <table class="db-tabla">
                        <thead><tr><th scope="col">Mes</th><th scope="col">Pagadas</th><th scope="col">Pendientes</th><th scope="col">Vencidas</th><th scope="col">Cobrado</th><th scope="col">Por cobrar</th></tr></thead>
                        <tbody id="db-col-filas"></tbody>
                    </table>
                </div>
            </div>
            <?php if (can('colegiatura/index')): ?>
            <a class="db-link" href="<?= $base ?>/colegiatura/index">Ver colegiaturas <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></a>
            <?php endif; ?>
        </div>
    </section>

    <!-- Alumnos -->
    <section class="db-wrap db-dos">
        <div class="dash-card db-card" aria-labelledby="db-cic-tit">
            <header class="db-head">
                <div>
                    <h3 class="db-tit" id="db-cic-tit">Alumnos por ciclo escolar</h3>
                    <p class="db-sub" id="db-cic-sub">&nbsp;</p>
                </div>
            </header>
            <div class="db-ciclos" id="db-ciclos"></div>
        </div>
        <div class="dash-card db-card" aria-labelledby="db-gru-tit">
            <header class="db-head">
                <div>
                    <h3 class="db-tit" id="db-gru-tit">Alumnos por grupo</h3>
                    <p class="db-sub" id="db-gru-sub">&nbsp;</p>
                </div>
            </header>
            <div class="db-grupos" id="db-grupos"></div>
        </div>
    </section>

    <div class="db-tip" id="db-tip" role="tooltip" hidden></div>


    <script>
        function cerrarSesion() {
            fetch(window.BASE_URL + '/auth/salir', { method: 'POST' })
                .finally(() => location.href = window.BASE_URL + '/auth/entrar');
        }
    </script>
    <script src="<?= $base ?>/webService/wwwroot/<?= $ver('JavaScript/finanzas.js') ?>"></script>
    <script src="<?= $base ?>/webService/wwwroot/<?= $ver('JavaScript/dashboard.js') ?>"></script>
</body>
</html>
