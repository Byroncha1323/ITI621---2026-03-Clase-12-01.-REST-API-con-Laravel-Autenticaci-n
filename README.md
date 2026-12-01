# Taller Práctico: Implementación de Cinco Mecanismos de Autenticación en APIs REST con Laravel 13

**Curso:** Tecnologías y Sistemas Web III (ITI-621)  
**Unidad:** V. Seguridad y control en los servicios web  
**Rama de trabajo colaborativo:** `main`

---

## 👥 Distribución del Equipo (5 Proyectos Independientes)

| Proyecto | Mecanismo | Carpeta | Integrante Responsable |
| :--- | :--- | :--- | :--- |
| **Proyecto 1** | Token personal (Laravel Sanctum) | `Proyecto-01-Sanctum/` | **Byron Chacón** *(Arquitectura común de los 5 proyectos + Proyecto 01)* |
| **Proyecto 2** | JSON Web Token (`php-open-source-saver/jwt-auth`) | `Proyecto-02-JWT/` | **Darlyn Cambronero** |
| **Proyecto 3** | OAuth 2.0 (Laravel Passport + Scopes) | `Proyecto-03-Passport/` | **Sebastián Benavides** |
| **Proyecto 4** | API Key (`X-API-Key` con hash seguro y middleware propio) | `Proyecto-04-API-Key/` | **Fabricio Vega** |
| **Proyecto 5 + Comparación** | HTTP Basic Auth (`WWW-Authenticate`) + Tabla Comparativa, 12 Preguntas y Revisión Final | `Proyecto-05-Basic-Auth/` y `Comparacion/` | **Yeferson González** *(Cierre y revisión general)* |

---

## 📁 Estructura de Entrega

```text
+-- Proyecto-01-Sanctum/
+-- Proyecto-02-JWT/
+-- Proyecto-03-Passport/
+-- Proyecto-04-API-Key/
+-- Proyecto-05-Basic-Auth/
|
+-- Postman/
|   +-- Sanctum.postman_collection.json
|   +-- JWT.postman_collection.json
|   +-- Passport.postman_collection.json
|   +-- API-Key.postman_collection.json
|   +-- Basic-Auth.postman_collection.json
|
+-- Comparacion/
    +-- Comparacion-mecanismos.md
    +-- Evidencias/
```

> Las colecciones en `Postman/` utilizan el estándar Postman Collection v2.1 (100% importable directamente tanto en **Bruno** como en **Postman**) empleando variables de entorno sin exponer contraseñas ni secretos reales en Git.
