# MT Correo Protegido

[![Licencia: GPL v3 o posterior](https://img.shields.io/github/license/MasterTutoriales/mt-correo-protegido)](LICENSE)
[![WordPress 6.3+, probado hasta 7.1](https://img.shields.io/badge/WordPress-6.3%2B%20%C2%B7%20probado%207.1-21759B?logo=wordpress&logoColor=white)](https://wordpress.org/download/)
[![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/supported-versions.php)
[![Quality Gate (SonarQube Cloud)](https://sonarcloud.io/api/project_badges/measure?project=MasterTutoriales_mt-correo-protegido&metric=alert_status)](https://sonarcloud.io/summary/new_code?id=MasterTutoriales_mt-correo-protegido)
[![Seguridad (SonarQube Cloud)](https://sonarcloud.io/api/project_badges/measure?project=MasterTutoriales_mt-correo-protegido&metric=security_rating)](https://sonarcloud.io/summary/new_code?id=MasterTutoriales_mt-correo-protegido)
[![CodeQL](https://github.com/MasterTutoriales/mt-correo-protegido/actions/workflows/github-code-scanning/codeql/badge.svg)](https://github.com/MasterTutoriales/mt-correo-protegido/actions/workflows/github-code-scanning/codeql)
[![Último cambio](https://img.shields.io/github/last-commit/MasterTutoriales/mt-correo-protegido)](https://github.com/MasterTutoriales/mt-correo-protegido/commits/main)

Plugin de WordPress de [MasterTutoriales](https://mastertutoriales.com). Versión **2.2.2**.

Muestra el correo de contacto solo después de una verificación de Cloudflare Turnstile comprobada en el servidor. Shortcode `[mt_correo]`.

Ajustes: **Ajustes › MT Correo Protegido**.

## Revisión de seguridad

El código ha pasado las revisiones de seguridad y calidad (noviembre de 2026) sin problemas detectados:

- [Plugin Check](https://wordpress.org/plugins/plugin-check/), la herramienta oficial del equipo de plugins de WordPress.org.
- [JAZ-X Code Inspection](https://wordpress.org/plugins/jaz-x-code-inspection/), inspección estática del código.
- [Semgrep](https://semgrep.dev/), análisis estático de seguridad: 0 problemas.

Si encuentras un problema de seguridad, lee [SECURITY.md](SECURITY.md).

## Instalar o actualizar

1. Descarga el repositorio (**Code › Download ZIP**), descomprímelo y vuelve a comprimir solo los archivos del plugin dentro de una carpeta `mt-correo-protegido/`.
2. WordPress › Plugins › Añadir plugin › Subir plugin › elegir el .zip › **«Reemplazar el actual por el subido»**.
3. Comprueba el sitio y anota el cambio en el registro de MT.

## Reglas del repositorio

- Repositorio **público**: cualquiera puede leer el código; solo el equipo de MasterTutoriales publica cambios.
- Nunca subir tokens, contraseñas, claves de API, correos, datos de suscriptores ni archivos `.env`.
- Cómo contribuir: [CONTRIBUTING.md](CONTRIBUTING.md).

## Licencia

MT Correo Protegido
Copyright (C) 2026 Angel I. Matos Rivas — https://mastertutoriales.com

Este plugin es software libre: puedes redistribuirlo y/o modificarlo
bajo los términos de la Licencia Pública General GNU (GPL) publicada
por la Free Software Foundation, ya sea la versión 3 de la Licencia
o (a tu elección) cualquier versión posterior.

Se distribuye SIN NINGUNA GARANTÍA. Consulta el archivo
[LICENSE](LICENSE) para ver el texto completo.
