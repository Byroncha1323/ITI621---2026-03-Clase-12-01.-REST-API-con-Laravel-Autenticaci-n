# Comparación de los cinco mecanismos de autenticación

Taller ITI-621 · Laravel 13 · Pruebas realizadas con Bruno, Postman/Newman y PHPUnit.

## Tabla comparativa

| Criterio | Sanctum | JWT | Passport / OAuth 2.0 | API Key | HTTP Basic |
| --- | --- | --- | --- | --- | --- |
| Identidad en este taller | Usuario | Usuario (`sub`) | Aplicación cliente Biblioteca | Aplicación consumidora | Usuario |
| Obtención | Correo y contraseña en `/api/login` | Correo y contraseña en `/api/login` | Cliente confidencial en `/oauth/token`, Client Credentials | Registro por consola administrativa | Credenciales del usuario en cada petición |
| Transporte posterior | `Authorization: Bearer` | `Authorization: Bearer` | `Authorization: Bearer` | `X-API-Key` | `Authorization: Basic` |
| Almacenamiento de credencial | Hash en `personal_access_tokens` | Token firmado; clave en `.env`; blacklist en caché | Tokens, clientes y revocación en tablas OAuth; claves RSA fuera de Git | Hash SHA-256 de clave aleatoria, estado y prefijo | Hash de contraseña en `users`; sin token adicional |
| Verificación | Búsqueda de token y hash, usuario y vigencia | Firma HS256, claims, vigencia, usuario y blacklist | Firma, vigencia, revocación, cliente y scopes | Búsqueda por hash, comparación segura y estado | Decodificación Base64 y `Hash::check` |
| Vigencia configurada | 60 minutos | 60 minutos | 60 minutos | Hasta desactivar o rotar | Hasta cambiar contraseña o deshabilitar el usuario |
| Revocación | Eliminar token actual | Blacklist hasta que el JWT deje de ser utilizable | Marcar access token revocado | Desactivar clave actual o usar comando administrativo | No existe token independiente; cambiar contraseña |
| Renovación | Volver a iniciar sesión | Refresh de token aún válido; expirado exige login | Nueva solicitud Client Credentials, sin refresh token | Crear clave nueva y retirar anterior | No aplica; contraseña enviada de nuevo |
| Estado en servidor | Sí | Sí para revocación y usuario, aunque la firma se verifica localmente | Sí | Sí | Usuarios persistidos, autenticación sin sesión |
| Autorización demostrada | Acceso académico para usuario autenticado | Acceso académico para usuario autenticado | Scopes de lectura y creación, 403 si faltan | Consumidores activos acceden a las rutas del taller | Acceso académico para usuario autenticado |
| Principal ventaja | Implementación sencilla para API propia; tokens por dispositivo | Formato interoperable con claims firmados y expiración | Protocolo de autorización y permisos explícitos para integraciones | Provisionamiento sencillo de aplicaciones | Simplicidad y soporte generalizado |
| Principal limitación | Consulta al almacenamiento y administración de tokens | Revocación exige estado; no define por sí solo el protocolo completo | Mayor complejidad de configuración, clientes y claves | Sin identidad humana ni scopes implementados en este ejemplo | Reenvía una contraseña de larga duración en cada petición |
| Uso adecuado | Móvil o cliente de API propia | Sistemas que necesitan tokens verificables con un contrato bien definido | Integraciones institucionales y autorización delegada con el flujo adecuado | Integración controlada y de alcance acotado | Laboratorio o servicio interno controlado con HTTPS |
| HTTPS | Obligatorio | Obligatorio | Obligatorio | Obligatorio | Obligatorio; Base64 no cifra |

Los cinco mecanismos se mantienen en aplicaciones independientes. El modelo académico, validaciones y rutas equivalentes permiten comparar autenticación sin cambiar el escenario funcional. Los scopes de Passport muestran además que estar autenticado no implica permiso para ejecutar cualquier operación.

## Respuestas a las doce preguntas del enunciado

### 1. ¿Cuál es la diferencia entre autenticación y autorización?

La autenticación verifica quién realiza la solicitud; la autorización determina si esa identidad puede ejecutar una acción sobre un recurso. En Passport, un token válido con `materias:read` autentica a Biblioteca, pero no le permite listar estudiantes: recibe 403. Una credencial ausente o inválida recibe 401. En Sanctum, JWT y Basic este taller concede acceso académico a cualquier usuario válido; una aplicación real puede añadir políticas y roles por operación.

### 2. ¿Por qué una API Key no necesariamente permite identificar a la persona que utiliza una aplicación?

La clave se entrega a un consumidor como el Sistema Financiero y puede usarse en múltiples procesos o por acciones de diferentes personas. `/api/me` del proyecto API Key devuelve la aplicación, no un usuario humano. Para atribuir acciones a personas es necesario autenticar además al usuario, por ejemplo mediante una sesión o autorización delegada, y registrar ambas identidades.

### 3. ¿Qué diferencia existe entre un token personal de Sanctum y un JWT?

El token personal de Sanctum es una credencial opaca cuya validez se consulta en la base de datos mediante un hash. El JWT contiene claims como `sub`, `iat` y `exp` protegidos por una firma; el receptor puede comprobar criptográficamente su integridad y vigencia. El payload de un JWT firmado normalmente es legible y no debe incluir contraseñas. En este taller Sanctum elimina registros al revocar; JWT usa una blacklist persistente y consulta al usuario.

### 4. ¿Por qué JWT no garantiza por sí solo que un token pueda revocarse inmediatamente?

La firma prueba integridad y la expiración limita la vigencia, pero el token no se entera de que el usuario cerró sesión. Sin un control adicional, un JWT robado puede seguir usándose hasta `exp`. El proyecto JWT habilita una blacklist: logout y refresh invalidan el token anterior. Ese estado debe persistir y compartirse entre instancias; borrar el caché permitiría reutilizar tokens revocados que aún no hayan expirado. Otra estrategia es usar tiempos cortos con un mecanismo de renovación controlado. Cambiar la clave de firma invalida masivamente, no solo el token comprometido.

### 5. ¿Qué aporta OAuth 2.0 que no ofrece una autenticación sencilla mediante API Key?

OAuth 2.0 define roles, flujos de concesión y un ciclo de vida de autorizaciones para clientes con permisos expresados mediante scopes. Puede cubrir autorización delegada de una persona si se selecciona el flujo correspondiente. Una API Key simple solo prueba que el consumidor posee una clave provisionada; no define consentimiento, concesión ni renovación. En Passport, Biblioteca obtiene un access token temporal con Client Credentials y permisos concretos, sin apropiarse de la contraseña de un usuario institucional.

### 6. ¿Qué función cumplen los scopes en OAuth 2.0?

Delimitan los permisos del access token. El proyecto define `estudiantes:read`, `estudiantes:create`, `materias:read` y `matriculas:read`; el middleware exige el permiso de cada ruta. Un token con solo `materias:read` recibe 200 al consultar materias y 403 al consultar o crear estudiantes. La autenticación se conserva, pero la operación queda prohibida. Solicitar un scope no sustituye el control administrativo sobre los permisos que debe recibir cada integración.

### 7. ¿Por qué HTTP Basic requiere HTTPS?

Basic transmite `email:password` codificado en Base64, una representación reversible que no cifra. HTTPS cifra el canal y autentica al servidor mediante su certificado. Sin TLS, quien intercepte una solicitud podría obtener la contraseña. El proyecto rechaza HTTP antes de autenticar y nunca registra el encabezado de autorización. La comprobación negativa de HTTP en Bruno no envía credenciales.

### 8. ¿Cuál mecanismo seleccionaría para una aplicación móvil que consume una API propia? Justifique.

Elegiría Sanctum con un token por dispositivo, HTTPS, almacenamiento seguro del sistema operativo y expiración definida. Ofrece emisión y revocación sencillas sin desplegar todo OAuth para una relación de confianza interna. La prueba de dos tokens muestra que es posible cerrar una sesión sin cerrar la otra. Si la aplicación necesitara autorización de terceros o un proveedor de identidad externo, evaluaría OAuth Authorization Code con PKCE.

### 9. ¿Cuál mecanismo seleccionaría para integrar dos sistemas institucionales? Justifique.

Para servicios de backend confidenciales elegiría Passport con Client Credentials y scopes mínimos. Biblioteca puede consultar estudiantes sin almacenar contraseñas de personas y el access token dura una hora. El secreto permanece en el servidor cliente. Si las consultas fueran en representación de una persona, usaría Authorization Code con PKCE y consentimiento apropiado. Para una integración muy pequeña y controlada, una API Key con rotación y permisos limitados podría ser suficiente, pero este proyecto demuestra con OAuth una separación explícita de permisos.

### 10. ¿Es recomendable habilitar los cinco mecanismos para todas las rutas de una misma API?

No como configuración indiscriminada. Aumenta la superficie de ataque, complica la resolución de identidades y puede permitir que un mecanismo con menos restricciones evite las reglas del otro. Una ruta que acepta Basic o una API Key sin scopes podría saltarse las restricciones exigidas a un access token OAuth si no se unifica la autorización. Deben definirse consumidores, guard por grupo de rutas y una política coherente. Los cinco proyectos independientes del taller evitan mezclar esas configuraciones accidentalmente.

### 11. ¿Qué controles adicionales implementaría para proteger una API expuesta públicamente?

Añadiría políticas por recurso y operación, scopes mínimos por cliente, rate limiting por identidad e IP, protección contra fuerza bruta del login, tamaños máximos de solicitud, paginación, rotación de secretos, auditoría sin credenciales, monitoreo de anomalías, actualización de dependencias y copias de seguridad. Validaría los datos, configuraría CORS para los orígenes necesarios y usaría HTTPS con certificados válidos. El taller ya implementa hashing, validación y límites por consumidor API Key; esos controles no sustituyen una política completa de producción.

### 12. ¿Qué relación existe entre autenticación, autorización y rate limiting?

Son controles complementarios: la autenticación verifica la identidad; la autorización limita las acciones permitidas; rate limiting controla cuántas solicitudes se aceptan en un intervalo. Un consumidor autorizado también puede saturar el servicio. En API Key el middleware valida primero la aplicación, comprueba que esté activa y aplica 60 solicitudes por minuto por consumidor. La prueba 61 recibe 429, mientras otra aplicación conserva su propio cupo. En Passport una identidad válida puede recibir 403 por scope insuficiente, independientemente de su cuota.

## Conclusión

La elección depende de quién consume la API, quién posee los recursos y cómo se conceden y retiran permisos. Sanctum resuelve de manera directa el acceso de usuarios de una API propia. JWT aporta un formato firmado que necesita un diseño completo de ciclo de vida. OAuth 2.0 con Passport permite expresar permisos e integrar clientes con un flujo adecuado. API Key identifica aplicaciones con una administración simple y HTTP Basic exige especial cuidado por reenviar contraseñas. En todos los casos se necesitan HTTPS, almacenamiento seguro, validación y pruebas de fallos, junto con autorización proporcional a los recursos expuestos.

## Referencias

- [Laravel 13](https://laravel.com/docs/13.x).
- [Sanctum](https://laravel.com/docs/13.x/sanctum).
- [Passport y Client Credentials](https://laravel.com/docs/13.x/passport#client-credentials-grant-tokens).
- [Código y compatibilidad de jwt-auth](https://github.com/PHP-Open-Source-Saver/jwt-auth).
- [RFC 7519, JSON Web Token](https://www.rfc-editor.org/rfc/rfc7519).
- [RFC 6749, OAuth 2.0](https://www.rfc-editor.org/rfc/rfc6749).
- [RFC 7617, HTTP Basic](https://www.rfc-editor.org/rfc/rfc7617).
- [Bruno CLI y reportes](https://docs.usebruno.com/bru-cli/overview).
