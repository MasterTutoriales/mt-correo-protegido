# MT Correo Protegido

[![Licencia: GPL v3 o posterior](https://img.shields.io/github/license/MasterTutoriales/mt-correo-protegido)](LICENSE)
[![WordPress 6.3+, probado hasta 7.1](https://img.shields.io/badge/WordPress-6.3%2B%20%C2%B7%20probado%207.1-21759B?logo=wordpress&logoColor=white)](https://wordpress.org/download/)
[![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/supported-versions.php)
[![Quality Gate (SonarQube Cloud)](https://sonarcloud.io/api/project_badges/measure?project=MasterTutoriales_mt-correo-protegido&metric=alert_status)](https://sonarcloud.io/summary/new_code?id=MasterTutoriales_mt-correo-protegido)
[![Seguridad (SonarQube Cloud)](https://sonarcloud.io/api/project_badges/measure?project=MasterTutoriales_mt-correo-protegido&metric=security_rating)](https://sonarcloud.io/summary/new_code?id=MasterTutoriales_mt-correo-protegido)
[![Fiabilidad (SonarQube Cloud)](https://sonarcloud.io/api/project_badges/measure?project=MasterTutoriales_mt-correo-protegido&metric=reliability_rating)](https://sonarcloud.io/summary/new_code?id=MasterTutoriales_mt-correo-protegido)
[![Mantenibilidad (SonarQube Cloud)](https://sonarcloud.io/api/project_badges/measure?project=MasterTutoriales_mt-correo-protegido&metric=sqale_rating)](https://sonarcloud.io/summary/new_code?id=MasterTutoriales_mt-correo-protegido)
[![Semgrep: análisis en cada commit](https://img.shields.io/badge/Semgrep-an%C3%A1lisis%20en%20cada%20commit-2D9C6F?logo=semgrep&logoColor=white)](https://semgrep.dev/)
[![CodeQL](https://github.com/MasterTutoriales/mt-correo-protegido/actions/workflows/github-code-scanning/codeql/badge.svg)](https://github.com/MasterTutoriales/mt-correo-protegido/actions/workflows/github-code-scanning/codeql)
[![Último cambio](https://img.shields.io/github/last-commit/MasterTutoriales/mt-correo-protegido)](https://github.com/MasterTutoriales/mt-correo-protegido/commits/main)

Plugin de WordPress de [MasterTutoriales](https://mastertutoriales.com). Versión **2.4.0**.

Muestra el correo de contacto solo después de una verificación de Cloudflare Turnstile comprobada en el servidor. Shortcode `[mt_correo]`.

Desde la 2.4.0, el correo y la Secret Key de Turnstile se guardan cifrados en la base de datos (libsodium, clave derivada de las claves de seguridad de WordPress con un contexto propio del plugin). La exportación en JSON nunca los incluye.

Ajustes: **Ajustes › MT Correo Protegido**.

## Revisión de seguridad

El código ha pasado las revisiones de seguridad y calidad de noviembre de 2026 (hasta la versión 2.3.1) sin problemas detectados:

- [Plugin Check](https://wordpress.org/plugins/plugin-check/), la herramienta oficial del equipo de plugins de WordPress.org.
- [JAZ-X Code Inspection](https://wordpress.org/plugins/jaz-x-code-inspection/), inspección estática del código.
- [Semgrep](https://semgrep.dev/), análisis estático de seguridad: 0 problemas.

Si encuentras un problema de seguridad, lee [SECURITY.md](SECURITY.md).

## Verificar las descargas

Cada versión publicada en [Releases](https://github.com/MasterTutoriales/mt-correo-protegido/releases) incluye el .zip del plugin, su firma PGP (`.zip.asc`) y las sumas de control SHA-256 y SHA-512 firmadas (`SHA256SUMS.asc`, `SHA512SUMS.asc`).

- Clave pública: [KEYS.asc](KEYS.asc) (MasterTutoriales Releases)
- Huella: `1CDD 5512 3BB2 AF6F DF5D  EF40 984A FB5D 5915 8993`
- La clave está firmada por la clave de Proton Mail de nuestro contacto de seguridad, el que indica [security.txt](https://mastertutoriales.com/.well-known/security.txt) (huella `18A5 D207 B567 3C8A D62A  1C71 4AB6 6E03 4FF2 A653`). Si tienes esa clave, `gpg --check-signatures 1CDD55123BB2AF6FDF5DEF40984AFB5D59158993` muestra su firma como `sig!`.

```bash
# 1. Importa la clave y comprueba que la huella es exactamente la de arriba
gpg --import KEYS.asc
gpg --fingerprint 1CDD55123BB2AF6FDF5DEF40984AFB5D59158993

# 2. Comprueba la firma del .zip
gpg --verify mt-correo-protegido-2.4.0.zip.asc mt-correo-protegido-2.4.0.zip

# 3. Comprueba las sumas de control (gpg verifica la firma y extrae la lista)
gpg --output SHA256SUMS --decrypt SHA256SUMS.asc
shasum -a 256 -c SHA256SUMS
gpg --output SHA512SUMS --decrypt SHA512SUMS.asc
shasum -a 512 -c SHA512SUMS
```

GnuPG debe mostrar **«Good signature from "MasterTutoriales Releases"»** («Firma correcta» si lo usas en español) y `shasum` debe responder **OK**. El aviso de que la clave no está certificada con una firma de confianza es normal: lo importante es que la huella coincida. Si la firma no es válida o la huella es distinta, no instales el archivo y avísanos (ver [SECURITY.md](SECURITY.md)).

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
