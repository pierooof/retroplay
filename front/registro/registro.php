<?php
include __DIR__ . '/../../back/Conexion_BD/sesion.php';
include '../includes/layout.php';

rp_header('Crear una cuenta', 'cuenta', 'Crea tu cuenta de RetroPlay y alquila consolas y juegos retro.');
?>

<main id="contenido" class="auth">
  <div class="auth-intro">
    <h1>Jugador nuevo</h1>
    <p>Crea tu cuenta y alquila consolas y juegos de 1 a 8 semanas.</p>
  </div>

  <div class="cartucho">
    <div class="pegatina">
      <p class="alert" id="msg-error" role="alert"></p>

      <form class="form" method="post" action="../../back/Procesar/procesar.php" id="form">
        <label class="field">
          <span>Usuario</span>
          <input class="input" type="text" name="nickname" autocomplete="username" required>
        </label>
        <label class="field">
          <span>Correo</span>
          <input class="input" type="email" name="correo" autocomplete="email" required>
        </label>
        <label class="field">
          <span>Teléfono</span>
          <input class="input" type="tel" name="telefono" autocomplete="tel" required>
        </label>
        <div class="field">
          <label for="contrasena">Contraseña</label>
          <div class="pw-wrap">
            <input class="input" type="password" id="contrasena" name="contrasena" autocomplete="new-password" aria-describedby="requisitos" required>
            <button type="button" data-toggle-pw="contrasena" aria-label="Mostrar u ocultar contraseña"><span class="i-show"><?= rp_icon('eye') ?></span><span class="i-hide" hidden><?= rp_icon('eye-off') ?></span></button>
          </div>
          <ul class="reqs" id="requisitos">
            <li id="req-longitud">Mínimo 8 caracteres</li>
            <li id="req-mayuscula">Una mayúscula</li>
            <li id="req-minuscula">Una minúscula</li>
            <li id="req-numero">Un número</li>
            <li id="req-especial">Un símbolo (!@#$%^&amp;*)</li>
          </ul>
        </div>
        <input type="hidden" name="accion" value="registro">
        <button class="btn btn-primary btn-block" type="submit" id="submit">Crear cuenta</button>
      </form>

      <p>¿Ya tienes cuenta? <a href="../login/login.php">Iniciar sesión</a></p>
    </div>
  </div>
</main>

<script>
  var params = new URLSearchParams(location.search);
  if (params.get('error')) {
    var e = document.getElementById('msg-error');
    e.textContent = params.get('error');
    e.classList.add('show');
  }

  // Los requisitos se marcan en verde a medida que se cumplen.
  var input = document.getElementById('contrasena');
  var submit = document.getElementById('submit');
  var valida = false;
  input.addEventListener('input', function () {
    var v = input.value;
    var checks = {
      'req-longitud': v.length >= 8,
      'req-mayuscula': /[A-Z]/.test(v),
      'req-minuscula': /[a-z]/.test(v),
      'req-numero': /[0-9]/.test(v),
      'req-especial': /[!@#$%^&*\-_=+\[\]{};:'",.<>?\/\\|`~]/.test(v)
    };
    Object.keys(checks).forEach(function (id) {
      document.getElementById(id).classList.toggle('ok', checks[id]);
    });
    valida = Object.keys(checks).every(function (id) { return checks[id]; });
  });

  document.getElementById('form').addEventListener('submit', function (ev) {
    if (!valida) {
      ev.preventDefault();
      var aviso = document.getElementById('msg-error');
      aviso.textContent = 'La contraseña todavía no cumple todos los requisitos.';
      aviso.classList.add('show');
      input.focus();
      return;
    }
    submit.classList.add('loading');
  });
</script>
<?php rp_footer(['password.js']); ?>
