# Diseño de RetroPlay: «Cambias el cartucho, cambia la tienda»

**Idea:** el juego que hay en la consola tiñe toda la web. Cambiar de cartucho es cambiar de tienda.

- **Mundo:** el cartucho de plástico, su pegatina, la ranura y la balda del videoclub.
- **Momento principal:** pulsar «Otro cartucho»: el actual sale disparado, cae uno nuevo, encaja, y su color inunda la página desde la ranura. En el tema oscuro no hay inundación: el fondo se queda en `#151317` y el color nuevo aparece de golpe, al encajar, solo en lo que lo usa. Con el scroll, el cartucho entra y se enciende el LED.
- **Verbo de movimiento:** encajar (caer desde arriba, hacer tope, asentarse). Nada aparece con un simple fundido.
- **Captura:** el título del juego a todo el ancho con el cartucho delante, sobre un campo de color.

## Reglas
| Pieza | Regla |
|---|---|
| Portada | Cubierta de revista: título arriba, cartucho en el centro, tienda a la izquierda, precio a la derecha |
| Cómo va | Una frase que se rellena y calcula el precio y la devolución |
| Juegos | Cartuchos de pie en una balda con ranuras; al señalarlos salen |
| Consolas | Índice tipográfico sobre el color del juego (fondo oscuro en tema oscuro); al lado, la foto es la pegatina blanca de un cartucho grande |
| Formularios, resumen y ficha | Van en la pegatina de un cartucho (`.cartucho`) |
| Pie | Contactos dorados que encajan en la consola: la página entera es un cartucho |

## Color
| Rol | Tema color (por defecto) | Tema oscuro |
|---|---|---|
| Fondo `--ground` | el del juego (`--game`) | `#151317` |
| Tinta `--ink` | `#141216` | `#f1efec` |
| Plástico | `#c7c4bc` | igual |
| Etiqueta `--plate` | `#f4f3f0` | igual |
| Consola | `#2b2930` | igual |
| Botones de la consola | `#b01f62` | igual |

Los colores por juego están en `rp_color()` (`front/includes/layout.php`). Todos son claros o medios para que la tinta oscura pase AA. Un juego sin color asignado usa el plástico.

La carcasa del cartucho cambia según la plataforma (`rp_carcasa()`): gris en NES, consolas y cartuchos en blanco; la forma no cambia. Las carcasas oscuras llevan filo claro y corazón claro. `rp_encuadre()` decide qué parte de cada carátula enseña la pegatina para no cortar el logotipo; el cartucho 3D lo copia del cartucho plano.

Al cambiar de cartucho, título, plataforma y precio cambian cuando entra el nuevo; el color y el LED, cuando encaja.

## Tipografía y forma
- Archivo variable: ancho 62 a 125. El título de portada se estira o se estrecha para llenar la línea (`fitTitle` en `inicio.js`).
- La fuente pixel `04B_30` solo en el logotipo y la consola (no tiene tildes).
- Esquinas cuadradas con la muesca del cartucho arriba a la derecha. Sin degradados ni sombras difusas.

## Movimiento
- En reposo el cartucho flota sobre la ranura. Los botones son teclas: suben al señalarlos y se hunden al pulsar.
- GSAP + ScrollTrigger, Lenis solo con ratón, three.js solo en la portada.
- El contenido es visible sin JavaScript. Con «reducir movimiento» o sin WebGL queda el cartucho en CSS y el color cambia sin inundación.

## Código
- `inicio.js` escribe el estado `RP.stage`; `cartucho.js` solo lo lee.
- El último juego se guarda en `localStorage` (`retroplay_juego`) para que las demás páginas mantengan su color.
- `front/assets/vendor/`: three 0.188.0, GSAP 3.15.1, Lenis 1.3.32. `three.core.js` es `three.core.min.js` renombrado, porque así lo importa el módulo.
