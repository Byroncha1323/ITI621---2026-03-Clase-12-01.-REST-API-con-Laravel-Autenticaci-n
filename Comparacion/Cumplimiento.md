# Matriz de cumplimiento del taller

| Apartado | Implementación y entregable |
| --- | --- |
| Cinco proyectos independientes en Laravel 13 | Carpetas `Proyecto-01` a `Proyecto-05`, cada una con Composer, configuración, código y migraciones independientes |
| Nombres de proyectos | Se conservan carpetas originales; sus README declaran los nombres lógicos `api-academica-*` del enunciado |
| Usuarios, estudiantes, materias y matrículas | Migraciones, modelos, relaciones y seeders en cada aplicación |
| Rutas equivalentes requeridas | `routes/api.php` de cada proyecto; cliente OAuth obtiene token en `/oauth/token` y API Key se provisiona administrativamente |
| Contraseñas con hashing y secretos fuera de Git | Hash de Laravel, atributos ocultos, `.env.example` vacío y exclusiones en `.gitignore` |
| HTTPS y JSON | Middleware `RequireHttps`, servidor local TLS y renderizado JSON de errores API |
| Validación y estados HTTP | Pruebas de estudiantes: 201, 400, 401, 403, 404 y 422; 429 probado por límite de API Key |
| Sanctum | Trait, login, `auth:sanctum`, me, expiración y revocación del token actual |
| JWT compatible | jwt-auth 2.10.0, guard JWT, firma HS256, claims, expiración, refresh y blacklist persistente |
| Passport/OAuth 2.0 | Client Credentials, cliente Biblioteca, cuatro scopes, validación, expiración y revocación; ROPC deshabilitado |
| API Key | Comandos administrativos, aleatoriedad, hash, estado, middleware, contador, último uso y límite por aplicación |
| HTTP Basic | Middleware estricto, desafío HTTP, verificación de contraseña, me y explicación de logout sin sesión |
| Herramienta de pruebas | Cinco colecciones nativas de Bruno, entornos sin secretos de ejemplo y guía para VS Code |
| Colecciones Postman del listado de entregables | Cinco colecciones en `Postman/`, con cinco carpetas por colección, scripts, aserciones, guía y plantillas de entorno; ejecución verificada con Newman |
| Evidencias | Reportes reales de Bruno CLI en HTML, JSON, XML y texto; resultados de PHPUnit; JSON saneados Postman/Newman y capturas PNG de sus reportes |
| Comparación y doce respuestas | `Comparacion/Comparacion-mecanismos.md`, con preguntas exactas del apartado 13 |
| Conclusión | Sección final de la comparación |
| Instalación por proyecto | Cinco README específicos; preparador, servidor y ejecutor reproducibles en `scripts/` |
| Entrega sin vendor, .env o claves privadas | `python3 scripts/package.py` produce `Entrega.zip` y excluye esos archivos |

Las capturas PNG en `Comparacion/Evidencias/Capturas/` muestran los resultados reales de las colecciones Postman ejecutadas con Newman, renderizados en Chrome. Incluyen los 152 casos, sus estados HTTP y aserciones, con datos sensibles excluidos. No son capturas de la interfaz de Postman; su procedencia se indica en cada imagen y en el índice.
